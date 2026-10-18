function required(value, label) {
  if (value === undefined || value === null || String(value).trim() === '') {
    const error = new Error(`${label} is required.`);
    error.status = 400;
    throw error;
  }
}

function validId(value) {
  const id = Number(value);
  if (!Number.isInteger(id) || id < 1) {
    const error = new Error('A valid record ID is required.');
    error.status = 400;
    throw error;
  }
  return id;
}

function normalizeDateTime(value) {
  if (typeof value !== 'string') return value;
  const normalized = value.replace('T', ' ');
  return normalized.length === 16 ? `${normalized}:00` : normalized;
}

module.exports = { required, validId, normalizeDateTime };
