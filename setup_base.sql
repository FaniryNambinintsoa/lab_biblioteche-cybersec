-- ============================================================
--  FICHIER : setup_base.sql
--  LAB BTS SIO SLAM - Cybersécurité - Chapitre I
--  Exécuter ce fichier UNE SEULE FOIS pour préparer la base
-- ============================================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS bibliodb CHARACTER SET utf8 COLLATE utf8_general_ci;
USE bibliodb;

-- ============================================================
-- TABLE : utilisateurs
-- ============================================================
DROP TABLE IF EXISTS utilisateurs;
CREATE TABLE utilisateurs (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    login    VARCHAR(50)  NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role     VARCHAR(20)  NOT NULL DEFAULT 'lecteur',
    email    VARCHAR(100)
);

-- ⚠️  PARTIE VULNÉRABLE : mots de passe en CLAIR (mauvaise pratique)
-- Ces comptes sont utilisés par login_vulnerable.php
INSERT INTO utilisateurs (login, password, role, email) VALUES
('alice',  'Biblio2024!',  'lecteur',        'alice@bibliotech.fr'),
('bob',    'pass123',      'lecteur',        'bob@bibliotech.fr'),
('admin',  'admin',        'administrateur', 'admin@bibliotech.fr');

-- ✅  PARTIE SÉCURISÉE : mots de passe HACHÉS avec bcrypt
-- Ces hashes correspondent aux mots de passe ci-dessus
-- Généré avec PHP : password_hash("Biblio2024!", PASSWORD_BCRYPT)
-- Pour le lab, on utilise les mêmes comptes mais avec hash
-- (login_securise.php utilise password_verify)
--
-- Note : si vous voulez régénérer les hash, utilisez ce script PHP :
--   echo password_hash("Biblio2024!", PASSWORD_BCRYPT);

-- ============================================================
-- TABLE : livres
-- ============================================================
DROP TABLE IF EXISTS livres;
CREATE TABLE livres (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    titre     VARCHAR(200) NOT NULL,
    auteur    VARCHAR(100) NOT NULL,
    annee     INT,
    dispo     TINYINT(1) DEFAULT 1
);

INSERT INTO livres (titre, auteur, annee, dispo) VALUES
('Clean Code',              'Robert C. Martin', 2008, 1),
('The Pragmatic Programmer','David Thomas',     1999, 0),
('Introduction aux réseaux','Claude Tadonki',   2020, 1),
('Cybersécurité pour tous', 'Jean Dupont',      2022, 1);

-- ============================================================
-- TABLE : logs_connexion (pour illustrer la Traçabilité - DICT T)
-- ============================================================
DROP TABLE IF EXISTS logs_connexion;
CREATE TABLE logs_connexion (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    login      VARCHAR(50),
    ip         VARCHAR(45),
    date_heure DATETIME DEFAULT CURRENT_TIMESTAMP,
    succes     TINYINT(1)
);

-- ============================================================
-- COMPTE APPLICATIF - Principe du moindre privilège
-- ============================================================
-- ✅ Créer un compte avec droits limités (à exécuter si vous êtes root)
-- CREATE USER 'app_biblio'@'localhost' IDENTIFIED BY 'AppBiblio2024!';
-- GRANT SELECT, INSERT, UPDATE ON bibliodb.* TO 'app_biblio'@'localhost';
-- FLUSH PRIVILEGES;
-- 
-- ⚠️  NE JAMAIS faire : GRANT ALL PRIVILEGES ON *.* TO 'app_biblio'@'localhost';

SELECT 'Base bibliodb créée avec succès !' AS statut;
SELECT COUNT(*) AS nb_utilisateurs FROM utilisateurs;
SELECT COUNT(*) AS nb_livres FROM livres;
