CREATE DATABASE IF NOT EXISTS bailmanager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bailmanager;

CREATE TABLE IF NOT EXISTS biens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    loyer_mensuel INT NOT NULL,
    statut ENUM('disponible','loue','inactif') DEFAULT 'disponible',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS locataires (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    telephone VARCHAR(50) DEFAULT NULL,
    email VARCHAR(150) DEFAULT NULL,
    bien_id INT UNSIGNED NOT NULL,
    loyer_mensuel INT NOT NULL,
    statut ENUM('actif','en_retard','parti') DEFAULT 'actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_locataire_bien FOREIGN KEY (bien_id) REFERENCES biens(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS paiements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    locataire_id INT UNSIGNED NOT NULL,
    bien_id INT UNSIGNED NOT NULL,
    mois VARCHAR(20) NOT NULL,
    montant INT NOT NULL,
    mode_paiement ENUM('cash','mobile_money','carte','virement') DEFAULT 'cash',
    statut ENUM('paye','partiel','en_retard') DEFAULT 'paye',
    paye_le DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_paiement_locataire FOREIGN KEY (locataire_id) REFERENCES locataires(id) ON DELETE CASCADE,
    CONSTRAINT fk_paiement_bien FOREIGN KEY (bien_id) REFERENCES biens(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS contrats (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    locataire_id INT UNSIGNED NOT NULL,
    bien_id INT UNSIGNED NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    statut ENUM('actif','expire','resilie') DEFAULT 'actif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contrat_locataire FOREIGN KEY (locataire_id) REFERENCES locataires(id) ON DELETE CASCADE,
    CONSTRAINT fk_contrat_bien FOREIGN KEY (bien_id) REFERENCES biens(id) ON DELETE CASCADE
);

