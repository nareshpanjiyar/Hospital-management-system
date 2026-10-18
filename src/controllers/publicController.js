const Doctor = require('../models/doctorModel');
const Appointment = require('../models/appointmentModel');
const { required } = require('../utils/validation');

async function getDoctors(_req, res) {
  res.json(await Doctor.findPublicDoctors());
}

async function bookAppointment(req, res) {
  const details = req.body || {};
  required(details.name, 'Name');
  required(details.age, 'Age');
  required(details.phone, 'Phone');
  required(details.doctor_id, 'Doctor');
  required(details.appointment_date, 'Appointment date');

  await Appointment.createPublicAppointment(details);
  res.status(201).json({
    message: 'Your appointment request is booked. Use your phone number as your username and password to sign in.'
  });
}

module.exports = { getDoctors, bookAppointment };
