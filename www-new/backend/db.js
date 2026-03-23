const initSqlJs = require('sql.js');
const fs = require('fs');
const path = require('path');

const DB_PATH = path.resolve(__dirname, '../../db/database.db');
const SCHEMA_PATH = path.resolve(__dirname, '../../db/schema.sql');

let db = null;
let SQL = null;

async function getDb() {
  if (db) return db;

  SQL = await initSqlJs();

  if (fs.existsSync(DB_PATH)) {
    const fileBuffer = fs.readFileSync(DB_PATH);
    db = new SQL.Database(fileBuffer);
  } else {
    db = new SQL.Database();
    const schema = fs.readFileSync(SCHEMA_PATH, 'utf8');
    db.run(schema);
    persist();
  }

  return db;
}

function persist() {
  if (!db) return;
  const data = db.export();
  const dir = path.dirname(DB_PATH);
  if (!fs.existsSync(dir)) fs.mkdirSync(dir, { recursive: true });
  fs.writeFileSync(DB_PATH, Buffer.from(data));
}

// Helper: run a query that returns rows as array of objects
function query(db, sql, params = []) {
  const stmt = db.prepare(sql);
  stmt.bind(params);
  const rows = [];
  while (stmt.step()) {
    rows.push(stmt.getAsObject());
  }
  stmt.free();
  return rows;
}

// Helper: run a mutating statement, persist, and return the last inserted row id
function run(db, sql, params = []) {
  db.run(sql, params);
  // last_insert_rowid() must be read immediately on the same db instance
  const result = db.exec('SELECT last_insert_rowid() AS id');
  persist();
  if (result.length > 0 && result[0].values.length > 0) {
    return result[0].values[0][0];
  }
  return null;
}

// Helper: get single row
function get(db, sql, params = []) {
  const rows = query(db, sql, params);
  return rows[0] || null;
}

module.exports = { getDb, persist, query, run, get };
