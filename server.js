require('dotenv').config();

const app = require('./src/app');

const port = Number(process.env.PORT || 3000);
const host = process.env.HOST || '127.0.0.1';
app.listen(port, host, () => {
  console.log(`Hospital Management System is available at http://localhost:${port}`);
});
