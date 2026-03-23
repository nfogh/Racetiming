const express = require('express');
const cors = require('cors');
const session = require('express-session');
const bcrypt = require('bcryptjs');
const path = require('path');
const fs = require('fs');
const { getDb, query, run, get } = require('./db');

const app = express();
const PORT = process.env.PORT || 3000;

// ── Config ────────────────────────────────────────────────────────────────────

const CONFIG_PATH = path.resolve(__dirname, '../../www/config/config.ini');

function loadConfig() {
  if (!fs.existsSync(CONFIG_PATH)) return {};
  const text = fs.readFileSync(CONFIG_PATH, 'utf8');
  const config = {};
  let section = null;
  for (const line of text.split('\n')) {
    const t = line.trim();
    if (!t || t.startsWith(';') || t.startsWith('#')) continue;
    const sm = t.match(/^\[(.+)\]$/);
    if (sm) { section = sm[1]; config[section] = {}; continue; }
    const kv = t.match(/^([^=]+)=(.*)$/);
    if (kv && section) config[section][kv[1].trim()] = kv[2].trim();
  }
  return config;
}

// ── Middleware ────────────────────────────────────────────────────────────────

app.use(cors({ origin: true, credentials: true }));
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use(session({
  secret: process.env.SESSION_SECRET || 'racetiming-secret-change-me',
  resave: false,
  saveUninitialized: false,
  cookie: { httpOnly: true, maxAge: 8 * 60 * 60 * 1000 }
}));

app.use('/assets', express.static(path.resolve(__dirname, '../../www/assets')));

// ── Auth middleware ───────────────────────────────────────────────────────────

function requireAuth(req, res, next) {
  if (req.session && req.session.loggedin) return next();
  res.status(401).json({ error: 'Not authenticated' });
}

function requireApiKey(req, res, next) {
  const apikey = req.query.apikey || req.body.apikey;
  if (!apikey) return res.status(401).json({ error: 'Missing apikey' });
  req.apikey = apikey;
  next();
}

// ── SSE broadcast ─────────────────────────────────────────────────────────────

const sseClients = new Map();

function broadcastRaceUpdate(raceid) {
  const clients = sseClients.get(String(raceid));
  if (!clients || clients.size === 0) return;
  for (const client of clients) {
    try { client.write('data: update\n\n'); } catch (_) {}
  }
}

// ── Auth routes ───────────────────────────────────────────────────────────────

app.post('/api/auth/login', async (req, res) => {
  const { username, password } = req.body;
  if (!username || !password) return res.status(400).json({ error: 'Missing credentials' });
  const config = loadConfig();
  if (config.admin && config.admin.name === username && config.admin.password) {
    if (await bcrypt.compare(password, config.admin.password)) {
      req.session.loggedin = true;
      req.session.username = username;
      req.session.id_admin = -1;
      return res.json({ success: true, username });
    }
  }
  const db = await getDb();
  const row = get(db, 'SELECT id, name, password FROM admins WHERE name = ?', [username]);
  if (row && await bcrypt.compare(password, row.password)) {
    req.session.loggedin = true;
    req.session.username = username;
    req.session.id_admin = row.id;
    return res.json({ success: true, username });
  }
  res.status(401).json({ error: 'Invalid username or password' });
});

app.post('/api/auth/logout', (req, res) => {
  req.session.destroy();
  res.json({ success: true });
});

app.get('/api/auth/me', (req, res) => {
  if (req.session && req.session.loggedin) {
    res.json({ loggedin: true, username: req.session.username });
  } else {
    res.json({ loggedin: false });
  }
});

// ── Public: races ─────────────────────────────────────────────────────────────

app.get('/api/races', async (req, res) => {
  const db = await getDb();
  res.json(query(db, 'SELECT id, name, description, start, finish, address, latitude, longitude, lap_length FROM races ORDER BY finish DESC'));
});

app.get('/api/races/:id', async (req, res) => {
  const db = await getDb();
  const race = get(db, 'SELECT id, name, description, start, finish, address, latitude, longitude, lap_length FROM races WHERE id = ?', [req.params.id]);
  if (!race) return res.status(404).json({ error: 'Race not found' });
  res.json(race);
});

// ── Public: live results ──────────────────────────────────────────────────────

app.get('/api/races/:id/times', async (req, res) => {
  const db = await getDb();
  const raceid = req.params.id;
  const race = get(db, 'SELECT id, name, description, address, latitude, longitude, lap_length, start, finish FROM races WHERE id = ?', [raceid]);
  if (!race) return res.status(404).json({ error: 'Race not found' });

  const rows = query(db, `
    SELECT
      numbers.id        AS numberid,
      numbers.number,
      numbers.expected_time,
      numbers.expected_laps,
      (runners.name || ' ' || runners.surname) AS name,
      teams.name        AS teamname,
      GROUP_CONCAT(events.timestamp || '|' || events.event || '|' || events.msecs, ',') AS events
    FROM runners
    JOIN  numbers ON numbers.runnerid = runners.id
    LEFT JOIN events ON events.numberid = numbers.id
    LEFT JOIN teams  ON teams.id = numbers.teamid
    WHERE numbers.raceid = ?
    GROUP BY numbers.id
    ORDER BY teams.id ASC, numbers.number ASC
  `, [raceid]);

  const runners = rows.map(row => {
    const events = [];
    if (row.events) {
      for (const e of row.events.split(',')) {
        const [ts, type, msecs] = e.split('|');
        events.push({ timestamp: ts, type: parseInt(type), msecs: parseInt(msecs) || 0 });
      }
    }
    return {
      numberid: row.numberid,
      number: row.number,
      name: row.name,
      teamname: row.teamname || null,
      expected_time: row.expected_time,
      expected_laps: row.expected_laps,
      events
    };
  });

  res.json({ race, runners });
});

// ── SSE: live race stream ─────────────────────────────────────────────────────

app.get('/api/races/:id/stream', (req, res) => {
  const raceid = req.params.id;
  res.setHeader('Content-Type', 'text/event-stream');
  res.setHeader('Cache-Control', 'no-cache');
  res.setHeader('Connection', 'keep-alive');
  res.flushHeaders();

  if (!sseClients.has(raceid)) sseClients.set(raceid, new Set());
  sseClients.get(raceid).add(res);

  const heartbeat = setInterval(() => {
    try { res.write(': heartbeat\n\n'); } catch (_) {}
  }, 15000);

  req.on('close', () => {
    clearInterval(heartbeat);
    sseClients.get(raceid).delete(res);
  });
});

// ── Admin: races ──────────────────────────────────────────────────────────────

app.get('/api/admin/races', requireAuth, async (req, res) => {
  const db = await getDb();
  res.json(query(db, 'SELECT * FROM races ORDER BY start DESC'));
});

app.post('/api/admin/races', requireAuth, async (req, res) => {
  const { name, description, address, start, finish, lap_length, latitude, longitude } = req.body;
  const db = await getDb();
  try {
    const id = run(db, 'INSERT INTO races (name, description, address, start, finish, lap_length, latitude, longitude) VALUES (?,?,?,?,?,?,?,?)',
      [name, description || '', address || '', start || null, finish || null,
       lap_length !== '' && lap_length != null ? Number(lap_length) : 0,
       latitude !== '' && latitude != null ? Number(latitude) : null,
       longitude !== '' && longitude != null ? Number(longitude) : null]);
    res.json({ id });
  } catch (e) {
    res.status(400).json({ error: e.message });
  }
});

app.put('/api/admin/races/:id', requireAuth, async (req, res) => {
  const { name, description, address, start, finish, lap_length, latitude, longitude } = req.body;
  const db = await getDb();
  try {
    run(db, 'UPDATE races SET name=?, description=?, address=?, start=?, finish=?, lap_length=?, latitude=?, longitude=? WHERE id=?',
      [name, description || '', address || '', start || null, finish || null,
       lap_length !== '' && lap_length != null ? Number(lap_length) : 0,
       latitude !== '' && latitude != null ? Number(latitude) : null,
       longitude !== '' && longitude != null ? Number(longitude) : null,
       req.params.id]);
    res.json({ success: true });
  } catch (e) {
    res.status(400).json({ error: e.message });
  }
});

app.delete('/api/admin/races/:id', requireAuth, async (req, res) => {
  const db = await getDb();
  try {
    run(db, 'DELETE FROM races WHERE id = ?', [req.params.id]);
    res.json({ success: true });
  } catch (e) {
    res.status(400).json({ error: e.message });
  }
});

// ── Admin: runners ────────────────────────────────────────────────────────────

app.get('/api/admin/runners', requireAuth, async (req, res) => {
  const db = await getDb();
  res.json(query(db, 'SELECT * FROM runners ORDER BY surname, name'));
});

app.post('/api/admin/runners', requireAuth, async (req, res) => {
  const { name, surname } = req.body;
  const db = await getDb();
  try {
    const id = run(db, 'INSERT INTO runners (name, surname) VALUES (?,?)', [name, surname]);
    res.json({ id });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.put('/api/admin/runners/:id', requireAuth, async (req, res) => {
  const { name, surname } = req.body;
  const db = await getDb();
  try {
    run(db, 'UPDATE runners SET name=?, surname=? WHERE id=?', [name, surname, req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.delete('/api/admin/runners/:id', requireAuth, async (req, res) => {
  const db = await getDb();
  try {
    run(db, 'DELETE FROM runners WHERE id = ?', [req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

// ── Admin: tags ───────────────────────────────────────────────────────────────

app.get('/api/admin/tags', requireAuth, async (req, res) => {
  const db = await getDb();
  res.json(query(db, `
    SELECT tags.id, tags.tid, tags.numberid, numbers.number, races.name AS racename
    FROM tags
    JOIN numbers ON numbers.id = tags.numberid
    JOIN races   ON races.id   = numbers.raceid
    ORDER BY races.name, numbers.number
  `));
});

app.post('/api/admin/tags', requireAuth, async (req, res) => {
  const { numberid, tid } = req.body;
  const db = await getDb();
  try {
    const id = run(db, 'INSERT INTO tags (numberid, tid) VALUES (?,?)', [numberid, tid]);
    res.json({ id });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.delete('/api/admin/tags/:id', requireAuth, async (req, res) => {
  const db = await getDb();
  try {
    run(db, 'DELETE FROM tags WHERE id = ?', [req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

// ── Admin: numbers ────────────────────────────────────────────────────────────

app.get('/api/admin/numbers', requireAuth, async (req, res) => {
  const db = await getDb();
  res.json(query(db, `
    SELECT numbers.id, numbers.number, numbers.raceid, numbers.runnerid,
           numbers.expected_laps, numbers.expected_time, numbers.teamid,
           (runners.name || ' ' || runners.surname) AS runnername,
           races.name AS racename
    FROM numbers
    JOIN runners ON runners.id = numbers.runnerid
    JOIN races   ON races.id   = numbers.raceid
    ORDER BY races.name, numbers.number
  `));
});

app.post('/api/admin/numbers', requireAuth, async (req, res) => {
  const { raceid, runnerid, number, expected_laps, expected_time, teamid } = req.body;
  const db = await getDb();
  try {
    const id = run(db, 'INSERT INTO numbers (raceid, runnerid, number, expected_laps, expected_time, teamid) VALUES (?,?,?,?,?,?)',
      [raceid, runnerid, number, expected_laps != null ? expected_laps : 1, expected_time || null, teamid || null]);
    res.json({ id });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.put('/api/admin/numbers/:id', requireAuth, async (req, res) => {
  const { raceid, runnerid, number, expected_laps, expected_time, teamid } = req.body;
  const db = await getDb();
  try {
    run(db, 'UPDATE numbers SET raceid=?, runnerid=?, number=?, expected_laps=?, expected_time=?, teamid=? WHERE id=?',
      [raceid, runnerid, number, expected_laps != null ? expected_laps : 1, expected_time || null, teamid || null, req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.delete('/api/admin/numbers/:id', requireAuth, async (req, res) => {
  const db = await getDb();
  try {
    run(db, 'DELETE FROM numbers WHERE id = ?', [req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

// ── Admin: events ─────────────────────────────────────────────────────────────

app.get('/api/admin/events', requireAuth, async (req, res) => {
  const db = await getDb();
  const { raceid } = req.query;
  if (raceid) {
    res.json(query(db, `
      SELECT events.id, events.timestamp, events.msecs, events.event, events.numberid,
             numbers.number, (runners.name || ' ' || runners.surname) AS runnername
      FROM events
      JOIN numbers ON numbers.id = events.numberid
      JOIN runners ON runners.id = numbers.runnerid
      WHERE numbers.raceid = ?
      ORDER BY events.timestamp ASC
    `, [raceid]));
  } else {
    res.json(query(db, `
      SELECT events.id, events.timestamp, events.msecs, events.event, events.numberid,
             numbers.number, (runners.name || ' ' || runners.surname) AS runnername,
             races.name AS racename
      FROM events
      JOIN numbers ON numbers.id = events.numberid
      JOIN runners ON runners.id = numbers.runnerid
      JOIN races   ON races.id   = numbers.raceid
      ORDER BY events.timestamp DESC
      LIMIT 200
    `));
  }
});

app.post('/api/admin/events', requireAuth, async (req, res) => {
  const { numberid, timestamp, msecs, event } = req.body;
  const db = await getDb();
  try {
    const id = run(db, 'INSERT INTO events (numberid, timestamp, msecs, event) VALUES (?,?,?,?)',
      [numberid, timestamp, msecs || 0, event]);
    const num = get(db, 'SELECT raceid FROM numbers WHERE id = ?', [numberid]);
    if (num) broadcastRaceUpdate(num.raceid);
    res.json({ id });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.delete('/api/admin/events/:id', requireAuth, async (req, res) => {
  const db = await getDb();
  try {
    const ev = get(db, `
      SELECT numbers.raceid FROM events
      JOIN numbers ON numbers.id = events.numberid
      WHERE events.id = ?
    `, [req.params.id]);
    run(db, 'DELETE FROM events WHERE id = ?', [req.params.id]);
    if (ev) broadcastRaceUpdate(ev.raceid);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

// ── Admin: permissions ────────────────────────────────────────────────────────

app.get('/api/admin/permissions', requireAuth, async (req, res) => {
  const db = await getDb();
  res.json(query(db, `
    SELECT permissions.id, permissions.adminid, permissions.raceid,
           admins.name AS adminname, races.name AS racename
    FROM permissions
    JOIN admins ON admins.id = permissions.adminid
    JOIN races  ON races.id  = permissions.raceid
  `));
});

app.post('/api/admin/permissions', requireAuth, async (req, res) => {
  const { adminid, raceid } = req.body;
  const db = await getDb();
  try {
    const id = run(db, 'INSERT INTO permissions (adminid, raceid) VALUES (?,?)', [adminid, raceid]);
    res.json({ id });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.delete('/api/admin/permissions/:id', requireAuth, async (req, res) => {
  const db = await getDb();
  try {
    run(db, 'DELETE FROM permissions WHERE id = ?', [req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

// ── Admin: teams ──────────────────────────────────────────────────────────────

app.get('/api/admin/teams', requireAuth, async (req, res) => {
  const db = await getDb();
  res.json(query(db, `
    SELECT teams.id, teams.name, teams.raceid, races.name AS racename
    FROM teams JOIN races ON races.id = teams.raceid
    ORDER BY races.name, teams.name
  `));
});

app.post('/api/admin/teams', requireAuth, async (req, res) => {
  const { name, raceid } = req.body;
  const db = await getDb();
  try {
    // teams has no AUTOINCREMENT — derive next id manually
    const maxRow = get(db, 'SELECT COALESCE(MAX(id), 0) AS maxid FROM teams');
    const newId = (maxRow?.maxid ?? 0) + 1;
    run(db, 'INSERT INTO teams (id, name, raceid) VALUES (?,?,?)', [newId, name, raceid]);
    res.json({ id: newId });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.put('/api/admin/teams/:id', requireAuth, async (req, res) => {
  const { name, raceid } = req.body;
  const db = await getDb();
  try {
    run(db, 'UPDATE teams SET name=?, raceid=? WHERE id=?', [name, raceid, req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

app.delete('/api/admin/teams/:id', requireAuth, async (req, res) => {
  const db = await getDb();
  try {
    // Unassign numbers that reference this team before deleting
    run(db, 'UPDATE numbers SET teamid=NULL WHERE teamid=?', [req.params.id]);
    run(db, 'DELETE FROM teams WHERE id=?', [req.params.id]);
    res.json({ success: true });
  } catch (e) { res.status(400).json({ error: e.message }); }
});

// ── Admin: admins list ────────────────────────────────────────────────────────

app.get('/api/admin/admins', requireAuth, async (req, res) => {
  const db = await getDb();
  res.json(query(db, 'SELECT id, name, created_at FROM admins ORDER BY name'));
});

// ── REST API (external timing device) ────────────────────────────────────────

app.get('/api/rest/races', requireApiKey, async (req, res) => {
  const db = await getDb();
  res.json({ races: query(db, `
    SELECT races.name, races.id
    FROM races
    JOIN permissions   ON permissions.raceid    = races.id
    JOIN rest_api_keys ON rest_api_keys.adminid = permissions.adminid
    WHERE rest_api_keys.api_key = ?
  `, [req.apikey]) });
});

app.get('/api/rest/runners', requireApiKey, async (req, res) => {
  const { raceid } = req.query;
  if (!raceid) return res.status(400).json({ error: 'Missing raceid' });
  const db = await getDb();
  const perm = get(db, `
    SELECT permissions.raceid FROM permissions
    JOIN rest_api_keys ON rest_api_keys.adminid = permissions.adminid
    WHERE rest_api_keys.api_key = ? AND raceid = ?
  `, [req.apikey, raceid]);
  if (!perm) return res.status(403).json({ error: 'Permission denied' });
  const rows = query(db, `
    SELECT numbers.id AS numberid, numbers.number,
           runners.name, runners.surname, runners.id AS runnerid,
           GROUP_CONCAT(tags.tid) AS tids
    FROM numbers
    JOIN races   ON races.id   = numbers.raceid
    JOIN runners ON runners.id = numbers.runnerid
    LEFT JOIN tags ON tags.numberid = numbers.id
    WHERE races.id = ?
    GROUP BY numbers.id
  `, [raceid]);
  res.json({ runners: rows.map(r => ({ ...r, tids: r.tids ? r.tids.split(',') : [] })) });
});

app.post('/api/rest/event', requireApiKey, async (req, res) => {
  const { numberid, timestamp, msecs, event } = req.body;
  if (!numberid || !timestamp || msecs === undefined || !event) {
    return res.status(400).json({ addevent: 'error: missing parameters' });
  }
  const db = await getDb();
  const perm = get(db, `
    SELECT numbers.id, numbers.raceid FROM numbers
    JOIN permissions   ON numbers.raceid         = permissions.raceid
    JOIN rest_api_keys ON rest_api_keys.adminid  = permissions.adminid
    WHERE rest_api_keys.api_key = ? AND numbers.id = ?
  `, [req.apikey, numberid]);
  if (!perm) return res.status(403).json({ addevent: 'error: permission denied' });
  run(db, 'INSERT INTO events (numberid, timestamp, msecs, event) VALUES (?,?,?,?)',
    [numberid, timestamp, msecs, event]);
  broadcastRaceUpdate(perm.raceid);
  res.json({ addevent: 'success' });
});

app.post('/api/rest/tag', requireApiKey, async (req, res) => {
  const { numberid, tid } = req.body;
  if (!numberid || !tid) return res.status(400).json({ addtag: 'error: missing parameters' });
  const db = await getDb();
  const perm = get(db, `
    SELECT numbers.id FROM numbers
    JOIN permissions   ON numbers.raceid         = permissions.raceid
    JOIN rest_api_keys ON rest_api_keys.adminid  = permissions.adminid
    WHERE rest_api_keys.api_key = ? AND numbers.id = ?
  `, [req.apikey, numberid]);
  if (!perm) return res.status(403).json({ addtag: 'error: permission denied' });
  run(db, 'INSERT INTO tags (numberid, tid) VALUES (?,?)', [numberid, tid]);
  res.json({ addtag: 'success' });
});

// ── Serve Vue frontend (production build) ─────────────────────────────────────

const DIST = path.resolve(__dirname, '../frontend/dist');
if (fs.existsSync(DIST)) {
  app.use(express.static(DIST));
  app.get('*path', (_req, res) => res.sendFile(path.join(DIST, 'index.html')));
}

app.listen(PORT, () => {
  console.log('Race timing server on http://localhost:' + PORT);
});
