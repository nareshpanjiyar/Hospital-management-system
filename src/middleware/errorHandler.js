function notFound(_req, res) {
  res.status(404).json({ error: 'The requested page or API endpoint was not found.' });
}

function errorHandler(error, _req, res, _next) {
  console.error(error);
  if (res.headersSent) return;

  const status = error.status || (error.code === 'ER_DUP_ENTRY' ? 409 : 500);
  const message = error.status || error.code === 'ER_DUP_ENTRY'
    ? (error.code === 'ER_DUP_ENTRY' ? 'That username or phone number is already in use.' : error.message)
    : 'The server could not complete that request.';
  res.status(status).json({ error: message });
}

module.exports = { notFound, errorHandler };
