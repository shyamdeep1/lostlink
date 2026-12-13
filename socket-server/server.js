import http from 'node:http';
import crypto from 'node:crypto';
import { pathToFileURL } from 'node:url';
import { Server } from 'socket.io';
import { verifyToken } from './auth.js';

export function createChatServer({ secret, origins }) {
  const httpServer = http.createServer((req, res) => {
    if (req.method !== 'POST' || req.url !== '/emit') {
      res.writeHead(404);
      res.end();
      return;
    }

    const authHeader = req.headers['authorization'];
    if (!authHeader || !authHeader.startsWith('Bearer ')) {
      res.writeHead(401);
      res.end();
      return;
    }

    const providedBearer = authHeader.slice(7);
    const hashProvided = crypto.createHash('sha256').update(providedBearer).digest();
    const hashExpected = crypto.createHash('sha256').update(secret).digest();

    if (!crypto.timingSafeEqual(hashProvided, hashExpected)) {
      res.writeHead(401);
      res.end();
      return;
    }

    let body = '';
    let bytesRead = 0;
    let tooLarge = false;

    req.on('data', (chunk) => {
      if (tooLarge) {
        return;
      }
      bytesRead += chunk.length;
      if (bytesRead > 10240) {
        tooLarge = true;
        res.writeHead(413);
        res.end();
        req.destroy();
        return;
      }
      body += chunk.toString('utf8');
    });

    req.on('end', () => {
      if (tooLarge) {
        return;
      }

      let data;
      try {
        data = JSON.parse(body);
      } catch {
        res.writeHead(400);
        res.end();
        return;
      }

      const { room_id, message } = data;
      if (
        !Number.isInteger(room_id) ||
        room_id <= 0 ||
        typeof message !== 'object' ||
        message === null
      ) {
        res.writeHead(400);
        res.end();
        return;
      }

      io.to('room:' + room_id).emit('message', message);
      res.writeHead(204);
      res.end();
    });
  });

  const io = new Server(httpServer, {
    cors: {
      origin: origins,
      methods: ['GET', 'POST'],
    },
  });

  io.use((socket, next) => {
    const uid = verifyToken(socket.handshake.auth?.token, secret);
    if (uid === null) {
      return next(new Error('unauthorized'));
    }
    socket.data.userId = uid;
    socket.data.rooms = new Set();
    next();
  });

  async function emitPresence(roomId) {
    const sockets = await io.in('room:' + roomId).fetchSockets();
    const count = new Set(sockets.map((s) => s.data.userId)).size;
    io.to('room:' + roomId).emit('presence', { room_id: roomId, count });
  }

  io.on('connection', (socket) => {
    socket.on('join', async (roomId) => {
      if (!Number.isInteger(roomId) || roomId <= 0) {
        return;
      }
      socket.join('room:' + roomId);
      socket.data.rooms.add(roomId);
      await emitPresence(roomId);
    });

    socket.on('disconnect', async () => {
      for (const roomId of socket.data.rooms) {
        await emitPresence(roomId);
      }
    });
  });

  return { httpServer, io };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const port = Number(process.env.PORT) || 3001;
  const secret = process.env.CHAT_SOCKET_SECRET;

  if (!secret) {
    console.error('Error: CHAT_SOCKET_SECRET is not set.');
    process.exit(1);
  }

  const origins = (process.env.ALLOWED_ORIGINS || '')
    .split(',')
    .map((o) => o.trim())
    .filter(Boolean);

  const { httpServer } = createChatServer({ secret, origins });

  httpServer.listen(port, () => {
    console.log(`LostLink socket server listening on port ${port}`);
  });
}
