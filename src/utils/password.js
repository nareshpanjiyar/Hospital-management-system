const crypto = require('node:crypto');

function hashPassword(password) {
  const salt = crypto.randomBytes(16).toString('hex');
  const hash = crypto.scryptSync(String(password), salt, 64).toString('hex');
  return `scrypt$${salt}$${hash}`;
}

function verifyPassword(input, stored) {
  if (!String(stored).startsWith('scrypt$')) return String(input) === String(stored);
  const [, salt, expectedHex] = String(stored).split('$');
  const expected = Buffer.from(expectedHex, 'hex');
  const actual = crypto.scryptSync(String(input), salt, expected.length);
  return expected.length === actual.length && crypto.timingSafeEqual(expected, actual);
}

module.exports = { hashPassword, verifyPassword };
