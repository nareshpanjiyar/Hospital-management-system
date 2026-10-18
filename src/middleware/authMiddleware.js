const { readToken } = require('../utils/sessionToken');

function attachUser(req, _res, next) {
  try {
    const cookie = req.headers.cookie || '';
    const match = cookie.match(/(?:^|;\s*)hms_session=([^;]+)/);
    req.user = match ? readToken(decodeURIComponent(match[1])) : null;
  } catch {
    req.user = null;
  }
  next();
}

function requireAuth(req, res, next) {
  if (!req.user) return res.status(401).json({ error: 'Please sign in to continue.' });
  next();
}

function requireRoles(...allowed) {
  return (req, res, next) => {
    if (!req.user) return res.status(401).json({ error: 'Please sign in to continue.' });
    if (!allowed.includes(req.user.role)) return res.status(403).json({ error: 'You do not have access to this action.' });
    next();
  };
}

module.exports = { attachUser, requireAuth, requireRoles };
