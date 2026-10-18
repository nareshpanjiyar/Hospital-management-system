const express = require('express');
const asyncHandler = require('../utils/asyncHandler');
const authController = require('../controllers/authController');

const router = express.Router();

router.get('/session', authController.getSession);
router.post('/login', asyncHandler(authController.login));
router.post('/logout', authController.logout);

module.exports = router;
