 🏥 Hospital Management System (HMS)

A comprehensive web-based Hospital Management System built with PHP, MySQL, HTML5, CSS3 (Bootstrap 5), and JavaScript. It supports four roles – Admin, Doctor, Patient, and Receptionist – along with a public appointment booking module.

---

## 🚀 Features

- 🔐 **Multi-Role Login System** (Admin, Doctor, Patient, Receptionist)
- 📊 **Admin Dashboard** with real‑time statistics (patients, doctors, appointments, revenue, low stock alerts)
- 👩‍⚕️ **Patient Management** (add, edit, delete, search, filter by blood group/gender)
- 👨‍⚕️ **Doctor Management** (add, edit, delete, search by specialization)
- 📅 **Appointment Booking** (public booking without login, role‑based booking, status updates)
- 💊 **Drug Inventory** (add, edit, delete, stock tracking, expiry warnings, low‑stock alerts)
- 📝 **Electronic Prescriptions** (write prescriptions with multiple medications, view history)
- 💰 **Billing Module** (generate bills, track payment status, revenue dashboard)
- 🛏️ **Admission/Discharge** (admit patients, record discharge date)
- 👤 **Receptionist Panel** (register new patients, book appointments, generate bills, manage admissions)
- 📱 **Responsive Design** – Bootstrap 5, works on desktop and mobile
- 🔒 **Secure** – Prepared statements (SQL injection prevention), session‑based authentication
- 🖼️ **Clean & Modern UI** with sidebar navigation and Font Awesome icons

---

## 🧰 Technology Stack

| Layer       | Technology |
|-------------|------------|
| Frontend    | HTML5, CSS3, Bootstrap 5, JavaScript, Font Awesome |
| Backend     | PHP (procedural, PDO‑style with `mysqli` prepared statements) |
| Database    | MySQL (8.0+) |
| Server      | Apache (XAMPP / WAMP / LAMP) |

---

## 📸 Screenshots

> *Replace these placeholders with actual screenshots of your application*

| Login Screen | Admin Dashboard |
|--------------|-----------------|
| ![Login](/login.png) | ![Dashboard](/admin_dashboard.png) |

| Doctor Prescription | Patient Appointment Booking |
|---------------------|----------------------------|
| ![Prescription](/prescription.png) | ![Appointment](/appointment.png) |

---

## 📋 Prerequisites

- A local server environment like **XAMPP** (Apache + MySQL + PHP)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web browser (Chrome, Firefox, etc.)

---

## ⚙️ Installation & Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/your-username/hospital-management-system.git
Move the project folder to your XAMPP htdocs directory:

Windows: C:\xampp\htdocs\

macOS: /Applications/XAMPP/htdocs/

Linux: /opt/lampp/htdocs/

Start Apache and MySQL from the XAMPP control panel.

Create the database

Open phpMyAdmin (http://localhost/phpmyadmin)

Create a new database named hospital_db1 (or any name you prefer)

Import the provided hospital.sql file into the database.

Configure database connection

Open includes/config.php

Update the database credentials if needed:

php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hospital_db1');
Run the application

Visit http://localhost/hospital-management-system (adjust folder name if different)

🔑 Demo Credentials
Role	Username	Password
Admin	admin	admin123
Doctor	dr.smith	doctor123
Patient	john_doe	patient123
Receptionist	reception	reception123
📁 Project Structure
text
hospital-management-system/
├── index.php                  # Public homepage with login modal & appointment booking
├── includes/
│   ├── config.php             # Database connection & session start
│   ├── sidebar-admin.php      # Sidebar navigation for Admin
│   ├── sidebar-doctor.php     # Sidebar for Doctor
│   ├── sidebar-patient.php    # Sidebar for Patient
│   ├── sidebar-receptionist.php
│   └── navbar.php             # Top navigation bar
├── admin/
│   ├── dashboard.php
│   ├── patients.php
│   ├── doctors.php
│   ├── appointments.php
│   ├── drugs.php
│   ├── prescriptions.php
│   ├── billing.php
│   ├── receptionists.php
│   └── admissions.php
├── doctor/
│   ├── dashboard.php
│   ├── appointments.php
│   ├── prescriptions.php
│   └── patient-history.php
├── patient/
│   ├── dashboard.php
│   ├── appointments.php
│   ├── prescriptions.php
│   └── billing.php
├── receptionist/
│   ├── dashboard.php
│   ├── register-patient.php
│   ├── appointments.php
│   ├── billing.php
│   └── admissions.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── script.js
│   └── images/
├── logout.php
├── hospital.sql               # Database schema + sample data
└── README.md
🧪 How to Use
Public User – On the homepage, click "Login" and then "Book Appointment" to book without an account.

Admin – Manage patients, doctors, receptionists, drugs, view prescriptions and bills.

Doctor – View your appointments, write prescriptions, check patient history.

Patient – View your appointments, prescriptions, bills; book new appointments.

Receptionist – Register new patients, book appointments, generate bills, manage admissions.

📝 Notes
Passwords are stored in plain text for demonstration purposes. Do not use in production without implementing password hashing (e.g., password_hash()).

This project is intended for educational / portfolio purposes.

🤝 Contributing
Contributions are welcome! Please fork the repository and submit a pull request. For major changes, open an issue first to discuss what you would like to change.

📄 License
This project is licensed under the MIT License. See the LICENSE file for details.

❤️ Acknowledgements
Bootstrap

Font Awesome

XAMPP


Made with ❤️ by Naresh Kumar Panjiyar

