import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { once } from 'node:events';
import crypto from 'node:crypto';
import http from 'node:http';
import { io as Client } from 'socket.io-client';
import { createChatServer } from '../server.js';

let server;
let ioServer;
let port;

function makeToken(uid, expiresInSeconds, secret = 'test-secret') {
  const payloadB64 = Buffer.from(
    JSON.stringify({
      uid,
      exp: Math.floor(Date.now() / 1000) + expiresInSeconds,
    })
  ).toString('base64url');

  const signatureB64 = crypto
    .createHmac('sha256', secret)
    .update(payloadB64)
    .digest('base64url');

  return `${payloadB64}.${signatureB64}`;
}

function connectClient(serverPort, token) {
  const opts = {
    transports: ['websocket'],
    forceNew: true,
  };
  if (token !== undefined) {
    opts.auth = { token };
  }
  return Client(`http://127.0.0.1:${serverPort}`, opts);
}

function postEmit({ port: requestPort, token, path = '/emit', method = 'POST', rawBody }) {
  return new Promise((resolve, reject) => {
    const headers = {};
    if (token !== undefined) {
      headers['Authorization'] = `Bearer ${token}`;
    }
    const req = http.request(
      {
        hostname: '127.0.0.1',
        port: requestPort,
        path,
        method,
        headers,
      },
      (res) => {
        let resBody = '';
        res.on('data', (chunk) => {
          resBody += chunk;
        });
        res.on('end', () => resolve({ statusCode: res.statusCode, body: resBody }));
      }
    );
    req.on('error', reject);
    if (rawBody !== undefined) {
      req.write(rawBody);
    }
    req.end();
  });
}

before(async () => {
  const res = createChatServer({
    secret: 'test-secret',
    origins: ['http://localhost:8000'],
  });
  server = res.httpServer;
  ioServer = res.io;

  await new Promise((resolve) => server.listen(0, resolve));
  port = server.address().port;
});

after(async () => {
  ioServer.close();
  await new Promise((resolve) => server.close(resolve));
});

test('a connection without a token is rejected with the message \'unauthorized\'', async () => {
  const client = connectClient(port);
  const [err] = await once(client, 'connect_error', { signal: AbortSignal.timeout(2000) });
  assert.equal(err.message, 'unauthorized');
  client.close();
});

test('a token with a wrong signature is rejected', async () => {
  const token = makeToken(1, 60, 'test-secret') + 'bad';
  const client = connectClient(port, token);
  const [err] = await once(client, 'connect_error', { signal: AbortSignal.timeout(2000) });
  assert.equal(err.message, 'unauthorized');
  client.close();
});

test('an expired token is rejected', async () => {
  const token = makeToken(1, -60, 'test-secret');
  const client = connectClient(port, token);
  const [err] = await once(client, 'connect_error', { signal: AbortSignal.timeout(2000) });
  assert.equal(err.message, 'unauthorized');
  client.close();
});

test('a token signed with another secret is rejected', async () => {
  const token = makeToken(1, 60, 'other-secret');
  const client = connectClient(port, token);
  const [err] = await once(client, 'connect_error', { signal: AbortSignal.timeout(2000) });
  assert.equal(err.message, 'unauthorized');
  client.close();
});

test('a valid token connects', async () => {
  const token = makeToken(1, 60, 'test-secret');
  const client = connectClient(port, token);
  await once(client, 'connect', { signal: AbortSignal.timeout(2000) });
  assert.equal(client.connected, true);
  client.close();
});

test('a client that joined room 1 receives the message sent with POST /emit (Bearer test-secret, JSON {room_id: 1, message: {id: 5, body: \'hi\'}}) and gets the same message object', async () => {
  const token = makeToken(1, 60, 'test-secret');
  const client = connectClient(port, token);
  await once(client, 'connect', { signal: AbortSignal.timeout(2000) });

  client.emit('join', 1);

  const msgPromise = once(client, 'message', { signal: AbortSignal.timeout(2000) });

  const res = await postEmit({
    port,
    token: 'test-secret',
    rawBody: JSON.stringify({ room_id: 1, message: { id: 5, body: 'hi' } }),
  });
  assert.equal(res.statusCode, 204);

  const [received] = await msgPromise;
  assert.deepEqual(received, { id: 5, body: 'hi' });
  client.close();
});

test('a client that connected but never joined receives nothing (wait 300 ms)', async () => {
  const token = makeToken(1, 60, 'test-secret');
  const client = connectClient(port, token);
  await once(client, 'connect', { signal: AbortSignal.timeout(2000) });

  let received = false;
  client.on('message', () => {
    received = true;
  });

  await postEmit({
    port,
    token: 'test-secret',
    rawBody: JSON.stringify({ room_id: 1, message: { id: 5, body: 'hi' } }),
  });

  await new Promise((r) => setTimeout(r, 300));
  assert.equal(received, false);
  client.close();
});

test('a client in room 2 does not receive a message emitted to room 1', async () => {
  const token = makeToken(1, 60, 'test-secret');
  const client = connectClient(port, token);
  await once(client, 'connect', { signal: AbortSignal.timeout(2000) });

  client.emit('join', 2);

  let received = false;
  client.on('message', () => {
    received = true;
  });

  await postEmit({
    port,
    token: 'test-secret',
    rawBody: JSON.stringify({ room_id: 1, message: { id: 5, body: 'hi' } }),
  });

  await new Promise((r) => setTimeout(r, 300));
  assert.equal(received, false);
  client.close();
});

test('/emit without a bearer or with a wrong bearer answers 401 and delivers nothing', async () => {
  const token = makeToken(1, 60, 'test-secret');
  const client = connectClient(port, token);
  await once(client, 'connect', { signal: AbortSignal.timeout(2000) });
  client.emit('join', 1);

  let received = false;
  client.on('message', () => {
    received = true;
  });

  const res1 = await postEmit({
    port,
    token: undefined,
    rawBody: JSON.stringify({ room_id: 1, message: { id: 5, body: 'hi' } }),
  });
  assert.equal(res1.statusCode, 401);

  const res2 = await postEmit({
    port,
    token: 'wrong-secret',
    rawBody: JSON.stringify({ room_id: 1, message: { id: 5, body: 'hi' } }),
  });
  assert.equal(res2.statusCode, 401);

  await new Promise((r) => setTimeout(r, 300));
  assert.equal(received, false);
  client.close();
});

test('/emit answers 400 when room_id is missing, 404 for GET /emit and for POST /other, and 413 for a body larger than 10240 bytes', async () => {
  const resBad = await postEmit({
    port,
    token: 'test-secret',
    rawBody: JSON.stringify({ message: { id: 5, body: 'hi' } }),
  });
  assert.equal(resBad.statusCode, 400);

  const resGet = await postEmit({
    port,
    token: 'test-secret',
    method: 'GET',
    path: '/emit',
  });
  assert.equal(resGet.statusCode, 404);

  const resOther = await postEmit({
    port,
    token: 'test-secret',
    path: '/other',
    rawBody: JSON.stringify({ room_id: 1, message: { id: 5, body: 'hi' } }),
  });
  assert.equal(resOther.statusCode, 404);

  const largePayload = JSON.stringify({
    room_id: 1,
    message: { big: 'x'.repeat(10250) },
  });
  const resLarge = await postEmit({
    port,
    token: 'test-secret',
    rawBody: largePayload,
  });
  assert.equal(resLarge.statusCode, 413);
});

test('presence counts distinct users: user 1 connects twice and user 2 once, all join room 1 => the last presence event has count 2; after both user-1 sockets disconnect the next presence event has count 1', async () => {
  const tokenU1 = makeToken(1, 60, 'test-secret');
  const tokenU2 = makeToken(2, 60, 'test-secret');

  const u1Socket1 = connectClient(port, tokenU1);
  await once(u1Socket1, 'connect', { signal: AbortSignal.timeout(2000) });

  const u1Socket2 = connectClient(port, tokenU1);
  await once(u1Socket2, 'connect', { signal: AbortSignal.timeout(2000) });

  const u2Socket = connectClient(port, tokenU2);
  await once(u2Socket, 'connect', { signal: AbortSignal.timeout(2000) });

  let presenceCount = 0;
  u2Socket.on('presence', (data) => {
    if (data.room_id === 1) {
      presenceCount = data.count;
    }
  });

  u1Socket1.emit('join', 1);
  u1Socket2.emit('join', 1);
  u2Socket.emit('join', 1);

  // Wait for presence count to reach 2
  const start = Date.now();
  while (presenceCount !== 2 && Date.now() - start < 2000) {
    await new Promise((r) => setTimeout(r, 50));
  }
  assert.equal(presenceCount, 2);

  // Disconnect both user 1 sockets
  u1Socket1.disconnect();
  u1Socket2.disconnect();

  const start2 = Date.now();
  while (presenceCount !== 1 && Date.now() - start2 < 2000) {
    await new Promise((r) => setTimeout(r, 50));
  }
  assert.equal(presenceCount, 1);

  u2Socket.close();
});
