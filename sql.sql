DROP DATABASE IF EXISTS feedback;

CREATE DATABASE feedback CHARACTER
SET
  utf8mb4 COLLATE utf8mb4_unicode_ci;

USE feedback;

----------------------------------------------------
-- 1. CLASSES
----------------------------------------------------
CREATE TABLE
  classe (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_classe TEXT NOT NULL,
    annee YEAR NULL,
    PRIMARY KEY (id)
  ) ENGINE = InnoDB;

----------------------------------------------------
-- 2. FORMATEURS (nouveau)
----------------------------------------------------
CREATE TABLE
  formateur (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_complet TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    mot_de_passe TEXT NOT NULL, -- hashé avec password_hash()
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
  ) ENGINE = InnoDB;

----------------------------------------------------
-- 3. MODULES (lié à une classe + un formateur)
----------------------------------------------------
CREATE TABLE
  modules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_module TEXT NOT NULL,
    date_debut DATETIME,
    id_classe INT UNSIGNED NOT NULL,
    id_formateur INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (id_classe) REFERENCES classe (id) ON DELETE CASCADE,
    FOREIGN KEY (id_formateur) REFERENCES formateur (id) ON DELETE RESTRICT
  ) ENGINE = InnoDB;

----------------------------------------------------
-- 4. ÉTUDIANTS
----------------------------------------------------
CREATE TABLE
  etudiants (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_complet TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    mot_de_passe TEXT NOT NULL, -- hashé avec password_hash()
    first_login BOOLEAN DEFAULT TRUE,
    id_classe INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    FOREIGN KEY (id_classe) REFERENCES classe (id) ON DELETE CASCADE
  ) ENGINE = InnoDB;

----------------------------------------------------
-- 5. FEEDBACK ÉTUDIANT → MODULE (évaluation du cours)
----------------------------------------------------
CREATE TABLE
  feedback (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etudiant_id INT UNSIGNED NOT NULL,
    module_id INT UNSIGNED NOT NULL,
    clarte TINYINT UNSIGNED NOT NULL CHECK (clarte BETWEEN 1 AND 5),
    rythme TINYINT UNSIGNED NOT NULL CHECK (rythme BETWEEN 1 AND 5),
    qualite TINYINT UNSIGNED NOT NULL CHECK (qualite BETWEEN 1 AND 5),
    support TINYINT UNSIGNED NOT NULL CHECK (support BETWEEN 1 AND 5),
    commentaires TEXT NULL,
    date_feedback DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_one_feedback_per_student_module (etudiant_id, module_id), -- un seul feedback par étudiant par module
    FOREIGN KEY (etudiant_id) REFERENCES etudiants (id) ON DELETE CASCADE,
    FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE
  ) ENGINE = InnoDB;

----------------------------------------------------
-- 6. FEEDBACK FORMATEUR (évaluation du formateur par les étudiants)
----------------------------------------------------
CREATE TABLE
  feedback_formateur (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    formateur_id INT UNSIGNED NOT NULL,
    module_id INT UNSIGNED NOT NULL,
    -- Critères d'évaluation de la classe par le formateur
    qualite_travail TINYINT UNSIGNED NOT NULL CHECK (qualite_travail BETWEEN 1 AND 5),
    participation TINYINT UNSIGNED NOT NULL CHECK (participation BETWEEN 1 AND 5),
    ponctualite TINYINT UNSIGNED NOT NULL CHECK (ponctualite BETWEEN 1 AND 5),
    engagement TINYINT UNSIGNED NOT NULL CHECK (engagement BETWEEN 1 AND 5),
    discipline TINYINT UNSIGNED NOT NULL CHECK (discipline BETWEEN 1 AND 5),
    commentaires TEXT NULL,
    date_feedback DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_one_feedback_per_formateur_module (formateur_id, module_id), -- un seul feedback par module
    FOREIGN KEY (formateur_id) REFERENCES formateur (id) ON DELETE CASCADE,
    FOREIGN KEY (module_id) REFERENCES modules (id) ON DELETE CASCADE
  ) ENGINE = InnoDB;

----------------------------------------------------
-- 7. ADMIN (conservée + améliorée)
----------------------------------------------------
CREATE TABLE
  admin (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom_utilisateur VARCHAR(50) UNIQUE NOT NULL,
    email TEXT UNIQUE NOT NULL,
    mot_de_passe TEXT NOT NULL, -- hashé
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
  ) ENGINE = InnoDB;

----------------------------------------------------
-- 6️⃣ INSERTION DES CLASSES (exemples)
----------------------------------------------------
INSERT INTO
  classe (nom_classe, annee)
VALUES
  ('BTS', 2023),
  ('Bachelor', 2024),
  ('Mastère 1', 2024),
  ('Mastère 2', 2025);

----------------------------------------------------
-- 7️⃣ INSERTION DES ETUDIANTS (assignés classe 2)
----------------------------------------------------
INSERT INTO
  etudiants (nom_complet, email, id_classe)
VALUES
  ('ABID Faycal', 'cel952498@gmail.com', 2),
  ('BAH Amadou Oury', '224wourybah@gmail.com', 2),
  ('Benhabboul Soufiane', 'soufiane0bn@gmail.com', 2),
  (
    'BIASSO SANGKONG Bryan',
    'biassobryan06@gmail.com',
    2
  ),
  (
    'BISSOKOT Joachim',
    'bissokot.joachim@gmail.com',
    2
  ),
  (
    'CHANG Jonathan',
    'jc.jonathan.chang94@gmail.com',
    2
  ),
  (
    'DA SILVA FERREIRA BATISTA William',
    'williambatista01072004@gmail.com',
    2
  ),
  ('Droual Clément', 'droucook@gmail.com', 2),
  (
    'EMANE MBA Aimé Césaire',
    'kimmichcesaire@gmail.com',
    2
  ),
  ('GUERIN Romain', 'romainguerin033@gmail.com', 2),
  (
    'KAMGAING DOMEGNE Patrick Jovani',
    'jovyberny@gmail.com',
    2
  ),
  ('MAALLEMI Massi', 'maallemimassi@gmail.com', 2),
  ('MEKCHICHE Aksel', 'aksel.mekchiche@gmail.com', 2),
  ('Moukam Kevin', 'kevinnkameni@gmail.com', 2),
  (
    'NAGOLOUM TALLA Daniel Parfait',
    'landhack049@gmail.com',
    2
  ),
  ('NAMORY Soumahoro', 'nnamorykanate5@gmail.com', 2),
  (
    'Nkot Daniel Xavier',
    'nkotdanielxavier4@gmail.com',
    2
  ),
  (
    'NYAMSI MENYIN VANELE BRICE',
    'bnyamsi10@gmail.com',
    2
  ),
  ('RAHMOUNI Salim', 'salim.rahmouni@outlook.com', 2),
  (
    'RAMANAMPAMONJY Riantsoa Lahatriniaina',
    'lahatrariantsoaa@gmail.com',
    2
  ),
  ('REBELO Téo', 'teo.rebelo05@gmail.com', 2),
  (
    'Stavrakakis Emmanouil',
    'manos.stavrakakis@hotmail.com',
    2
  ),
  ('TWIZEYIMANA Joseph', 'johnfres.45@gmail.com', 2);

----------------------------------------------------
-- 8️⃣ INSERTION DES MODULES (assignés classe 2)
----------------------------------------------------
INSERT INTO modules (nom_module, date_debut, id_classe, id_formateur)
VALUES
  ('MOBILE IOS',                          NOW(), 2, 1),
  ('MOBILE ANDROID',                      NOW(), 2, 1),
  ('JAVA',                                NOW(), 2, 1),
  ('Exploitation BDD',                    NOW(), 2, 1),
  ('Anglais',                             NOW(), 2, 1),
  ('Cadre légal',                         NOW(), 2, 1),
  ('HTML / CSS / JS',                     NOW(), 2, 1),
  ('Mise en situation DEV',               NOW(), 2, 1),
  ('BACKEND',                             NOW(), 2, 1),
  ('Gestion des versions de développement', NOW(), 2, 1),
  ('Windows Serveur',                     NOW(), 2, 1),
  ('Azure',                               NOW(), 2, 1),
  ('Administration Linux',                NOW(), 2, 1),
  ('Virtualisation',                      NOW(), 2, 1),
  ('DEVOPS',                              NOW(), 2, 1),
  ('Méthode Agile - Renforcement',        NOW(), 2, 1),
  ('Prise de parole en public',           NOW(), 2, 1),
  ('Communication en situation conflictuelle', NOW(), 2, 1),
  ('Méthodes et bonnes pratiques : méthode SCRUM', NOW(), 2, 1),
  ('Rédaction du DAT',                    NOW(), 2, 1),
  ('Office 365',                          NOW(), 2, 1),
  ('Firewall',                            NOW(), 2, 1),
  ('Hacking',                             NOW(), 2, 1),
  ('Cloud',                               NOW(), 2, 1),
  ('AWS',                                 NOW(), 2, 1),
  ('Business Intelligence',              NOW(), 2, 1),
  ('Big Data Cloud',                      NOW(), 2, 1),
  ('Mise en situation DATA',              NOW(), 2, 1),
  ('Ingénierie des données',              NOW(), 2, 1),
  ('Administration entrepôt données',    NOW(), 2, 1),
  ('Algorithme IA',                       NOW(), 2, 1),
  ('Maths Big Data',                      NOW(), 2, 1),
  ('DATA VIZ',                            NOW(), 2, 1),
  ('Création d''une IA',                  NOW(), 2, 1),
  ('C#',                                  NOW(), 2, 1),
  ('Gestion de projet - avancé',          NOW(), 2, 1),
  ('Connaissance de l''entreprise',       NOW(), 2, 1),
  ('Réseaux : notions globales et transverses', NOW(), 2, 1);