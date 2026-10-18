const History = require('../models/historyModel');
const { validId } = require('../utils/validation');

async function getPatientHistory(req, res) {
  const patientId = validId(req.params.patientId);
  const history = await History.findPatientHistory(patientId);
  if (!history.patient) return res.status(404).json({ error: 'Patient not found.' });
  res.json(history);
}

module.exports = { getPatientHistory };
