const Dashboard = require('../models/dashboardModel');

async function getDashboard(req, res) {
  let dashboard;
  if (req.user.role === 'admin') dashboard = await Dashboard.getAdminDashboard();
  else if (req.user.role === 'doctor') dashboard = await Dashboard.getDoctorDashboard(req.user.id);
  else if (req.user.role === 'patient') dashboard = await Dashboard.getPatientDashboard(req.user.id);
  else dashboard = await Dashboard.getReceptionistDashboard();
  res.json(dashboard);
}

module.exports = { getDashboard };
