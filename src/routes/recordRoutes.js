const express = require('express');
const { requireAuth } = require('../middleware/authMiddleware');
const asyncHandler = require('../utils/asyncHandler');
const recordController = require('../controllers/recordController');

const router = express.Router();

router.use(requireAuth);
router.get('/prescriptions/:id/items', asyncHandler(recordController.prescriptionItems));
router.get('/:type', asyncHandler(recordController.list));
router.post('/:type', asyncHandler(recordController.create));
router.put('/:type/:id', asyncHandler(recordController.update));
router.delete('/:type/:id', asyncHandler(recordController.remove));

module.exports = router;
