const pool = require('../config/database');

const userTables = Object.freeze({
  admin: 'admins',
  doctor: 'doctors',
  patient: 'patients',
  receptionist: 'receptionists'
});

async function findByUsername(role, username) {
  const table = userTables[role];
  if (!table) return null;
  const [users] = await pool.execute(
    `SELECT id, username, password, name FROM ${table} WHERE username = ? LIMIT 1`,
    [String(username).trim()]
  );
  return users[0] || null;
}

module.exports = { userTables, findByUsername };
