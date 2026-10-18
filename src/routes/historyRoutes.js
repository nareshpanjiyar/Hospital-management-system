const express = require('express');
const { requireRoles } = require('../middleware/authMiddleware');
const asyncHandler = require('../utils/asyncHandler');
const historyController = require('../controllers/historyController');

const router = express.Router();

router.get('/:patientId', requireRoles('doctor'), asyncHandler(historyController.getPatientHistory));

module.exports = router;
