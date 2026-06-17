-- ============================================================
-- Alumni App — Database Schema + Seed Data
-- ============================================================

SET NAMES utf8mb4;
SET character_set_client = utf8mb4;

CREATE DATABASE IF NOT EXISTS alumni_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE alumni_db;

CREATE TABLE IF NOT EXISTS alumni (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    first_name      VARCHAR(50)  NOT NULL,
    last_name       VARCHAR(50)  NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    entry_year      YEAR         NOT NULL,
    graduation_year YEAR         NOT NULL,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS jobs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    alumni_id   INT          NOT NULL,
    company     VARCHAR(100) NOT NULL,
    position    VARCHAR(100) NOT NULL,
    country     VARCHAR(60)  NOT NULL,
    city        VARCHAR(60)  NOT NULL,
    latitude    DECIMAL(9,6) NOT NULL,
    longitude   DECIMAL(9,6) NOT NULL,
    start_date  DATE         NOT NULL,
    end_date    DATE         DEFAULT NULL,
    is_current  TINYINT(1)   DEFAULT 0,
    FOREIGN KEY (alumni_id) REFERENCES alumni(id) ON DELETE CASCADE
);

-- ============================================================
-- SEED DATA — 14 αποφόιτοι Τμήματος Ψηφιακών Συστημάτων UTH
-- Password για όλους: Alumni2024!
-- ============================================================

INSERT INTO alumni (first_name, last_name, email, password_hash, entry_year, graduation_year) VALUES
('Νίκος',      'Παπαδόπουλος', 'n.papadopoulos@email.com', '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2016, 2020),
('Μαρία',      'Κωνσταντίνου', 'm.konstantinou@email.com', '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2015, 2019),
('Γιώργος',    'Αλεξίου',      'g.alexiou@email.com',      '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2017, 2021),
('Ελένη',      'Δημητρίου',    'e.dimitriou@email.com',    '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2016, 2020),
('Χρήστος',    'Νικολάου',     'ch.nikolaou@email.com',    '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2014, 2018),
('Σοφία',      'Αντωνίου',     's.antoniou@email.com',     '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2018, 2022),
('Δημήτρης',   'Γεωργίου',     'd.georgiou@email.com',     '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2015, 2019),
('Αναστασία',  'Παπανικολάου', 'a.papanikolaou@email.com', '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2017, 2021),
('Κώστας',     'Λουκάς',       'k.loukas@email.com',       '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2016, 2020),
('Ιωάννα',     'Σταματίου',    'i.stamatiou@email.com',    '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2013, 2017),
('Παναγιώτης', 'Κατσαρός',     'p.katsaros@email.com',     '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2019, 2023),
('Κατερίνα',   'Μαυρίδου',     'k.mavridou@email.com',     '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2018, 2022),
('Αλέξανδρος', 'Τσακίρης',     'a.tsakiris@email.com',     '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2014, 2018),
('Θεοδώρα',    'Βασιλείου',    'th.vassiliou@email.com',   '$2y$10$4rTVbtmOLHJS1kqJkRi9XO2Jh24VYtSeRjTLeKvlGrUCXrVJ3fRyG', 2020, 2024);

-- ============================================================
-- SEED DATA — Τρέχουσες εργασίες (is_current = 1)
-- ============================================================

INSERT INTO jobs (alumni_id, company, position, country, city, latitude, longitude, start_date, end_date, is_current) VALUES
(1,  'ASML',                   'Software Engineer',       'Netherlands', 'Amsterdam',    52.370216,   4.895168,  '2021-03-01', NULL, 1),
(2,  'Intrasoft',               'Backend Developer',        'Greece',      'Athens',       37.983810,  23.727539,  '2020-06-01', NULL, 1),
(3,  'DeepMind',                'ML Engineer',              'UK',          'London',       51.509865,  -0.118092,  '2022-09-01', NULL, 1),
(4,  'SAP',                     'Systems Analyst',          'Germany',     'Berlin',       52.520008,  13.404954,  '2021-01-15', NULL, 1),
(5,  'Vodafone Greece',         'Network Engineer',         'Greece',      'Athens',       37.983810,  23.727539,  '2019-04-01', NULL, 1),
(6,  'Spotify',                 'Data Engineer',            'Sweden',      'Stockholm',    59.332438,  18.064491,  '2023-02-01', NULL, 1),
(7,  'Cyta Hellas',             'IT Consultant',            'Greece',      'Thessaloniki', 40.640063,  22.944419,  '2020-10-01', NULL, 1),
(8,  'Capgemini',               'Full Stack Developer',     'France',      'Paris',        48.864716,   2.349014,  '2022-03-01', NULL, 1),
(9,  'Accenture',               'Cloud Architect',          'Ireland',     'Dublin',       53.350140,  -6.266155,  '2021-07-01', NULL, 1),
(10, 'Goldman Sachs',           'Software Developer',       'USA',         'New York',     40.712776, -74.005974,  '2018-09-01', NULL, 1),
(11, 'University of Thessaly',  'Research Associate',       'Greece',      'Volos',        39.366589,  22.951153,  '2023-10-01', NULL, 1),
(12, 'BMW Group',               'Embedded Systems Eng.',   'Germany',     'Munich',       48.135124,  11.581981,  '2022-11-01', NULL, 1),
(13, 'Bank of Cyprus',          'IT Security Analyst',      'Cyprus',      'Nicosia',      35.185566,  33.382276,  '2019-01-01', NULL, 1),
(14, 'Deloitte Greece',         'Junior Developer',         'Greece',      'Athens',       37.983810,  23.727539,  '2024-10-01', NULL, 1);
