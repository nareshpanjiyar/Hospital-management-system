const path = require('node:path');
const express = require('express');
const apiRoutes = require('./routes');
const pageRoutes = require('./routes/pageRoutes');
const { attachUser } = require('./middleware/authMiddleware');
const { notFound, errorHandler } = require('./middleware/errorHandler');

const app = express();
const publicDirectory = path.join(__dirname, '..', 'public');

app.disable('x-powered-by');
app.use(express.json({ limit: '1mb' }));
app.use(express.urlencoded({ extended: false }));
app.use(attachUser);

app.use('/api', apiRoutes);
app.use('/api', notFound);
app.use(express.static(publicDirectory));
app.use('/', pageRoutes);

app.use(notFound);
app.use(errorHandler);

module.exports = app;
