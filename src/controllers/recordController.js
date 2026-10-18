const Record = require('../models/recordModel');
const Appointment = require('../models/appointmentModel');
const Prescription = require('../models/prescriptionModel');
const { required, validId } = require('../utils/validation');

function requireCreateFields(type, body) {
  const requiredFields = {
    patients: ['username', 'name', 'age', 'phone'],
    doctors: ['username', 'name', 'specialization', 'phone'],
    receptionists: ['username', 'name', 'phone'],
    drugs: ['name'],
    appointments: ['patient_id', 'doctor_id', 'appointment_date'],
    billing: ['patient_id', 'amount', 'billing_date']
  }[type] || [];
  for (const field of requiredFields) required(body[field], field.replaceAll('_', ' '));
}

async function list(req, res) {
  const { type } = req.params;
  if (!Record.listQueries[type] || !Record.readRoles[type]?.includes(req.user.role)) {
    return res.status(403).json({ error: 'This list is not available for your account.' });
  }
  res.json(await Record.getList(type, req.user.role, req.user.id));
}

async function prescriptionItems(req, res) {
  if (!['admin', 'doctor', 'patient'].includes(req.user.role)) {
    return res.status(403).json({ error: 'Not allowed.' });
  }
  const id = validId(req.params.id);
  const items = await Record.getPrescriptionItems(id, req.user.role, req.user.id);
  if (!items) return res.status(404).json({ error: 'Prescription not found.' });
  res.json(items);
}

async function create(req, res) {
  const { type } = req.params;
  const body = req.body || {};

  if (type === 'prescriptions') {
    if (req.user.role !== 'doctor') return res.status(403).json({ error: 'Only doctors can write prescriptions.' });
    required(body.patient_id, 'Patient');
    if (!Array.isArray(body.items) || body.items.length === 0) required(null, 'At least one medication');
    for (const item of body.items) {
      required(item.drug_id, 'Medication');
      required(item.dosage, 'Dosage');
      required(item.frequency, 'Frequency');
      required(item.duration, 'Duration');
    }
    const id = await Prescription.create(req.user.id, body);
    return res.status(201).json({ id, message: 'Prescription saved.' });
  }

  if (type === 'appointments' && req.user.role === 'patient') {
    required(body.doctor_id, 'Doctor');
    required(body.appointment_date, 'Appointment date');
    const id = await Appointment.createForPatient(req.user.id, body);
    return res.status(201).json({ id, message: 'Appointment booked.' });
  }

  const mayRegisterPatient = type === 'patients' && req.user.role === 'receptionist';
  if (!Record.fields[type] || (!Record.canWrite(type, req.user.role) && !mayRegisterPatient)) {
    return res.status(403).json({ error: 'You cannot create this record.' });
  }
  if (['patients', 'doctors', 'receptionists'].includes(type)) required(body.password, 'Password');
  requireCreateFields(type, body);

  const id = await Record.create(type, body);
  res.status(201).json({ id, message: 'Record created.' });
}

async function update(req, res) {
  const { type } = req.params;
  const id = validId(req.params.id);
  const body = req.body || {};

  if (type === 'admissions') {
    if (!['admin', 'receptionist'].includes(req.user.role)) return res.status(403).json({ error: 'You cannot update admissions.' });
    if (!['Admitted', 'Discharged', 'Not admitted'].includes(body.status)) {
      return res.status(400).json({ error: 'Select Admitted, Discharged, or Not admitted.' });
    }
    const exists = await Record.updateAdmission(id, body.status, body);
    if (!exists) return res.status(404).json({ error: 'Patient not found.' });
    return res.json({ message: 'Admission details updated.' });
  }

  if (type === 'appointments' && req.user.role === 'doctor') {
    if (!['Scheduled', 'Completed', 'Cancelled'].includes(body.status)) {
      return res.status(400).json({ error: 'Select a valid appointment status.' });
    }
    const updated = await Appointment.updateDoctorStatus(id, req.user.id, body.status);
    if (!updated) return res.status(404).json({ error: 'Appointment not found.' });
    return res.json({ message: 'Appointment status updated.' });
  }

  if (type === 'appointments' && req.user.role === 'patient') {
    const updated = await Appointment.cancelForPatient(id, req.user.id);
    if (!updated) return res.status(404).json({ error: 'Appointment not found or cannot be cancelled.' });
    return res.json({ message: 'Appointment cancelled.' });
  }

  if (type === 'prescriptions' && req.user.role === 'admin') {
    if (!['Active', 'Completed'].includes(body.status)) return res.status(400).json({ error: 'Select Active or Completed.' });
    const updated = await Record.updatePrescriptionStatus(id, body.status);
    if (!updated) return res.status(404).json({ error: 'Prescription not found.' });
    return res.json({ message: 'Prescription status updated.' });
  }

  if (!Record.fields[type] || !Record.canWrite(type, req.user.role)) {
    return res.status(403).json({ error: 'You cannot update this record.' });
  }
  const updated = await Record.update(type, id, body);
  if (!updated) return res.status(404).json({ error: 'Record not found.' });
  res.json({ message: 'Record updated.' });
}

async function remove(req, res) {
  const { type } = req.params;
  const id = validId(req.params.id);
  if (!Record.fields[type] || !Record.canWrite(type, req.user.role)) {
    return res.status(403).json({ error: 'You cannot delete this record.' });
  }
  const deleted = await Record.remove(type, id);
  if (!deleted) return res.status(404).json({ error: 'Record not found.' });
  res.json({ message: 'Record deleted.' });
}

module.exports = { list, prescriptionItems, create, update, remove };
