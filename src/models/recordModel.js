const pool = require('../config/database');
const { hashPassword } = require('../utils/password');
const { normalizeDateTime } = require('../utils/validation');

const fields = Object.freeze({
  patients: ['username', 'password', 'name', 'age', 'gender', 'phone', 'email', 'address', 'blood_group'],
  doctors: ['username', 'password', 'name', 'specialization', 'phone', 'email', 'license_number'],
  receptionists: ['username', 'password', 'name', 'phone', 'email'],
  drugs: ['name', 'category', 'manufacturer', 'unit_price', 'stock_quantity', 'expiry_date', 'description'],
  appointments: ['patient_id', 'doctor_id', 'appointment_date', 'reason', 'status'],
  billing: ['patient_id', 'amount', 'billing_date', 'description', 'status']
});

const listQueries = Object.freeze({
  patients: 'SELECT id, username, name, age, gender, phone, email, address, blood_group, status, admission_date, discharge_date FROM patients ORDER BY id DESC',
  doctors: 'SELECT id, username, name, specialization, phone, email, license_number FROM doctors ORDER BY name',
  receptionists: 'SELECT id, username, name, phone, email FROM receptionists ORDER BY id DESC',
  drugs: 'SELECT id, name, category, manufacturer, unit_price, stock_quantity, expiry_date, description FROM drugs ORDER BY name',
  appointments: `SELECT a.id, a.patient_id, a.doctor_id, a.appointment_date, a.reason, a.status,
    p.name AS patient_name, p.phone AS patient_phone, d.name AS doctor_name, d.specialization
    FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id
    ORDER BY a.appointment_date DESC`,
  prescriptions: `SELECT p.id, p.patient_id, p.doctor_id, p.appointment_id, p.diagnosis, p.notes, p.status, p.prescription_date,
    pt.name AS patient_name, d.name AS doctor_name, d.specialization
    FROM prescriptions p JOIN patients pt ON pt.id=p.patient_id JOIN doctors d ON d.id=p.doctor_id
    ORDER BY p.prescription_date DESC`,
  billing: `SELECT b.id, b.patient_id, b.amount, b.billing_date, b.description, b.status, p.name AS patient_name
    FROM billing b JOIN patients p ON p.id=b.patient_id ORDER BY b.billing_date DESC, b.id DESC`,
  admissions: `SELECT id, name, phone, age, gender, admission_date, discharge_date, status FROM patients
    ORDER BY (status='Admitted') DESC, admission_date DESC`
});

const readRoles = Object.freeze({
  patients: ['admin', 'doctor', 'receptionist'],
  doctors: ['admin', 'doctor', 'patient', 'receptionist'],
  receptionists: ['admin'],
  drugs: ['admin', 'doctor'],
  appointments: ['admin', 'doctor', 'patient', 'receptionist'],
  prescriptions: ['admin', 'doctor', 'patient'],
  billing: ['admin', 'patient', 'receptionist'],
  admissions: ['admin', 'receptionist']
});

function canWrite(type, role) {
  if (type === 'patients') return role === 'admin';
  if (['appointments', 'billing'].includes(type)) return ['admin', 'receptionist'].includes(role);
  if (['doctors', 'receptionists', 'drugs'].includes(type)) return role === 'admin';
  return false;
}

async function getList(type, role, userId) {
  let sql = listQueries[type];
  const values = [];
  if (type === 'appointments' && role === 'doctor') { sql = sql.replace('ORDER BY', 'WHERE a.doctor_id=? ORDER BY'); values.push(userId); }
  if (type === 'appointments' && role === 'patient') { sql = sql.replace('ORDER BY', 'WHERE a.patient_id=? ORDER BY'); values.push(userId); }
  if (type === 'prescriptions' && role === 'doctor') { sql = sql.replace('ORDER BY', 'WHERE p.doctor_id=? ORDER BY'); values.push(userId); }
  if (type === 'prescriptions' && role === 'patient') { sql = sql.replace('ORDER BY', 'WHERE p.patient_id=? ORDER BY'); values.push(userId); }
  if (type === 'billing' && role === 'patient') { sql = sql.replace('ORDER BY', 'WHERE b.patient_id=? ORDER BY'); values.push(userId); }
  const [records] = await pool.execute(sql, values);
  return records;
}

async function getPrescriptionItems(prescriptionId, role, userId) {
  let ownershipSql = '';
  const ownershipValues = [prescriptionId];
  if (role === 'patient') { ownershipSql = ' AND patient_id=?'; ownershipValues.push(userId); }
  if (role === 'doctor') { ownershipSql = ' AND doctor_id=?'; ownershipValues.push(userId); }
  const [prescriptions] = await pool.execute(`SELECT id FROM prescriptions WHERE id=?${ownershipSql}`, ownershipValues);
  if (!prescriptions.length) return null;
  const [items] = await pool.execute(`SELECT i.id, i.dosage, i.frequency, i.duration, i.instructions, d.name AS drug_name, d.unit_price
    FROM prescription_items i LEFT JOIN drugs d ON d.id=i.drug_id WHERE i.prescription_id=? ORDER BY i.id`, [prescriptionId]);
  return items;
}

function getInputValues(type, body, isUpdate) {
  const allowedFields = fields[type];
  const selectedFields = allowedFields.filter(key => Object.hasOwn(body, key) && !(key === 'password' && !body.password && isUpdate));
  const values = selectedFields.map(key => {
    if (key === 'password') return hashPassword(body.password);
    if (key === 'appointment_date') return normalizeDateTime(body[key]);
    return body[key] === '' ? null : body[key];
  });
  return { selectedFields, values };
}

async function create(type, body) {
  const { selectedFields, values } = getInputValues(type, body, false);
  const [result] = await pool.execute(
    `INSERT INTO ${type} (${selectedFields.join(',')}) VALUES (${selectedFields.map(() => '?').join(',')})`, values
  );
  return result.insertId;
}

async function update(type, id, body) {
  const { selectedFields, values } = getInputValues(type, body, true);
  if (!selectedFields.length) {
    const error = new Error('No updates were provided.');
    error.status = 400;
    throw error;
  }
  const [result] = await pool.execute(
    `UPDATE ${type} SET ${selectedFields.map(field => `${field}=?`).join(', ')} WHERE id=?`, [...values, id]
  );
  return result.affectedRows > 0;
}

async function remove(type, id) {
  const [result] = await pool.execute(`DELETE FROM ${type} WHERE id=?`, [id]);
  return result.affectedRows > 0;
}

async function updateAdmission(id, status, dates) {
  const [patients] = await pool.execute('SELECT id FROM patients WHERE id=?', [id]);
  if (!patients.length) return false;

  if (status === 'Admitted') {
    await pool.execute("UPDATE patients SET status='Admitted', admission_date=COALESCE(?, CURDATE()), discharge_date=NULL WHERE id=?", [dates.admission_date || null, id]);
    return true;
  }
  if (status === 'Discharged') {
    await pool.execute("UPDATE patients SET status='Discharged', discharge_date=COALESCE(?, CURDATE()) WHERE id=?", [dates.discharge_date || null, id]);
    return true;
  }
  await pool.execute('UPDATE patients SET status=NULL, admission_date=NULL, discharge_date=NULL WHERE id=?', [id]);
  return true;
}

async function updatePrescriptionStatus(id, status) {
  const [result] = await pool.execute('UPDATE prescriptions SET status=? WHERE id=?', [status, id]);
  return result.affectedRows > 0;
}

module.exports = { fields, listQueries, readRoles, canWrite, getList, getPrescriptionItems, create, update, remove, updateAdmission, updatePrescriptionStatus };
