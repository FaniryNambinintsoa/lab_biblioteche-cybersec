-- ============================================================
--  FICHIER : migration_chap2.sql
--  LAB BTS SIO SLAM - Cybersécurité - Chapitre II
--  À exécuter UNE SEULE FOIS après setup_base.sql du Chapitre I
--  Ajoute les colonnes nécessaires pour le Chapitre II
-- ============================================================

USE bibliodb;

-- Ajout de la colonne email si elle n'existe pas déjà
ALTER TABLE utilisateurs
    ADD COLUMN IF NOT EXISTS email VARCHAR(100) AFTER login;

-- Ajout de la colonne otp_secret pour la démo 2FA
ALTER TABLE utilisateurs
    ADD COLUMN IF NOT EXISTS otp_secret VARCHAR(100) DEFAULT NULL;

-- Ajout de la colonne tentatives pour le verrouillage de compte
ALTER TABLE utilisateurs
    ADD COLUMN IF NOT EXISTS tentatives_connexion INT DEFAULT 0;

ALTER TABLE utilisateurs
    ADD COLUMN IF NOT EXISTS compte_verrouille TINYINT(1) DEFAULT 0;

-- Mise à jour des mots de passe en bcrypt (hash de "Biblio2024!")
-- Généré avec password_hash("Biblio2024!", PASSWORD_BCRYPT, ['cost'=>12])
UPDATE utilisateurs SET email = 'alice@bibliotech.fr'  WHERE login = 'alice';
UPDATE utilisateurs SET email = 'bob@bibliotech.fr'    WHERE login = 'bob';
UPDATE utilisateurs SET email = 'admin@bibliotech.fr'  WHERE login = 'admin';

-- ============================================================
-- TABLE : tokens_session (démo JWT/SSO)
-- ============================================================
DROP TABLE IF EXISTS tokens_session;
CREATE TABLE tokens_session (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    user_id            INT NOT NULL,
    access_token_hash  VARCHAR(64),   -- on stocke un hash du token, jamais le token brut
    refresh_token_hash VARCHAR(64),
    expires_at         DATETIME,
    refresh_expires_at DATETIME,
    cree_le            DATETIME DEFAULT CURRENT_TIMESTAMP,
    revoque            TINYINT(1) DEFAULT 0
);

-- ============================================================
-- TABLE : tentatives_otp (traçabilité des codes OTP)
-- ============================================================
DROP TABLE IF EXISTS tentatives_otp;
CREATE TABLE tentatives_otp (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    code_saisi VARCHAR(6),
    succes     TINYINT(1),
    ip         VARCHAR(45),
    date_heure DATETIME DEFAULT CURRENT_TIMESTAMP
);

SELECT 'Migration Chapitre II appliquée avec succès !' AS statut;
SELECT column_name, column_type FROM information_schema.columns
WHERE table_schema = 'bibliodb' AND table_name = 'utilisateurs'
ORDER BY ordinal_position;
