const express = require('express');
const authRoutes = require('./authRoutes');
const publicRoutes = require('./publicRoutes');
const dashboardRoutes = require('./dashboardRoutes');
const recordRoutes = require('./recordRoutes');
const historyRoutes = require('./historyRoutes');

const router = express.Router();

router.use('/', authRoutes);
router.use('/public', publicRoutes);
router.use('/dashboard', dashboardRoutes);
router.use('/records', recordRoutes);
router.use('/history', historyRoutes);

module.exports = router;
