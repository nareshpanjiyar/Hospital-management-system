const landingDialog = document.getElementById('login-dialog');
const landingLogin = document.getElementById('login-form');
const loginMessage = document.getElementById('login-message');
const bookingForm = document.getElementById('public-booking');
const bookingMessage = document.getElementById('booking-message');

function setMessage(node, message, success = false) {
  node.textContent = message;
  node.classList.toggle('success', success);
}

document.querySelectorAll('[data-open-login]').forEach(button => button.addEventListener('click', () => {
  setMessage(loginMessage, '');
  landingDialog.showModal();
}));
document.querySelector('[data-close-login]').addEventListener('click', () => landingDialog.close());
landingDialog.addEventListener('click', event => { if (event.target === landingDialog) landingDialog.close(); });
document.getElementById('year').textContent = new Date().getFullYear();

async function loadPublicDoctors() {
  const select = document.getElementById('public-doctor');
  try {
    const response = await fetch('/api/public/doctors');
    const doctors = await response.json();
    if (!response.ok) throw new Error(doctors.error || 'Could not load doctors.');
    select.innerHTML = '<option value="">Choose a doctor</option>' + doctors.map(doctor =>
      `<option value="${doctor.id}">Dr. ${escapeHtml(doctor.name)} · ${escapeHtml(doctor.specialization)}</option>`).join('');
    const grid = document.getElementById('doctor-grid');
    const visible = doctors.slice(0, 3);
    grid.innerHTML = visible.length ? visible.map((doctor, index) => `
      <article class="doctor-card"><span class="doctor-avatar">${escapeHtml(initials(doctor.name))}</span><span class="doctor-arrow">↗</span>
      <h3>Dr. ${escapeHtml(doctor.name)}</h3><p>${escapeHtml(doctor.specialization)} · ${['Patient-first care', 'Experienced specialist', 'Here to listen'][index]}</p></article>`).join('') : '<div class="loading-card">Our doctor profiles will appear here soon.</div>';
  } catch (error) {
    select.innerHTML = '<option value="">Doctor list unavailable</option>';
    document.getElementById('doctor-grid').innerHTML = '<div class="loading-card">Doctor profiles are temporarily unavailable. You can still reach us by phone.</div>';
  }
}

function initials(name) { return String(name || 'HC').split(/\s+/).slice(0, 2).map(part => part[0]).join('').toUpperCase(); }
function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
}

landingLogin.addEventListener('submit', async event => {
  event.preventDefault();
  const submit = landingLogin.querySelector('button[type="submit"]');
  submit.disabled = true;
  setMessage(loginMessage, 'Signing you in…', true);
  const body = Object.fromEntries(new FormData(landingLogin).entries());
  try {
    const response = await fetch('/api/login', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Sign in failed.');
    window.location.href = '/app.html';
  } catch (error) {
    setMessage(loginMessage, error.message);
  } finally { submit.disabled = false; }
});

bookingForm.addEventListener('submit', async event => {
  event.preventDefault();
  const submit = bookingForm.querySelector('button[type="submit"]');
  submit.disabled = true;
  setMessage(bookingMessage, 'Sending your appointment request…', true);
  const body = Object.fromEntries(new FormData(bookingForm).entries());
  try {
    const response = await fetch('/api/public/appointments', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Could not book this appointment.');
    setMessage(bookingMessage, result.message, true);
    bookingForm.reset();
  } catch (error) { setMessage(bookingMessage, error.message); }
  finally { submit.disabled = false; }
});

fetch('/api/session').then(response => response.json()).then(({ user }) => {
  if (user) window.location.replace('/app.html');
}).catch(() => {});
loadPublicDoctors();
