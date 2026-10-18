const User = require('../models/userModel');
const { issueToken } = require('../utils/sessionToken');
const { verifyPassword } = require('../utils/password');
const { required } = require('../utils/validation');

function serializeUser(user, role) {
  return { id: Number(user.id), name: user.name, role };
}

function getSession(req, res) {
  res.json({ user: req.user ? serializeUser(req.user, req.user.role) : null });
}

async function login(req, res) {
  const { username, password, role } = req.body || {};
  required(username, 'Username');
  required(password, 'Password');
  if (!User.userTables[role]) return res.status(400).json({ error: 'Select a valid role.' });

  const account = await User.findByUsername(role, username);
  if (!account || !verifyPassword(password, account.password)) {
    return res.status(401).json({ error: 'Username, password, or role is incorrect.' });
  }

  const user = serializeUser(account, role);
  res.cookie('hms_session', issueToken(user), {
    httpOnly: true,
    sameSite: 'lax',
    secure: process.env.NODE_ENV === 'production',
    maxAge: 1000 * 60 * 60 * 12,
    path: '/'
  });
  res.json({ user });
}

function logout(_req, res) {
  res.clearCookie('hms_session', { httpOnly: true, sameSite: 'lax', path: '/' });
  res.json({ ok: true });
}

module.exports = { getSession, login, logout };
