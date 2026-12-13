import crypto from 'node:crypto';

export function verifyToken(token, secret) {
  try {
    if (typeof token !== 'string') {
      return null;
    }

    const parts = token.split('.');
    if (parts.length !== 2 || !parts[0] || !parts[1]) {
      return null;
    }

    const [payloadB64, signatureB64] = parts;
    const expected = crypto
      .createHmac('sha256', secret)
      .update(payloadB64)
      .digest('base64url');

    const sigBuf = Buffer.from(signatureB64);
    const expBuf = Buffer.from(expected);

    if (sigBuf.length !== expBuf.length || !crypto.timingSafeEqual(sigBuf, expBuf)) {
      return null;
    }

    const payloadJson = Buffer.from(payloadB64, 'base64url').toString('utf8');
    const { uid, exp } = JSON.parse(payloadJson);

    if (
      !Number.isInteger(uid) ||
      uid <= 0 ||
      !Number.isInteger(exp) ||
      exp * 1000 <= Date.now()
    ) {
      return null;
    }

    return uid;
  } catch {
    return null;
  }
}
