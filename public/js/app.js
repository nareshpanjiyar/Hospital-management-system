const content = document.getElementById('workspace-content');
const recordDialog = document.getElementById('record-dialog');
const recordFormContainer = document.getElementById('record-form-container');
const roleNames = { admin: 'Administrator', doctor: 'Doctor', patient: 'Patient', receptionist: 'Receptionist' };
const navByRole = {
  admin: [['dashboard', 'Overview', '⌂'], ['patients', 'Patients', '♙'], ['doctors', 'Doctors', '✚'], ['appointments', 'Appointments', '▦'], ['drugs', 'Drug inventory', '✳'], ['prescriptions', 'Prescriptions', '▤'], ['billing', 'Billing', '₹'], ['receptionists', 'Receptionists', '♧'], ['admissions', 'Admissions', '⌂']],
  doctor: [['dashboard', 'Overview', '⌂'], ['appointments', 'My appointments', '▦'], ['prescriptions', 'Prescriptions', '▤'], ['history', 'Patient history', '◷']],
  patient: [['dashboard', 'Overview', '⌂'], ['appointments', 'Appointments', '▦'], ['prescriptions', 'Prescriptions', '▤'], ['billing', 'My bills', '₹']],
  receptionist: [['dashboard', 'Overview', '⌂'], ['patients', 'Patients', '♙'], ['appointments', 'Appointments', '▦'], ['billing', 'Billing', '₹'], ['admissions', 'Admissions', '⌂']]
};
const typeTitles = { patients: 'Patients', doctors: 'Doctors', receptionists: 'Receptionists', drugs: 'Drug inventory', appointments: 'Appointments', prescriptions: 'Prescriptions', billing: 'Billing', admissions: 'Admissions' };
const state = { user: null, view: 'dashboard', records: [], options: {}, search: '', history: null };

async function api(url, options = {}) {
  const response = await fetch(url, {
    ...options,
    headers: { ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...(options.headers || {}) },
    body: options.body ? JSON.stringify(options.body) : undefined
  });
  const result = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(result.error || 'The request could not be completed.');
  return result;
}

function esc(value) {
  return String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char]);
}
function initials(name) { return String(name || 'HC').split(/\s+/).slice(0, 2).map(word => word[0] || '').join('').toUpperCase(); }
function niceDate(value, time = false) {
  if (!value) return '—';
  const date = new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return String(value);
  return new Intl.DateTimeFormat(undefined, time ? { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' } : { month: 'short', day: 'numeric', year: 'numeric' }).format(date);
}
function dateInput(value, withTime = false) {
  if (!value) return '';
  return String(value).replace(' ', 'T').slice(0, withTime ? 16 : 10);
}
function money(value) { return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'INR', maximumFractionDigits: 2 }).format(Number(value || 0)); }
function statusPill(value) { return `<span class="status-pill ${esc(String(value || '').toLowerCase())}">${esc(value || '—')}</span>`; }

function toast(message, error = false) {
  const region = document.getElementById('toast-region');
  const node = document.createElement('div');
  node.className = `toast${error ? ' error' : ''}`;
  node.textContent = message;
  region.append(node);
  setTimeout(() => node.remove(), 3500);
}

function setPageHeader() {
  const item = navByRole[state.user.role].find(entry => entry[0] === state.view);
  document.getElementById('page-title').textContent = item ? item[1] : 'Your overview';
  document.title = `${item ? item[1] : 'Workspace'} | HavenCare`;
  document.getElementById('user-name').textContent = state.user.name;
  document.getElementById('user-role').textContent = roleNames[state.user.role];
  document.getElementById('user-avatar').textContent = initials(state.user.name);
  document.getElementById('side-nav').innerHTML = navByRole[state.user.role].map(([view, title, icon]) =>
    `<a href="#${view}" data-view="${view}" class="${state.view === view ? 'active' : ''}"><span class="nav-icon">${icon}</span>${title}</a>`).join('');
}

function pageToolbar(title, description, action = '') {
  return `<div class="page-toolbar"><div><p class="eyebrow">${esc(roleNames[state.user.role].toUpperCase())} WORKSPACE</p><h2>${esc(title)}</h2><p>${esc(description)}</p></div>${action}</div>`;
}

async function loadView(view = state.view) {
  state.view = navByRole[state.user.role].some(entry => entry[0] === view) ? view : 'dashboard';
  state.search = '';
  setPageHeader();
  document.getElementById('sidebar').classList.remove('open');
  content.innerHTML = '<div class="loading-card">Loading your information <span class="loading-dots">···</span></div>';
  try {
    if (state.view === 'dashboard') return await renderDashboard();
    if (state.view === 'history') return await renderHistory();
    await renderRecords(state.view);
  } catch (error) {
    content.innerHTML = `<div class="panel"><div class="empty-state"><strong>We couldn't load this page.</strong>${esc(error.message)}</div></div>`;
  }
}

async function renderDashboard() {
  const data = await api('/api/dashboard');
  const greetings = {
    admin: 'Your hospital, at a glance.', doctor: 'Good care starts with a clear view.',
    patient: 'A little more support, every day.', receptionist: 'Your care desk, all in one place.'
  };
  const metrics = data.metrics.map(metric => `<article class="metric-card"><div class="metric-top"><span>${esc(metric.label)}</span><span class="metric-icon">${esc(metric.icon)}</span></div><div class="metric-value">${metric.currency ? money(metric.value) : esc(metric.value)}</div><div class="metric-caption">Updated just now</div></article>`).join('');
  const rows = (data.recent || []).map(row => {
    const person = row.patient_name || (state.user.role === 'patient' && row.doctor_name ? `Dr. ${row.doctor_name}` : '—');
    const practitioner = row.specialization || (row.doctor_name && state.user.role !== 'patient' ? `Dr. ${row.doctor_name}` : '');
    return `<tr><td><span class="table-primary">${esc(person)}</span>${practitioner ? `<span class="table-secondary">${esc(practitioner)}</span>` : ''}</td>
      <td>${esc(niceDate(row.appointment_date, true))}</td><td>${esc(row.reason || row.diagnosis || 'Visit')}</td><td>${statusPill(row.status)}</td></tr>`;
  }).join('');
  content.innerHTML = `<section class="welcome-row"><div><p class="eyebrow">${esc(roleNames[state.user.role].toUpperCase())} DASHBOARD</p><h2>${esc(greetings[state.user.role])}</h2><p>Here is what needs your attention today.</p></div><span class="status-pill active">${new Intl.DateTimeFormat(undefined, { weekday: 'long', month: 'long', day: 'numeric' }).format(new Date())}</span></section>
    <section class="metric-grid">${metrics}</section>
    <section class="panel dashboard-recent"><header class="panel-header"><div><h3>${state.user.role === 'patient' ? 'Your recent appointments' : state.user.role === 'doctor' ? 'Your upcoming care' : "Today's care overview"}</h3><p>A quick look at the latest activity.</p></div><button class="text-button" data-view="appointments">View appointments →</button></header>
    ${rows.length ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>${state.user.role === 'patient' ? 'Doctor / patient' : 'Patient'}</th><th>Date & time</th><th>Visit details</th><th>Status</th></tr></thead><tbody>${rows}</tbody></table></div>` : '<div class="empty-state"><strong>No appointments to show yet.</strong>New appointment activity will appear here.</div>'}</section>`;
}

function actionButton(label, action, id, extra = '', danger = false) {
  return `<button class="${danger ? 'text-button danger' : 'icon-button'}" data-action="${action}" data-id="${id}" ${extra}>${label}</button>`;
}

async function renderRecords(type) {
  state.records = await api(`/api/records/${type}`);
  const role = state.user.role;
  const canManage = ['admin', 'receptionist'].includes(role) && ['patients', 'appointments', 'billing'].includes(type) || role === 'admin' && ['doctors', 'receptionists', 'drugs'].includes(type);
  let addAction = '';
  if (canManage || type === 'prescriptions' && role === 'doctor' || type === 'appointments' && role === 'patient') {
    const label = type === 'patients' ? 'Add patient' : type === 'doctors' ? 'Add doctor' : type === 'receptionists' ? 'Add receptionist' : type === 'drugs' ? 'Add medication' : type === 'appointments' ? 'Book appointment' : type === 'billing' ? 'Create bill' : 'Write prescription';
    addAction = `<button class="button button-primary button-small" data-action="create" data-type="${type}">＋ ${label}</button>`;
  }
  const title = typeTitles[type] || type;
  const descriptions = {
    patients: role === 'receptionist' ? 'Look up patient records and register new patients.' : 'Patient contact details and care information.',
    doctors: 'Meet the clinicians caring for our patients.', appointments: 'Review, schedule, and follow up on visits.',
    drugs: 'Keep an eye on medication stock and expiry dates.', prescriptions: 'Treatment plans and medication instructions.',
    billing: 'Review charges and payment status.', admissions: 'Track current admissions and patient discharges.',
    receptionists: 'Manage care desk team accounts.'
  };
  const search = type === 'admissions' ? '' : `<input class="filter-input" id="record-search" type="search" placeholder="Search ${title.toLowerCase()}…">`;
  content.innerHTML = `${pageToolbar(title, descriptions[type] || '', addAction)}
    <section class="panel"><header class="panel-header"><div><h3>${esc(title)} list</h3><p>${state.records.length} record${state.records.length === 1 ? '' : 's'}</p></div><div class="toolbar-controls">${search}<select class="select-small" id="status-filter"><option value="all">All statuses</option><option>Scheduled</option><option>Completed</option><option>Cancelled</option><option>Pending</option><option>Paid</option><option>Admitted</option><option>Discharged</option><option>Active</option></select></div></header><div id="record-table-slot">${tableMarkup(type, state.records)}</div></section>`;
  const searchNode = document.getElementById('record-search');
  if (searchNode) searchNode.addEventListener('input', () => { state.search = searchNode.value.toLowerCase(); updateTable(type); });
  document.getElementById('status-filter').addEventListener('change', updateTable.bind(null, type));
}

function visibleRecords(type) {
  const query = state.search.trim();
  const filter = document.getElementById('status-filter')?.value || 'all';
  return state.records.filter(record => {
    const matchesText = !query || Object.values(record).some(value => String(value ?? '').toLowerCase().includes(query));
    return matchesText && (filter === 'all' || record.status === filter);
  });
}
function updateTable(type) { document.getElementById('record-table-slot').innerHTML = tableMarkup(type, visibleRecords(type)); }

function tableMarkup(type, records) {
  if (!records.length) return '<div class="empty-state"><strong>No matching records.</strong>Try another search, or add a new record.</div>';
  const role = state.user.role;
  const headings = {
    patients: ['Patient', 'Age / gender', 'Phone', 'Blood group', 'Admission', 'Actions'],
    doctors: ['Doctor', 'Specialization', 'Phone', 'Email', 'License', 'Actions'],
    receptionists: ['Receptionist', 'Username', 'Phone', 'Email', 'Actions'],
    drugs: ['Medication', 'Category / maker', 'Unit price', 'In stock', 'Expiry', 'Actions'],
    appointments: ['Patient', 'Doctor', 'Date & time', 'Visit reason', 'Status', 'Actions'],
    prescriptions: ['Patient', 'Doctor', 'Date', 'Diagnosis', 'Status', 'Actions'],
    billing: ['Bill', 'Patient', 'Billing date', 'Amount', 'Status', 'Actions'],
    admissions: ['Patient', 'Contact', 'Patient details', 'Admitted', 'Discharged', 'Status / update']
  }[type];
  const rows = records.map(record => {
    const id = Number(record.id);
    let cells = [];
    if (type === 'patients') cells = [
      `<span class="table-primary">${esc(record.name)}</span><span class="table-secondary">${esc(record.username)}</span>`,
      `${esc(record.age)} / ${esc(record.gender)}`, esc(record.phone), esc(record.blood_group || '—'), statusPill(record.status || 'Not admitted'),
      manageActions(type, record, role)
    ];
    if (type === 'doctors') cells = [
      `<span class="table-primary">Dr. ${esc(record.name)}</span><span class="table-secondary">${esc(record.username)}</span>`, esc(record.specialization), esc(record.phone), esc(record.email || '—'), esc(record.license_number || '—'), manageActions(type, record, role)
    ];
    if (type === 'receptionists') cells = [
      `<span class="table-primary">${esc(record.name)}</span>`, esc(record.username), esc(record.phone), esc(record.email || '—'), manageActions(type, record, role)
    ];
    if (type === 'drugs') cells = [
      `<span class="table-primary">${esc(record.name)}</span><span class="table-secondary">${esc(record.manufacturer || 'No manufacturer')}</span>`, `${esc(record.category || '—')}`, money(record.unit_price), `<span class="${Number(record.stock_quantity) < 50 ? 'table-primary' : ''}">${esc(record.stock_quantity)} ${Number(record.stock_quantity) < 50 ? ' · Low' : ''}</span>`, niceDate(record.expiry_date), manageActions(type, record, role)
    ];
    if (type === 'appointments') {
      const primary = role === 'patient' ? `Dr. ${record.doctor_name}` : record.patient_name;
      const secondary = role === 'patient' ? record.specialization : `Dr. ${record.doctor_name}`;
      const statusCell = role === 'doctor' ? `<select class="select-small" data-appointment-status="${id}"><option ${record.status === 'Scheduled' ? 'selected' : ''}>Scheduled</option><option ${record.status === 'Completed' ? 'selected' : ''}>Completed</option><option ${record.status === 'Cancelled' ? 'selected' : ''}>Cancelled</option></select>` : statusPill(record.status);
      const secondColumn = role === 'patient' ? (record.reason || 'Appointment details') : record.patient_phone || `Dr. ${record.doctor_name}`;
      cells = [`<span class="table-primary">${esc(primary)}</span><span class="table-secondary">${esc(secondary)}</span>`, esc(secondColumn), niceDate(record.appointment_date, true), esc(record.reason || 'General visit'), statusCell, role === 'patient' ? record.status === 'Scheduled' ? actionButton('Cancel', 'cancel', id, '', true) : '—' : role === 'doctor' ? 'Update status above' : manageActions(type, record, role)];
    }
    if (type === 'prescriptions') cells = [
      `<span class="table-primary">${esc(record.patient_name)}</span>`, `Dr. ${esc(record.doctor_name)}`, niceDate(record.prescription_date), esc(record.diagnosis || 'Care plan'), statusPill(record.status),
      `<div class="table-actions">${actionButton('Medications', 'items', id)}${role === 'admin' ? actionButton(record.status === 'Active' ? 'Complete' : 'Reopen', 'toggle-prescription', id, `data-status="${record.status}"`) : ''}</div>`
    ];
    if (type === 'billing') cells = [
      `<span class="table-primary">#${id}</span><span class="table-secondary">${esc(record.description || 'Hospital services')}</span>`, esc(record.patient_name), niceDate(record.billing_date), money(record.amount), statusPill(record.status), manageActions(type, record, role)
    ];
    if (type === 'admissions') cells = [
      `<span class="table-primary">${esc(record.name)}</span>`, esc(record.phone), `${esc(record.age)} / ${esc(record.gender)}`, niceDate(record.admission_date), niceDate(record.discharge_date), admissionActions(record)
    ];
    return `<tr data-row-search="${esc(Object.values(record).join(' ').toLowerCase())}">${cells.map(cell => `<td>${cell}</td>`).join('')}</tr>`;
  }).join('');
  return `<div class="table-wrap"><table class="data-table"><thead><tr>${headings.map(heading => `<th>${heading}</th>`).join('')}</tr></thead><tbody>${rows}</tbody></table></div>`;
}

function manageActions(type, record, role) {
  const canEdit = role === 'admin' || role === 'receptionist' && ['appointments', 'billing'].includes(type);
  return canEdit ? `<div class="table-actions">${actionButton('Edit', 'edit', record.id, `data-type="${type}"`)}${actionButton('Delete', 'delete', record.id, `data-type="${type}"`, true)}</div>` : '—';
}
function admissionActions(record) {
  const status = record.status || '';
  if (state.user.role === 'admin' || state.user.role === 'receptionist') {
    const next = status === 'Admitted' ? 'Discharged' : 'Admitted';
    return `<div class="table-actions">${statusPill(status || 'Not admitted')}${actionButton(next, 'admission', record.id, `data-status="${next}"`)}</div>`;
  }
  return statusPill(status || 'Not admitted');
}

const fieldDefinitions = {
  patients: [
    { key: 'name', label: 'Full name', required: true }, { key: 'username', label: 'Username', required: true }, { key: 'password', label: 'Password', required: true, type: 'password' },
    { key: 'age', label: 'Age', required: true, type: 'number' }, { key: 'gender', label: 'Gender', type: 'select', options: ['Male', 'Female', 'Other'] },
    { key: 'phone', label: 'Phone', required: true }, { key: 'email', label: 'Email', type: 'email' }, { key: 'blood_group', label: 'Blood group', type: 'select', options: ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'], optional: true }, { key: 'address', label: 'Address', type: 'textarea', wide: true }
  ],
  doctors: [
    { key: 'name', label: 'Full name', required: true }, { key: 'username', label: 'Username', required: true }, { key: 'password', label: 'Password', required: true, type: 'password' },
    { key: 'specialization', label: 'Specialization', required: true }, { key: 'phone', label: 'Phone', required: true }, { key: 'email', label: 'Email', type: 'email' }, { key: 'license_number', label: 'License number' }
  ],
  receptionists: [
    { key: 'name', label: 'Full name', required: true }, { key: 'username', label: 'Username', required: true }, { key: 'password', label: 'Password', required: true, type: 'password' }, { key: 'phone', label: 'Phone', required: true }, { key: 'email', label: 'Email', type: 'email' }
  ],
  drugs: [
    { key: 'name', label: 'Medication name', required: true }, { key: 'category', label: 'Category' }, { key: 'manufacturer', label: 'Manufacturer' },
    { key: 'unit_price', label: 'Unit price (₹)', type: 'number', step: '0.01', required: true }, { key: 'stock_quantity', label: 'Stock quantity', type: 'number', required: true }, { key: 'expiry_date', label: 'Expiry date', type: 'date' }, { key: 'description', label: 'Description', type: 'textarea', wide: true }
  ],
  appointments: [
    { key: 'patient_id', label: 'Patient', type: 'select-data', source: 'patients', display: 'name', required: true }, { key: 'doctor_id', label: 'Doctor', type: 'select-data', source: 'doctors', display: 'name', prefix: 'Dr. ', required: true },
    { key: 'appointment_date', label: 'Date & time', type: 'datetime-local', required: true }, { key: 'status', label: 'Status', type: 'select', options: ['Scheduled', 'Completed', 'Cancelled'], required: true }, { key: 'reason', label: 'Reason for visit', type: 'textarea', wide: true }
  ],
  billing: [
    { key: 'patient_id', label: 'Patient', type: 'select-data', source: 'patients', display: 'name', required: true }, { key: 'amount', label: 'Amount (₹)', type: 'number', step: '0.01', required: true },
    { key: 'billing_date', label: 'Billing date', type: 'date', required: true }, { key: 'status', label: 'Payment status', type: 'select', options: ['Pending', 'Paid'], required: true }, { key: 'description', label: 'Description', type: 'textarea', wide: true }
  ]
};

function optionMarkup(field, current) {
  if (field.type === 'select-data') {
    return `<option value="">Choose…</option>${(state.options[field.source] || []).map(row => `<option value="${row.id}" ${String(current ?? '') === String(row.id) ? 'selected' : ''}>${esc((field.prefix || '') + row[field.display])}</option>`).join('')}`;
  }
  const options = field.options || [];
  return `${field.optional ? '<option value="">Not specified</option>' : ''}${options.map(value => `<option value="${esc(value)}" ${String(current ?? '') === String(value) ? 'selected' : ''}>${esc(value)}</option>`).join('')}`;
}

function inputMarkup(field, record, isEdit) {
  if (field.createOnly && isEdit) return '';
  const requiredAttr = field.required && !(field.key === 'password' && isEdit) ? 'required' : '';
  const type = field.type || 'text';
  const value = field.type === 'datetime-local' ? dateInput(record?.[field.key], true) : field.type === 'date' ? dateInput(record?.[field.key]) : record?.[field.key] ?? '';
  const className = `field-label${field.wide ? ' form-wide' : ''}`;
  if (type === 'textarea') return `<label class="${className}">${esc(field.label)}<textarea class="field-input" name="${field.key}" ${requiredAttr}>${esc(value)}</textarea></label>`;
  if (type === 'select' || type === 'select-data') return `<label class="${className}">${esc(field.label)}<select class="field-input" name="${field.key}" ${requiredAttr}>${optionMarkup(field, record?.[field.key])}</select></label>`;
  const step = field.step ? `step="${field.step}"` : '';
  const optionalText = field.key === 'password' && isEdit ? ' (leave blank to keep current)' : '';
  return `<label class="${className}">${esc(field.label + optionalText)}<input class="field-input" type="${type}" name="${field.key}" value="${esc(value)}" ${step} ${requiredAttr} ${field.key === 'password' && isEdit ? 'autocomplete="new-password"' : ''}></label>`;
}

async function openRecordForm(type, record = null) {
  state.options = {};
  const definition = fieldDefinitions[type] || [];
  const sources = [...new Set(definition.filter(field => field.type === 'select-data').map(field => field.source))];
  await Promise.all(sources.map(async source => { state.options[source] = await api(`/api/records/${source}`); }));
  const edit = Boolean(record);
  recordFormContainer.innerHTML = `<h2 class="record-form-title">${edit ? 'Edit' : 'Add'} ${esc(type === 'drugs' ? 'medication' : type.slice(0, -1))}</h2><p class="record-form-note">Complete the details below, then save your changes.</p>
    <form class="record-form" id="record-form">${definition.map(field => inputMarkup(field, record, edit)).join('')}<div class="record-form-footer"><button class="text-button" type="button" data-close-record>Cancel</button><button class="button button-primary" type="submit">${edit ? 'Save changes' : 'Create record'}</button></div></form>`;
  recordFormContainer.querySelector('form').addEventListener('submit', async event => {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget).entries());
    if (type === 'appointments' && body.appointment_date) body.appointment_date = body.appointment_date.replace('T', ' ') + ':00';
    if (type === 'patients' || type === 'appointments' || type === 'billing') {
      if (body.age) body.age = Number(body.age);
      if (body.patient_id) body.patient_id = Number(body.patient_id);
      if (body.doctor_id) body.doctor_id = Number(body.doctor_id);
    }
    if (type === 'drugs') { body.stock_quantity = Number(body.stock_quantity); body.unit_price = Number(body.unit_price); }
    if (type === 'billing') { body.amount = Number(body.amount); }
    try {
      await api(edit ? `/api/records/${type}/${record.id}` : `/api/records/${type}`, { method: edit ? 'PUT' : 'POST', body });
      recordDialog.close(); toast(edit ? 'Record updated.' : 'Record created.'); await loadView(type);
    } catch (error) { toast(error.message, true); }
  });
  recordDialog.showModal();
}

async function openPatientAppointmentForm() {
  const doctors = await api('/api/records/doctors');
  state.options.doctors = doctors;
  recordFormContainer.innerHTML = `<h2 class="record-form-title">Book an appointment</h2><p class="record-form-note">Choose a clinician and the time that works for you.</p>
    <form class="record-form" id="patient-appointment-form">
      <label class="field-label form-wide">Doctor<select name="doctor_id" class="field-input" required><option value="">Choose a doctor…</option>${doctors.map(doctor => `<option value="${doctor.id}">Dr. ${esc(doctor.name)} · ${esc(doctor.specialization)}</option>`).join('')}</select></label>
      <label class="field-label form-wide">Date & time<input class="field-input" type="datetime-local" name="appointment_date" required></label>
      <label class="field-label form-wide">Reason for visit<textarea class="field-input" name="reason"></textarea></label>
      <div class="record-form-footer"><button class="text-button" type="button" data-close-record>Cancel</button><button class="button button-primary" type="submit">Request appointment</button></div>
    </form>`;
  document.getElementById('patient-appointment-form').addEventListener('submit', async event => {
    event.preventDefault();
    const body = Object.fromEntries(new FormData(event.currentTarget).entries());
    body.doctor_id = Number(body.doctor_id);
    body.appointment_date = body.appointment_date.replace('T', ' ') + ':00';
    try { await api('/api/records/appointments', { method: 'POST', body }); recordDialog.close(); toast('Appointment booked.'); await loadView('appointments'); }
    catch (error) { toast(error.message, true); }
  });
  recordDialog.showModal();
}

async function openPrescriptionForm() {
  const [patients, drugs] = await Promise.all([api('/api/records/patients'), api('/api/records/drugs')]);
  const availableDrugs = drugs.filter(drug => Number(drug.stock_quantity) > 0);
  state.options.patients = patients; state.options.drugs = availableDrugs;
  const patientOptions = patients.map(patient => `<option value="${patient.id}">${esc(patient.name)}</option>`).join('');
  recordFormContainer.innerHTML = `<h2 class="record-form-title">Write a prescription</h2><p class="record-form-note">Add the patient's diagnosis and medication instructions.</p>
    <form class="record-form" id="prescription-form">
      <label class="field-label form-wide">Patient<select name="patient_id" class="field-input" required><option value="">Choose a patient…</option>${patientOptions}</select></label>
      <label class="field-label form-wide">Diagnosis<textarea name="diagnosis" class="field-input"></textarea></label>
      <div class="medication-box"><h4>Medications</h4><div id="medication-rows"></div><button class="medication-add" type="button" id="add-medication">＋ Add another medication</button></div>
      <label class="field-label form-wide">Additional notes<textarea name="notes" class="field-input"></textarea></label>
      <div class="record-form-footer"><button class="text-button" type="button" data-close-record>Cancel</button><button class="button button-primary" type="submit">Save prescription</button></div>
    </form>`;
  const rows = document.getElementById('medication-rows');
  const addMedication = () => {
    const row = document.createElement('div'); row.className = 'medication-row';
    row.innerHTML = `<select name="drug_id" required><option value="">Medication</option>${availableDrugs.map(drug => `<option value="${drug.id}">${esc(drug.name)}</option>`).join('')}</select><input name="dosage" required placeholder="Dose"><input name="frequency" required placeholder="Frequency"><input name="duration" required placeholder="Duration"><input name="instructions" placeholder="Instructions"><button type="button" aria-label="Remove medication">×</button>`;
    row.querySelector('button').addEventListener('click', () => row.remove()); rows.append(row);
  };
  addMedication(); document.getElementById('add-medication').addEventListener('click', addMedication);
  document.getElementById('prescription-form').addEventListener('submit', async event => {
    event.preventDefault();
    const formData = new FormData(event.currentTarget);
    const body = { patient_id: Number(formData.get('patient_id')), diagnosis: formData.get('diagnosis'), notes: formData.get('notes'), items: [...rows.querySelectorAll('.medication-row')].map(row => ({
      drug_id: Number(row.querySelector('[name="drug_id"]').value), dosage: row.querySelector('[name="dosage"]').value,
      frequency: row.querySelector('[name="frequency"]').value, duration: row.querySelector('[name="duration"]').value,
      instructions: row.querySelector('[name="instructions"]').value
    })) };
    try { await api('/api/records/prescriptions', { method: 'POST', body }); recordDialog.close(); toast('Prescription saved.'); await loadView('prescriptions'); }
    catch (error) { toast(error.message, true); }
  });
  recordDialog.showModal();
}

async function viewItems(id) {
  try {
    const items = await api(`/api/records/prescriptions/${id}/items`);
    const record = state.records.find(item => Number(item.id) === Number(id));
    recordFormContainer.innerHTML = `<h2 class="record-form-title">Prescription details</h2><p class="record-form-note">${esc(record?.patient_name || 'Patient')} · ${niceDate(record?.prescription_date)}</p>
      <div class="timeline">${items.length ? items.map(item => `<article class="timeline-item"><h4>${esc(item.drug_name || 'Medication')} · ${esc(item.dosage)}</h4><p>${esc(item.frequency)} for ${esc(item.duration)}${item.instructions ? ` · ${esc(item.instructions)}` : ''}<br>Unit price ${money(item.unit_price)}</p></article>`).join('') : '<div class="empty-state">No medication details were added.</div>'}</div>`;
    recordDialog.showModal();
  } catch (error) { toast(error.message, true); }
}

async function changeStatus(type, id, body) {
  try { const result = await api(`/api/records/${type}/${id}`, { method: 'PUT', body }); toast(result.message || 'Updated.'); await loadView(type); }
  catch (error) { toast(error.message, true); }
}

async function renderHistory() {
  const patients = await api('/api/records/patients');
  content.innerHTML = `${pageToolbar('Patient history', 'Review a patient’s visits and treatment notes.')}
    <div class="history-layout"><section class="panel"><header class="panel-header"><div><h3>Choose a patient</h3><p>Search the patient list.</p></div></header><div class="panel-body"><input type="search" id="history-search" class="filter-input" style="width:100%;margin-bottom:10px" placeholder="Search patients…"><div id="history-patient-list"></div></div></section><section id="history-details"><div class="panel"><div class="empty-state"><strong>Select a patient to begin.</strong>Their visit timeline will appear here.</div></div></section></div>`;
  const list = document.getElementById('history-patient-list');
  const drawList = query => { list.innerHTML = patients.filter(patient => !query || `${patient.name} ${patient.phone}`.toLowerCase().includes(query)).slice(0, 20).map(patient => `<button class="history-patient-choice" data-patient-id="${patient.id}">${esc(patient.name)}<span>${esc(patient.phone)}</span></button>`).join('') || '<p class="record-form-note">No patients match.</p>'; };
  drawList('');
  document.getElementById('history-search').addEventListener('input', event => drawList(event.target.value.toLowerCase()));
}

async function showHistory(patientId) {
  try {
    const data = await api(`/api/history/${patientId}`);
    const patient = data.patient;
    const items = [
      ...data.appointments.map(item => ({ date: item.appointment_date, title: `Appointment · ${item.status}`, body: `Dr. ${item.doctor_name} · ${item.specialization}${item.reason ? ` · ${item.reason}` : ''}` })),
      ...data.prescriptions.map(item => ({ date: item.prescription_date, title: `Prescription · ${item.diagnosis || 'Care plan'}`, body: `Dr. ${item.doctor_name} · ${item.notes || item.status}` }))
    ].sort((a, b) => new Date(b.date) - new Date(a.date));
    document.getElementById('history-details').innerHTML = `<section class="panel history-person"><span class="doctor-avatar">${esc(initials(patient.name))}</span><h3>${esc(patient.name)}</h3><p>${esc(patient.age)} years · ${esc(patient.gender)}<br>${esc(patient.phone)}<br>Blood group: ${esc(patient.blood_group || 'Not recorded')}<br>Admission: ${esc(patient.status || 'Not admitted')}</p></section><section style="margin-top:12px"><h3 style="font:700 13px Manrope,sans-serif">Care timeline</h3><div class="timeline">${items.length ? items.map(item => `<article class="timeline-item"><h4>${esc(item.title)}</h4><p>${niceDate(item.date, true)}<br>${esc(item.body)}</p></article>`).join('') : '<div class="panel"><div class="empty-state">No history recorded for this patient.</div></div>'}</div></section>`;
  } catch (error) { toast(error.message, true); }
}

document.addEventListener('click', async event => {
  const nav = event.target.closest('[data-view]');
  if (nav) { event.preventDefault(); history.replaceState(null, '', `/app.html#${nav.dataset.view}`); loadView(nav.dataset.view); return; }
  if (event.target.closest('[data-close-record]')) { recordDialog.close(); return; }
  const patientChoice = event.target.closest('[data-patient-id]');
  if (patientChoice) { showHistory(patientChoice.dataset.patientId); return; }
  const action = event.target.closest('[data-action]');
  if (!action) return;
  const { action: kind, id, type } = action.dataset;
  if (kind === 'create') {
    try {
      if (type === 'prescriptions') await openPrescriptionForm();
      else if (type === 'appointments' && state.user.role === 'patient') await openPatientAppointmentForm();
      else await openRecordForm(type);
    }
    catch (error) { toast(error.message, true); }
  } else if (kind === 'edit') {
    try { const record = state.records.find(item => Number(item.id) === Number(id)); if (record) await openRecordForm(type, record); }
    catch (error) { toast(error.message, true); }
  } else if (kind === 'delete') {
    if (!window.confirm('Delete this record? This may also delete related care records.')) return;
    try { await api(`/api/records/${type}/${id}`, { method: 'DELETE' }); toast('Record deleted.'); await loadView(type); }
    catch (error) { toast(error.message, true); }
  } else if (kind === 'cancel') {
    if (!window.confirm('Cancel this appointment?')) return;
    await changeStatus('appointments', id, { status: 'Cancelled' });
  } else if (kind === 'items') { viewItems(id); }
  else if (kind === 'toggle-prescription') {
    const status = action.dataset.status === 'Active' ? 'Completed' : 'Active'; await changeStatus('prescriptions', id, { status });
  } else if (kind === 'admission') {
    await changeStatus('admissions', id, { status: action.dataset.status });
  }
});

document.addEventListener('change', event => {
  const statusSelect = event.target.closest('[data-appointment-status]');
  if (statusSelect) changeStatus('appointments', statusSelect.dataset.appointmentStatus, { status: statusSelect.value });
});

document.querySelectorAll('[data-close-record]').forEach(button => button.addEventListener('click', () => recordDialog.close()));
recordDialog.addEventListener('click', event => { if (event.target === recordDialog) recordDialog.close(); });
document.getElementById('logout-button').addEventListener('click', async () => {
  try { await api('/api/logout', { method: 'POST' }); } finally { window.location.replace('/'); }
});
document.getElementById('menu-toggle').addEventListener('click', () => document.getElementById('sidebar').classList.toggle('open'));

async function start() {
  try {
    const { user } = await api('/api/session');
    if (!user) return window.location.replace('/');
    state.user = user;
    const requestedView = location.hash.slice(1) || 'dashboard';
    await loadView(requestedView);
  } catch { window.location.replace('/'); }
}

start();
