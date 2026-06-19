# Alumni DS · UTH — REST API & Web Application

A full-stack web application for tracking alumni employment across the globe, built as part of the **Advanced Web Applications** course at the University of Thessaly (MSc Software Engineering).

![Main Map View](https://raw.githubusercontent.com/LoukasAvgerinos/api_webapp/main/docs/preview.png)

---

## Overview

The application allows alumni of the Department of Digital Systems to register, log in, and manage their employment history. A live interactive map displays where every alumnus currently works, with charts summarising the geographic distribution.

---

## Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.2, Apache 2.4 |
| **Database** | MySQL 8.0 |
| **Authentication** | JWT (hand-rolled HMAC-SHA256, no library) |
| **Frontend** | HTML5, Bootstrap 5, Vanilla JS (Fetch API) |
| **Map** | Leaflet.js + OpenStreetMap |
| **Charts** | Google Charts |
| **Infrastructure** | Docker, Docker Compose |
| **Security** | HTTPS (self-signed cert), prepared statements, bcrypt passwords |

---

## Features

- **Interactive map** — Leaflet markers for every alumnus, showing current employer and location
- **JWT Authentication** — stateless auth; token stored in `localStorage`, sent as `Authorization: Bearer`
- **CRUD for jobs** — authenticated users can add, edit, and delete their own employment records
- **Advanced search** — filter by surname, entry year, graduation year, and country; paginated results (4 per page)
- **Dual format API** — search endpoint supports both `JSON` and `XML` responses
- **Google Charts** — bar chart showing alumni distribution by country
- **Responsive UI** — Bootstrap 5 layout, all forms in modal windows (single-page app)
- **HTTP → HTTPS redirect** — Apache 301 redirect from port 80 to 443

---

## Architecture

```
Browser
  │
  ▼
Apache (mod_rewrite + mod_ssl)
  │
  ├── /          → public/index.html      (SPA frontend)
  │
  └── /api/v1/*  → api/v1/index.php       (REST router)
                        │
                        ├── middleware/jwt.php       (token encode/decode)
                        ├── middleware/auth.php      (guard — 401 if invalid)
                        ├── config/db.php            (PDO singleton)
                        └── handlers/
                              ├── alumni.php         (register, count, list, search)
                              ├── jobs.php           (CRUD for jobs)
                              └── auth_handler.php   (login)
```

---

## REST API

Base URL: `https://alumni.ds.uth.gr/api/v1`

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| `POST` | `/alumni` | — | Register a new alumnus |
| `POST` | `/auth/login` | — | Login → returns JWT |
| `GET` | `/alumni` | — | List all alumni with current job |
| `GET` | `/alumni/count` | — | Total alumni count |
| `GET` | `/alumni/{id}/jobs` | — | All jobs for an alumnus |
| `POST` | `/alumni/{id}/jobs` | ✅ | Add a job (own account only) |
| `PUT` | `/jobs/{id}` | ✅ | Update a job |
| `DELETE` | `/jobs/{id}` | ✅ | Delete a job |
| `GET` | `/alumni/search` | — | Search + paginate (JSON or XML) |

### Search parameters

```
GET /api/v1/alumni/search?last_name=...&entry_year=...&graduation_year=...&country=...&page=1&format=json|xml
```

### Example responses

```bash
# Count
GET /api/v1/alumni/count
→ {"count": 14}

# Login
POST /api/v1/auth/login
Body: {"email": "n.papadopoulos@email.com", "password": "Alumni2024!"}
→ {"token": "eyJhbGci..."}

# Search (JSON)
GET /api/v1/alumni/search?country=Greece&format=json&page=1
→ {"meta": {"total": 5, "page": 1, "per_page": 4, "pages": 2}, "data": [...]}
```

---

## Running Locally

**Requirements:** Docker + Docker Compose

```bash
git clone https://github.com/LoukasAvgerinos/api_webapp.git
cd api_webapp

docker compose up -d
```

Wait ~15 seconds for MySQL to initialise, then open:

**→ https://localhost:8443**

> The browser will show a self-signed certificate warning — click **Advanced → Proceed**.

HTTP on port 8090 redirects automatically to HTTPS.

### Demo credentials

All 14 seeded alumni share the same password:

| Email | Password |
|---|---|
| `n.papadopoulos@email.com` | `Alumni2024!` |
| `m.konstantinou@email.com` | `Alumni2024!` |
| *(any seeded email)* | `Alumni2024!` |

### Stop

```bash
docker compose down
```

---

## Project Structure

```
api_webapp/
├── public/
│   └── index.html              # Single-page frontend
├── api/
│   └── v1/
│       ├── index.php           # Router
│       ├── .htaccess           # mod_rewrite + Authorization header passthrough
│       ├── config/db.php       # PDO singleton
│       ├── middleware/
│       │   ├── jwt.php         # HMAC-SHA256 JWT (no external library)
│       │   └── auth.php        # Bearer token guard
│       └── handlers/
│           ├── alumni.php      # Endpoints: register, count, list, search
│           ├── jobs.php        # Endpoints: get, add, update, delete job
│           └── auth_handler.php
├── schema.sql                  # DDL + seed data (14 alumni, 14 jobs)
├── certs/                      # Self-signed SSL certificate
├── docker/
│   └── apache.conf             # Virtual host: alumni.ds.uth.gr
└── docker-compose.yml
```

---

## Security Highlights

- **Passwords** hashed with `bcrypt` (`password_hash` / `password_verify`)
- **JWT** signed with HMAC-SHA256; verified with `hash_equals` to prevent timing attacks
- **SQL injection** prevented via PDO prepared statements throughout
- **Authorisation** enforced server-side — users can only modify their own jobs
- **HTTPS** with self-signed certificate; HTTP redirects to HTTPS (301)

---

## Database Schema

```sql
alumni (id, first_name, last_name, email, password_hash, entry_year, graduation_year)
jobs   (id, alumni_id→alumni, company, position, country, city, latitude, longitude,
        start_date, end_date, is_current)
```

14 alumni pre-seeded with realistic Greek names and jobs across Europe (ASML, DeepMind, Spotify, Goldman Sachs, BMW Group, etc.).

---

## Course Context

- **University:** University of Thessaly
- **Programme:** MSc Software Engineering for Web & Mobile Applications
- **Course:** Advanced Web Applications
- **Assignment:** Individual — REST API + SPA with AJAX, JWT, Maps, Charts
