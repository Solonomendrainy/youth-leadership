-- ======================================================
-- YOUTH LEADERSHIP ON INNOVATION - Base de données
-- ======================================================

CREATE DATABASE IF NOT EXISTS youth_leadership;
USE youth_leadership;

-- ------------------------------------------------------
-- Table: utilisateurs
-- ------------------------------------------------------
CREATE TABLE utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'formateur') DEFAULT 'formateur',
    photo VARCHAR(255) DEFAULT 'default-avatar.png',
    telephone VARCHAR(20),
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('actif', 'inactif') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertion d'un administrateur par défaut (admin@admin.com / Admin123!)
INSERT INTO utilisateurs (nom, prenom, email, password, role) VALUES
('Admin', 'Système', 'admin@admin.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ------------------------------------------------------
-- Table: participants
-- ------------------------------------------------------
CREATE TABLE participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    photo VARCHAR(255) DEFAULT 'default-avatar.png',
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    sexe ENUM('M', 'F', 'Autre') DEFAULT 'Autre',
    date_naissance DATE,
    adresse TEXT,
    telephone VARCHAR(20),
    email VARCHAR(255) UNIQUE NOT NULL,
    organisation VARCHAR(255),
    fonction VARCHAR(255),
    region VARCHAR(100),
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('actif', 'inactif') DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------
-- Table: formateurs
-- ------------------------------------------------------
CREATE TABLE formateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    photo VARCHAR(255) DEFAULT 'default-avatar.png',
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    telephone VARCHAR(20),
    email VARCHAR(255) UNIQUE NOT NULL,
    domaine_expertise VARCHAR(255),
    biographie TEXT,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------
-- Table: absences
-- ------------------------------------------------------
CREATE TABLE absences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    participant_id INT NOT NULL,
    date_absence DATE NOT NULL,
    heure TIME,
    statut ENUM('present', 'absent') DEFAULT 'absent',
    motif VARCHAR(255),
    observation TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------
-- Table: emails_envoyes
-- ------------------------------------------------------
CREATE TABLE emails_envoyes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    participant_id INT,
    sujet VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    piece_jointe VARCHAR(255),
    date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('envoye', 'echec') DEFAULT 'envoye',
    FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------
-- Table: certificats
-- ------------------------------------------------------
CREATE TABLE certificats (
    id INT PRIMARY KEY AUTO_INCREMENT,
    participant_id INT NOT NULL,
    numero_certificat VARCHAR(50) UNIQUE NOT NULL,
    date_generation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_certificat DATE,
    lieu VARCHAR(255),
    pdf_path VARCHAR(255),
    envoye_email BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------
-- Table: notifications
-- ------------------------------------------------------
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT,
    titre VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50),
    lien VARCHAR(255),
    est_lue BOOLEAN DEFAULT FALSE,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------
-- Table: parametres
-- ------------------------------------------------------
CREATE TABLE parametres (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cle VARCHAR(100) UNIQUE NOT NULL,
    valeur TEXT,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertion des paramètres par défaut
INSERT INTO parametres (cle, valeur) VALUES
('logo_principal', 'logo.png'),
('logo_secondaire', 'logo2.png'),
('nom_formation', 'YOUTH LEADERSHIP ON INNOVATION'),
('adresse', 'Abidjan, Côte d\'Ivoire'),
('telephone', '+225 07 00 00 00 00'),
('email_contact', 'contact@youthleadership.ci'),
('responsable_nom', 'Dr. Jean Kouadio'),
('formateur_nom', 'M. Koffi N\'Guessan'),
('signature', 'signature.png'),
('couleur_principale', '#2c3e50'),
('couleur_secondaire', '#3498db'),
('couleur_accent', '#e74c3c');