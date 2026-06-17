# Alumni App - Εργασία 2 | Task Tracker

## Checklist Εργασίας (ακολουθεί την εκφώνηση)

### Φάση 1 - Database
- [ ] schema.sql — CREATE TABLE alumni, jobs
- [ ] seed.sql — 14+ αποφόιτοι με ρεαλιστικά στοιχεία

### Φάση 2 - REST API (PHP)
- [ ] docker-compose.yml (PHP-Apache + MySQL)
- [ ] .htaccess — URL rewriting → api/v1/index.php
- [ ] config/db.php — PDO σύνδεση
- [ ] middleware/jwt.php — encode / decode / verify (χειροκίνητο HMAC-SHA256)
- [ ] middleware/auth.php — έλεγχος JWT από Authorization header
- [ ] api/v1/index.php — router (method + path → handler)

#### Endpoints
- [ ] #1 POST   /api/v1/alumni/              — εγγραφή αποφοίτου
- [ ] #2 POST   /api/v1/auth/login           — login → JWT
- [ ] #3 GET    /api/v1/alumni/count         — πλήθος αποφοίτων
- [ ] #4 GET    /api/v1/alumni/{id}/jobs/    — jobs ενός αποφοίτου
- [ ] #5 GET    /api/v1/alumni/              — όλοι οι αποφόιτοι
- [ ] #6 DELETE /api/v1/jobs/{id}            — διαγραφή job (auth)
- [ ] #7 PUT    /api/v1/jobs/{id}            — τροποποίηση job (auth)
- [ ] #8 GET    /api/v1/alumni/search        — αναζήτηση + pagination ανά 4
  - [ ] format=json
  - [ ] format=xml

### Φάση 3 - Frontend (SPA)
- [ ] public/index.html — skeleton Bootstrap 5
- [ ] Leaflet χάρτης — markers για κάθε αποφόιτο (τρέχουσα εργασία)
- [ ] Modal: Εγγραφή (POST #1)
- [ ] Modal: Login (POST #2) → αποθήκευση JWT σε localStorage
- [ ] Modal: Προσθήκη job
- [ ] Modal: Επεξεργασία job (PUT #7)
- [ ] Google Charts — bar chart κατανομής ανά χώρα
- [ ] Αναζήτηση με φόρμα + pagination (GET #8)
- [ ] Responsive layout

### Φάση 4 - Setup & Deployment
- [ ] docker-compose.yml
- [ ] Virtual host: alumni.ds.uth.gr → /etc/hosts
- [ ] HTTPS (self-signed cert για localhost)

### Report (Word)
- [ ] Screenshots όλων των λειτουργιών
- [ ] Πίνακας: 1ο 2ο 3ο 4ο 5ο 6ο 7ο 8ο XML 8ο JSON virtual host

---

## Τεχνολογίες
- Backend: PHP 8.x, MySQL 8.x
- Frontend: HTML5, Bootstrap 5, Vanilla JS (AJAX/fetch)
- Χάρτης: Leaflet.js + OpenStreetMap
- Charts: Google Charts
- Auth: JWT χειροκίνητο (HMAC-SHA256, χωρίς library)
- Container: Docker + docker-compose
- Domain: alumni.ds.uth.gr (localhost)
