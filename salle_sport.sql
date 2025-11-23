DROP DATABASE IF EXISTS salle_sport;
CREATE DATABASE salle_sport;
USE salle_sport;


CREATE TABLE Membre (
    id_membre INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_inscription DATE NOT NULL
);

CREATE TABLE Admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL
);

CREATE TABLE Entraineur (
    id_entraineur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    specialite VARCHAR(50) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL
);

CREATE TABLE Abonnement (
    id_abonnement INT AUTO_INCREMENT PRIMARY KEY,
    id_membre INT NOT NULL,
    type VARCHAR(20) NOT NULL,
    prix DECIMAL(8,2) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    FOREIGN KEY (id_membre) REFERENCES Membre(id_membre)
);

CREATE TABLE Paiement (
    id_paiement INT AUTO_INCREMENT PRIMARY KEY,
    id_membre INT NOT NULL,
    id_abonnement INT NOT NULL,
    montant DECIMAL(8,2) NOT NULL,
    date_paiement DATE NOT NULL,
    FOREIGN KEY (id_membre) REFERENCES Membre(id_membre),
    FOREIGN KEY (id_abonnement) REFERENCES Abonnement(id_abonnement)
);

CREATE TABLE Cours (
    id_cours INT AUTO_INCREMENT PRIMARY KEY,
    date_heure DATETIME NOT NULL,
    id_entraineur INT NOT NULL,
    FOREIGN KEY (id_entraineur) REFERENCES Entraineur(id_entraineur)
);

CREATE TABLE Inscription_Cours (
    id_inscription INT AUTO_INCREMENT PRIMARY KEY,
    id_membre INT NOT NULL,
    id_cours INT NOT NULL,
    FOREIGN KEY (id_membre) REFERENCES Membre(id_membre),
    FOREIGN KEY (id_cours) REFERENCES Séance(id_cours)
);
