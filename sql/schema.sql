-- Conference website: database schema
-- Import with: mysql -u root -p < sql/schema.sql   (or via phpMyAdmin "Import")

CREATE DATABASE IF NOT EXISTS conference_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE conference_db;

DROP TABLE IF EXISTS inscription_sessions;
DROP TABLE IF EXISTS inscriptions;
DROP TABLE IF EXISTS programme;
DROP TABLE IF EXISTS intervenants;
DROP TABLE IF EXISTS organisateurs;
DROP TABLE IF EXISTS messages_contact;
DROP TABLE IF EXISTS conference_info;

CREATE TABLE conference_info (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title           VARCHAR(255) NOT NULL,
  theme           VARCHAR(255) NOT NULL,
  description     TEXT,
  objectives      TEXT,
  target_audience TEXT,
  topics          TEXT,
  start_date      DATETIME NOT NULL,
  end_date        DATETIME NOT NULL,
  venue_name      VARCHAR(255),
  address         VARCHAR(255),
  latitude        DECIMAL(9,6),
  longitude       DECIMAL(9,6),
  capacity        INT UNSIGNED NOT NULL DEFAULT 300,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE organisateurs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(150) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          VARCHAR(100),
  institution   VARCHAR(150),
  photo         VARCHAR(255),
  PRIMARY KEY (id),
  UNIQUE KEY uq_organisateurs_email (email)
) ENGINE=InnoDB;

CREATE TABLE intervenants (
  id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name  VARCHAR(150) NOT NULL,
  photo VARCHAR(255),
  bio   TEXT,
  topic VARCHAR(255),
  PRIMARY KEY (id)
) ENGINE=InnoDB;

CREATE TABLE programme (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  day           DATE NOT NULL,
  start_time    TIME NOT NULL,
  end_time      TIME NOT NULL,
  title         VARCHAR(255) NOT NULL,
  intervenant_id INT UNSIGNED NULL,
  room          VARCHAR(100),
  PRIMARY KEY (id),
  KEY idx_programme_day (day, start_time),
  CONSTRAINT fk_programme_intervenant
    FOREIGN KEY (intervenant_id) REFERENCES intervenants (id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE inscriptions (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom            VARCHAR(100) NOT NULL,
  prenom         VARCHAR(100) NOT NULL,
  email          VARCHAR(190) NOT NULL,
  phone          VARCHAR(30),
  organisation   VARCHAR(150),
  categorie      ENUM('Student','Professional','Academic') NOT NULL,
  certificat_path VARCHAR(255) NULL,
  terms_accepted TINYINT(1) NOT NULL DEFAULT 0,
  statut         ENUM('pending','confirmed','rejected','waiting') NOT NULL DEFAULT 'pending',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inscriptions_email (email),
  KEY idx_inscriptions_statut (statut, created_at)
) ENGINE=InnoDB;

CREATE TABLE inscription_sessions (
  inscription_id INT UNSIGNED NOT NULL,
  programme_id   INT UNSIGNED NOT NULL,
  PRIMARY KEY (inscription_id, programme_id),
  CONSTRAINT fk_is_inscription
    FOREIGN KEY (inscription_id) REFERENCES inscriptions (id) ON DELETE CASCADE,
  CONSTRAINT fk_is_programme
    FOREIGN KEY (programme_id) REFERENCES programme (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages_contact (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(150) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  subject    VARCHAR(255) NOT NULL,
  message    TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  is_read    TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_messages_read (is_read, created_at)
) ENGINE=InnoDB;
