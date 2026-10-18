const express = require('express');
const asyncHandler = require('../utils/asyncHandler');
const publicController = require('../controllers/publicController');

const router = express.Router();

router.get('/doctors', asyncHandler(publicController.getDoctors));
router.post('/appointments', asyncHandler(publicController.bookAppointment));

module.exports = router;
