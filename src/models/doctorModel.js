const pool = require('../config/database');

async function findPublicDoctors() {
  const [doctors] = await pool.execute('SELECT id, name, specialization FROM doctors ORDER BY name LIMIT 30');
  return doctors;
}

module.exports = { findPublicDoctors };
