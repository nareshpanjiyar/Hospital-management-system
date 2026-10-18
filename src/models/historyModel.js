const pool = require('../config/database');

async function findPatientHistory(patientId) {
  const [patient, appointments, prescriptions] = await Promise.all([
    pool.execute('SELECT id, name, age, gender, phone, email, blood_group, status, admission_date, discharge_date FROM patients WHERE id=?', [patientId]),
    pool.execute(`SELECT a.id, a.appointment_date, a.reason, a.status, d.name AS doctor_name, d.specialization
      FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=? ORDER BY a.appointment_date DESC`, [patientId]),
    pool.execute(`SELECT p.id, p.diagnosis, p.notes, p.status, p.prescription_date, d.name AS doctor_name
      FROM prescriptions p JOIN doctors d ON d.id=p.doctor_id WHERE p.patient_id=? ORDER BY p.prescription_date DESC`, [patientId])
  ]);
  return {
    patient: patient[0][0] || null,
    appointments: appointments[0],
    prescriptions: prescriptions[0]
  };
}

module.exports = { findPatientHistory };
