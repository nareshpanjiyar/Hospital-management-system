const express = require('express');
const { requireAuth } = require('../middleware/authMiddleware');
const asyncHandler = require('../utils/asyncHandler');
const dashboardController = require('../controllers/dashboardController');

const router = express.Router();

router.get('/', requireAuth, asyncHandler(dashboardController.getDashboard));

module.exports = router;
