# Race Timing — www-new

Modern rewrite of the race timing web application using Vue 3 + Vite (frontend) and Express + SQLite (backend).

## Structure

```
www-new/
  backend/    Express API server (Node.js)
  frontend/   Vue 3 + Vite SPA
```

Both share the same SQLite database at `db/database.db`.

## Development

Start the backend (port 3000):
```sh
cd backend && node server.js
```

Start the Vite dev server (port 5173, proxies `/api` to backend):
```sh
cd frontend && npm run dev
```

## Production

Build the frontend, then serve everything from the backend:
```sh
cd frontend && npm run build
cd ../backend && node server.js   # serves dist/ + API on port 3000
```

## REST API (external timing device)

Compatible with the original PHP REST endpoints. All routes are under `/api/rest/`.

| Method | Path | Auth | Purpose |
|--------|------|------|---------|
| GET | `/api/rest/races?apikey=` | API key | List races accessible to key |
| GET | `/api/rest/runners?apikey=&raceid=` | API key | Runners + RFID TIDs for a race |
| POST | `/api/rest/event` | API key (body) | Submit a timing event |
| POST | `/api/rest/tag` | API key (body) | Attach RFID tag to a bib number |

Event types: `1` = Lap/Start, `2` = Finish.

## Live updates

The race results page connects to `/api/races/:id/stream` (Server-Sent Events). When a new event is posted via the REST API or added in the admin panel, all connected browsers receive an `update` message and re-fetch results immediately. Falls back to 10-second polling if SSE is unavailable.

## Authentication

Admin session login at `/login`. The config-file superadmin (`www/config/config.ini` `[admin]` section) and database admins are both supported.
