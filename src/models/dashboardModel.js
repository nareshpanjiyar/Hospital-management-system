const pool = require('../config/database');

async function query(sql, values = []) {
  const [result] = await pool.execute(sql, values);
  return result;
}

async function getAdminDashboard() {
  const [patients, doctors, appointments, revenue, lowStock, bills, recent] = await Promise.all([
    query('SELECT COUNT(*) AS total FROM patients'),
    query('SELECT COUNT(*) AS total FROM doctors'),
    query('SELECT COUNT(*) AS total FROM appointments'),
    query("SELECT COALESCE(SUM(amount),0) AS total FROM billing WHERE status='Paid'"),
    query('SELECT COUNT(*) AS total FROM drugs WHERE stock_quantity < 50'),
    query("SELECT COUNT(*) AS total FROM billing WHERE status='Pending'"),
    query(`SELECT a.id, a.appointment_date, a.status, a.reason, p.name AS patient_name, d.name AS doctor_name
      FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id
      ORDER BY a.appointment_date DESC LIMIT 6`)
  ]);
  return {
    metrics: [
      { label: 'Patients', value: patients[0].total, icon: '♙' },
      { label: 'Doctors', value: doctors[0].total, icon: '✚' },
      { label: 'Appointments', value: appointments[0].total, icon: '▦' },
      { label: 'Paid revenue', value: Number(revenue[0].total), currency: true, icon: '₹' },
      { label: 'Low stock alerts', value: lowStock[0].total, icon: '!' },
      { label: 'Pending bills', value: bills[0].total, icon: '▤' }
    ],
    recent
  };
}

async function getDoctorDashboard(doctorId) {
  const [appointments, upcoming, prescriptions, completed, recent] = await Promise.all([
    query('SELECT COUNT(*) AS total FROM appointments WHERE doctor_id=?', [doctorId]),
    query("SELECT COUNT(*) AS total FROM appointments WHERE doctor_id=? AND status='Scheduled' AND appointment_date >= NOW()", [doctorId]),
    query('SELECT COUNT(*) AS total FROM prescriptions WHERE doctor_id=?', [doctorId]),
    query("SELECT COUNT(*) AS total FROM appointments WHERE doctor_id=? AND status='Completed'", [doctorId]),
    query(`SELECT a.id, a.patient_id, a.appointment_date, a.status, a.reason, p.name AS patient_name
      FROM appointments a JOIN patients p ON p.id=a.patient_id WHERE a.doctor_id=?
      ORDER BY a.appointment_date DESC LIMIT 6`, [doctorId])
  ]);
  return {
    metrics: [
      { label: 'My appointments', value: appointments[0].total, icon: '▦' },
      { label: 'Upcoming', value: upcoming[0].total, icon: '◷' },
      { label: 'Prescriptions', value: prescriptions[0].total, icon: '▤' },
      { label: 'Completed visits', value: completed[0].total, icon: '✓' }
    ],
    recent
  };
}

async function getPatientDashboard(patientId) {
  const [appointments, upcoming, prescriptions, bills, totalBills, recent] = await Promise.all([
    query('SELECT COUNT(*) AS total FROM appointments WHERE patient_id=?', [patientId]),
    query("SELECT COUNT(*) AS total FROM appointments WHERE patient_id=? AND status='Scheduled' AND appointment_date >= NOW()", [patientId]),
    query('SELECT COUNT(*) AS total FROM prescriptions WHERE patient_id=?', [patientId]),
    query("SELECT COUNT(*) AS total FROM billing WHERE patient_id=? AND status='Pending'", [patientId]),
    query("SELECT COALESCE(SUM(amount),0) AS total FROM billing WHERE patient_id=? AND status='Pending'", [patientId]),
    query(`SELECT a.id, a.appointment_date, a.status, a.reason, d.name AS doctor_name, d.specialization
      FROM appointments a JOIN doctors d ON d.id=a.doctor_id WHERE a.patient_id=?
      ORDER BY a.appointment_date DESC LIMIT 6`, [patientId])
  ]);
  return {
    metrics: [
      { label: 'My appointments', value: appointments[0].total, icon: '▦' },
      { label: 'Upcoming', value: upcoming[0].total, icon: '◷' },
      { label: 'Prescriptions', value: prescriptions[0].total, icon: '▤' },
      { label: 'Pending bills', value: bills[0].total, icon: '₹' },
      { label: 'Balance due', value: Number(totalBills[0].total), currency: true, icon: '₹' }
    ],
    recent
  };
}

async function getReceptionistDashboard() {
  const [patients, appointments, bills, admitted, recent] = await Promise.all([
    query('SELECT COUNT(*) AS total FROM patients'),
    query('SELECT COUNT(*) AS total FROM appointments WHERE DATE(appointment_date)=CURDATE()'),
    query("SELECT COUNT(*) AS total FROM billing WHERE status='Pending'"),
    query("SELECT COUNT(*) AS total FROM patients WHERE status='Admitted'"),
    query(`SELECT a.id, a.appointment_date, a.status, p.name AS patient_name, d.name AS doctor_name
      FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id
      WHERE DATE(a.appointment_date)=CURDATE() ORDER BY a.appointment_date LIMIT 6`)
  ]);
  return {
    metrics: [
      { label: 'Registered patients', value: patients[0].total, icon: '♙' },
      { label: "Today's appointments", value: appointments[0].total, icon: '▦' },
      { label: 'Pending bills', value: bills[0].total, icon: '₹' },
      { label: 'Currently admitted', value: admitted[0].total, icon: '✚' }
    ],
    recent
  };
}

module.exports = { getAdminDashboard, getDoctorDashboard, getPatientDashboard, getReceptionistDashboard };
