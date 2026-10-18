const crypto = require('node:crypto');

const secret = process.env.SESSION_SECRET || 'local-development-secret-change-this';
if (process.env.NODE_ENV === 'production' && (!process.env.SESSION_SECRET || process.env.SESSION_SECRET.length < 32)) {
  throw new Error('Set SESSION_SECRET to at least 32 characters before starting in production.');
}

function sign(value) {
  return crypto.createHmac('sha256', secret).update(value).digest('base64url');
}

function issueToken(user) {
  const payload = Buffer.from(JSON.stringify({ ...user, exp: Date.now() + 1000 * 60 * 60 * 12 })).toString('base64url');
  return `${payload}.${sign(payload)}`;
}

function readToken(token) {
  if (!token) return null;
  const [payload, signature] = token.split('.');
  if (!payload || !signature) return null;

  const expected = sign(payload);
  const supplied = Buffer.from(signature);
  const actual = Buffer.from(expected);
  if (supplied.length !== actual.length || !crypto.timingSafeEqual(supplied, actual)) return null;

  try {
    const user = JSON.parse(Buffer.from(payload, 'base64url').toString('utf8'));
    return user.exp > Date.now() ? user : null;
  } catch {
    return null;
  }
}

module.exports = { issueToken, readToken };
