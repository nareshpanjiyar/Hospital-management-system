const pool = require('../config/database');
const { hashPassword } = require('../utils/password');
const { normalizeDateTime, validId } = require('../utils/validation');

async function createPublicAppointment(details) {
  const connection = await pool.getConnection();
  try {
    await connection.beginTransaction();
    const phone = String(details.phone).trim();
    const [matches] = await connection.execute('SELECT id FROM patients WHERE phone = ? LIMIT 1', [phone]);
    let patientId;

    if (matches.length) {
      patientId = matches[0].id;
    } else {
      const [created] = await connection.execute(
        'INSERT INTO patients (username, password, name, age, gender, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [phone, hashPassword(phone), String(details.name).trim(), Number(details.age), details.gender || 'Other', phone, details.email || null]
      );
      patientId = created.insertId;
    }

    await connection.execute(
      "INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason, status) VALUES (?, ?, ?, ?, 'Scheduled')",
      [patientId, validId(details.doctor_id), normalizeDateTime(details.appointment_date), details.reason || null]
    );
    await connection.commit();
  } catch (error) {
    await connection.rollback();
    throw error;
  } finally {
    connection.release();
  }
}

async function createForPatient(patientId, details) {
  const [created] = await pool.execute(
    "INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason, status) VALUES (?, ?, ?, ?, 'Scheduled')",
    [patientId, validId(details.doctor_id), normalizeDateTime(details.appointment_date), details.reason || null]
  );
  return created.insertId;
}

async function updateDoctorStatus(appointmentId, doctorId, status) {
  const [result] = await pool.execute('UPDATE appointments SET status=? WHERE id=? AND doctor_id=?', [status, appointmentId, doctorId]);
  return result.affectedRows > 0;
}

async function cancelForPatient(appointmentId, patientId) {
  const [result] = await pool.execute(
    "UPDATE appointments SET status='Cancelled' WHERE id=? AND patient_id=? AND status='Scheduled'",
    [appointmentId, patientId]
  );
  return result.affectedRows > 0;
}

module.exports = { createPublicAppointment, createForPatient, updateDoctorStatus, cancelForPatient };
