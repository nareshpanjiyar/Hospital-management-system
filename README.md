# HavenCare Hospital Management System

A four-role hospital management app built with Node.js, Express, MySQL, HTML, CSS, and browser JavaScript. The Node application serves its pages and JSON API from the same origin.

## Features

- Public doctor directory and appointment requests
- Role-based workspaces for administrators, doctors, patients, and receptionists
- Patient and staff account management
- Appointment scheduling, updates, and cancellations
- Drug inventory and low-stock visibility
- Prescriptions with medication instructions and patient history
- Billing and payment status tracking
- Patient admissions and discharge tracking
- Responsive layouts for desktop and mobile

## Requirements

- Node.js 18 or newer
- MySQL 8 or newer

## Setup

1. Install the Node dependencies:

   ```sh
   npm install
   ```

2. Create the database and its tables. The schema also adds sample accounts:

   ```sh
   mysql -u root -p < database/schema.sql
   ```

3. Copy `.env.example` to `.env` (`cp .env.example .env`), then set your MySQL connection values. Replace `SESSION_SECRET` with a long random value before using the app beyond a local demo.

4. Start the server:

   ```sh
   npm start
   ```

5. Open [http://localhost:3000](http://localhost:3000).

For development with automatic server restarts, use `npm run dev`.

## Demo accounts

| Role | Username | Password |
| --- | --- | --- |
| Administrator | `admin` | `admin123` |
| Doctor | `dr.smith` | `doctor123` |
| Patient | `john_doe` | `patient123` |
| Receptionist | `reception` | `reception123` |

The demo schema adds the starter accounts and passwords listed above. New passwords are stored as scrypt hashes. Public appointment requests create a patient account using the phone number as both the username and initial password.

## Project layout

```text
server.js                       Node.js entry point
src/
  app.js                         Express app setup and page serving
  config/database.js             MySQL connection pool
  controllers/                   Request and response logic
  middleware/                    Authentication and error handling
  models/                        Database queries and data operations
  routes/                        Page and API route definitions
  utils/                         Validation, passwords, and session tokens
views/                           Public and authenticated HTML pages
public/
  css/styles.css                 Page styles
  js/                            Browser-side interactions
database/schema.sql              MySQL schema and starter accounts
```

The backend follows MVC: routers map page and API paths to controllers, controllers use models for data access, and Express serves the HTML views with static files from `public/`.
