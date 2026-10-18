const path = require('node:path');

const viewsDirectory = path.join(__dirname, '..', '..', 'views');

function home(_req, res) {
  res.sendFile(path.join(viewsDirectory, 'index.html'));
}

function workspace(_req, res) {
  res.sendFile(path.join(viewsDirectory, 'app.html'));
}

module.exports = { home, workspace };
