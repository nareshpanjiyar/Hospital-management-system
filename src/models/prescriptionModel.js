const pool = require('../config/database');
const { validId } = require('../utils/validation');

async function create(doctorId, body) {
  const connection = await pool.getConnection();
  try {
    await connection.beginTransaction();
    const [prescription] = await connection.execute(
      'INSERT INTO prescriptions (patient_id, doctor_id, appointment_id, diagnosis, notes) VALUES (?, ?, ?, ?, ?)',
      [validId(body.patient_id), doctorId, body.appointment_id ? validId(body.appointment_id) : null, body.diagnosis || null, body.notes || null]
    );
    for (const item of body.items) {
      await connection.execute(
        'INSERT INTO prescription_items (prescription_id, drug_id, dosage, frequency, duration, instructions) VALUES (?, ?, ?, ?, ?, ?)',
        [prescription.insertId, validId(item.drug_id), item.dosage, item.frequency, item.duration, item.instructions || null]
      );
    }
    await connection.commit();
    return prescription.insertId;
  } catch (error) {
    await connection.rollback();
    throw error;
  } finally {
    connection.release();
  }
}

module.exports = { create };
