-- =====================================================================
-- GESTION HOTEL - Script de creation des bases de donnees (MySQL 8)
--
-- L'application est multi-hotels (SaaS) :
--   1. Une base CENTRALE, unique, qui gere les hotels (societe),
--      les utilisateurs, les formules, les abonnements et les
--      administrateurs de la plateforme.
--   2. Une base par HOTEL, creee automatiquement a chaque inscription
--      (gestionhotel_hotel_<id>). Ce script en cree un exemple.
--
-- Execution : mysql -u root -p < gestionhotel.sql
-- ou dans MySQL Workbench / phpMyAdmin : ouvrir le fichier et tout executer.
-- Chaque table est prefixee par le nom de sa base : il n'est pas
-- necessaire de selectionner une base avant l'execution.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. BASE CENTRALE : hotels, utilisateurs, formules, abonnements, administrateurs
-- ---------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `gestionhotel_central` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `gestionhotel_central`.`societe` (
  `idSociete` bigint unsigned NOT NULL AUTO_INCREMENT,
  `designation` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Chemin du fichier logo',
  `entete` text COLLATE utf8mb4_unicode_ci COMMENT 'En-tete des documents imprimes',
  `nomBase` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nom de la base MySQL de l hotel',
  `dateInscription` date NOT NULL,
  `statut` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE' COMMENT 'Enum StatutSociete',
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idSociete`),
  UNIQUE KEY `societe_nombase_unique` (`nomBase`),
  KEY `societe_statut_index` (`statut`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_central`.`utilisateur` (
  `idUtilisateur` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomPrenom` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `login` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `motDePasse` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `motDePasseProvisoire` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Vrai tant que l''utilisateur n''a pas choisi son propre mot de passe',
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Enum RoleUtilisateur',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `idSociete` bigint unsigned NOT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idUtilisateur`),
  UNIQUE KEY `utilisateur_login_unique` (`login`),
  KEY `utilisateur_idsociete_foreign` (`idSociete`),
  CONSTRAINT `utilisateur_idsociete_foreign` FOREIGN KEY (`idSociete`) REFERENCES `gestionhotel_central`.`societe` (`idSociete`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_central`.`formule` (
  `idFormule` bigint unsigned NOT NULL AUTO_INCREMENT,
  `designation` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prixMensuel` decimal(12,2) NOT NULL,
  `nombreChambresMax` int unsigned DEFAULT NULL COMMENT 'NULL = illimite',
  `nombreUtilisateursMax` int unsigned NOT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idFormule`),
  UNIQUE KEY `formule_designation_unique` (`designation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_central`.`abonnement` (
  `idAbonnement` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dateDebut` date NOT NULL,
  `dateFin` date NOT NULL,
  `periodicite` tinyint unsigned NOT NULL COMMENT 'Duree en mois (1, 3, 6, 12...)',
  `statut` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ESSAI' COMMENT 'Enum StatutAbonnement',
  `idSociete` bigint unsigned NOT NULL,
  `idFormule` bigint unsigned NOT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idAbonnement`),
  KEY `abonnement_idformule_foreign` (`idFormule`),
  KEY `abonnement_idsociete_statut_datefin_index` (`idSociete`,`statut`,`dateFin`),
  CONSTRAINT `abonnement_idformule_foreign` FOREIGN KEY (`idFormule`) REFERENCES `gestionhotel_central`.`formule` (`idFormule`) ON DELETE RESTRICT,
  CONSTRAINT `abonnement_idsociete_foreign` FOREIGN KEY (`idSociete`) REFERENCES `gestionhotel_central`.`societe` (`idSociete`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_central`.`administrateur` (
  `idAdministrateur` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomPrenom` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `login` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `motDePasse` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idAdministrateur`),
  UNIQUE KEY `administrateur_login_unique` (`login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_central`.`paiementabonnement` (
  `idPaiementAbonnement` bigint unsigned NOT NULL AUTO_INCREMENT,
  `datePaiement` datetime NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `modePaiement` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Enum ModePaiement',
  `reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Reference de transaction (Orange Money, recu...)',
  `idAbonnement` bigint unsigned NOT NULL,
  `idAdministrateur` bigint unsigned DEFAULT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idPaiementAbonnement`),
  KEY `paiementabonnement_idabonnement_foreign` (`idAbonnement`),
  KEY `paiementabonnement_idadministrateur_foreign` (`idAdministrateur`),
  CONSTRAINT `paiementabonnement_idabonnement_foreign` FOREIGN KEY (`idAbonnement`) REFERENCES `gestionhotel_central`.`abonnement` (`idAbonnement`) ON DELETE RESTRICT,
  CONSTRAINT `paiementabonnement_idadministrateur_foreign` FOREIGN KEY (`idAdministrateur`) REFERENCES `gestionhotel_central`.`administrateur` (`idAdministrateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paiement en ligne d'un abonnement par le gerant (Orange Money, Moov Money, code OTP).
-- Chaque tentative est gardee ; le code OTP n'est jamais enregistre.
CREATE TABLE `gestionhotel_central`.`transactionpaiement` (
  `idTransactionPaiement` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Reference de la plateforme, envoyee a l''operateur',
  `idSociete` bigint unsigned NOT NULL,
  `idUtilisateur` bigint unsigned DEFAULT NULL,
  `idFormule` bigint unsigned NOT NULL,
  `nombreMois` smallint unsigned NOT NULL,
  `montant` decimal(12,2) NOT NULL,
  `operateur` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Enum ModePaiement : ORANGE_MONEY ou MOOV_MONEY',
  `numeroTelephone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Enum StatutTransaction',
  `referenceOperateur` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Numero de transaction donne par l''operateur',
  `message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Motif du refus',
  `idPaiementAbonnement` bigint unsigned DEFAULT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idTransactionPaiement`),
  UNIQUE KEY `transactionpaiement_reference_unique` (`reference`),
  KEY `transactionpaiement_idutilisateur_foreign` (`idUtilisateur`),
  KEY `transactionpaiement_idformule_foreign` (`idFormule`),
  KEY `transactionpaiement_idpaiementabonnement_foreign` (`idPaiementAbonnement`),
  KEY `transactionpaiement_idsociete_statut_index` (`idSociete`,`statut`),
  CONSTRAINT `transactionpaiement_idsociete_foreign` FOREIGN KEY (`idSociete`) REFERENCES `gestionhotel_central`.`societe` (`idSociete`) ON DELETE RESTRICT,
  CONSTRAINT `transactionpaiement_idutilisateur_foreign` FOREIGN KEY (`idUtilisateur`) REFERENCES `gestionhotel_central`.`utilisateur` (`idUtilisateur`) ON DELETE SET NULL,
  CONSTRAINT `transactionpaiement_idformule_foreign` FOREIGN KEY (`idFormule`) REFERENCES `gestionhotel_central`.`formule` (`idFormule`) ON DELETE RESTRICT,
  CONSTRAINT `transactionpaiement_idpaiementabonnement_foreign` FOREIGN KEY (`idPaiementAbonnement`) REFERENCES `gestionhotel_central`.`paiementabonnement` (`idPaiementAbonnement`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Formules proposees par defaut
INSERT INTO `gestionhotel_central`.`formule` (`idFormule`, `designation`, `prixMensuel`, `nombreChambresMax`, `nombreUtilisateursMax`, `dateCreation`, `dateModification`) VALUES (1,'Basique',15000.00,15,2,'2026-12-02 22:59:04','2026-12-02 22:59:04'),(2,'Standard',35000.00,50,5,'2026-12-02 22:59:04','2026-12-02 22:59:04'),(3,'Premium',75000.00,NULL,20,'2026-12-02 22:59:04','2026-12-02 22:59:04');


-- ---------------------------------------------------------------------
-- 2. BASE D'UN HOTEL (exemple) : chambres, clients, reservations, sejours et versements
-- ---------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `gestionhotel_hotel_exemple` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `gestionhotel_hotel_exemple`.`categoriechambre` (
  `idCategorieChambre` bigint unsigned NOT NULL AUTO_INCREMENT,
  `designation` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idCategorieChambre`),
  UNIQUE KEY `categoriechambre_designation_unique` (`designation`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_hotel_exemple`.`chambre` (
  `idChambre` bigint unsigned NOT NULL AUTO_INCREMENT,
  `numeroChambre` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombreLits` tinyint unsigned NOT NULL DEFAULT '1',
  `capacite` tinyint unsigned NOT NULL DEFAULT '1' COMMENT 'Nombre maximum de personnes',
  `climatisation` tinyint(1) NOT NULL DEFAULT '0',
  `television` tinyint(1) NOT NULL DEFAULT '0',
  `ventile` tinyint(1) NOT NULL DEFAULT '0',
  `prix` decimal(12,2) NOT NULL COMMENT 'Prix de la nuitee',
  `etat` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'LIBRE' COMMENT 'Enum EtatChambre',
  `idCategorieChambre` bigint unsigned NOT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idChambre`),
  UNIQUE KEY `chambre_numerochambre_unique` (`numeroChambre`),
  KEY `chambre_idcategoriechambre_foreign` (`idCategorieChambre`),
  KEY `chambre_etat_index` (`etat`),
  CONSTRAINT `chambre_idcategoriechambre_foreign` FOREIGN KEY (`idCategorieChambre`) REFERENCES `gestionhotel_hotel_exemple`.`categoriechambre` (`idCategorieChambre`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_hotel_exemple`.`client` (
  `idClient` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomPrenom` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dateNaissance` date DEFAULT NULL,
  `lieuNaissance` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nationalite` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profession` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `typePiece` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Enum TypePiece',
  `numeroPiece` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dateDelivrancePiece` date DEFAULT NULL,
  `lieuDelivrancePiece` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idClient`),
  UNIQUE KEY `client_piece_unique` (`typePiece`,`numeroPiece`),
  KEY `client_nomprenom_index` (`nomPrenom`),
  KEY `client_numeropiece_index` (`numeroPiece`),
  KEY `client_telephone_index` (`telephone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_hotel_exemple`.`reservation` (
  `idReservation` bigint unsigned NOT NULL AUTO_INCREMENT,
  `numeroReservation` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dateReservation` date NOT NULL,
  `dateArriveePrevue` date NOT NULL,
  `heureArriveePrevue` time DEFAULT NULL,
  `nombreNuitees` smallint unsigned NOT NULL,
  `nombrePersonnes` tinyint unsigned NOT NULL DEFAULT '1',
  `prixNuitee` decimal(12,2) NOT NULL,
  `montantTotal` decimal(12,2) NOT NULL,
  `avancePayee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `resteAPayer` decimal(12,2) NOT NULL DEFAULT '0.00',
  `modePaiement` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Enum ModePaiement (mode de l avance)',
  `statut` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'EN_ATTENTE' COMMENT 'Enum StatutReservation',
  `dateDepartPrevue` date NOT NULL,
  `heureDepartPrevue` time DEFAULT NULL,
  `idClient` bigint unsigned NOT NULL,
  `idChambre` bigint unsigned NOT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idReservation`),
  UNIQUE KEY `reservation_numeroreservation_unique` (`numeroReservation`),
  KEY `reservation_idclient_foreign` (`idClient`),
  KEY `reservation_idchambre_datearriveeprevue_datedepartprevue_index` (`idChambre`,`dateArriveePrevue`,`dateDepartPrevue`),
  KEY `reservation_statut_index` (`statut`),
  CONSTRAINT `reservation_idchambre_foreign` FOREIGN KEY (`idChambre`) REFERENCES `gestionhotel_hotel_exemple`.`chambre` (`idChambre`) ON DELETE RESTRICT,
  CONSTRAINT `reservation_idclient_foreign` FOREIGN KEY (`idClient`) REFERENCES `gestionhotel_hotel_exemple`.`client` (`idClient`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_hotel_exemple`.`occupation` (
  `idOccupation` bigint unsigned NOT NULL AUTO_INCREMENT,
  `numeroOccupation` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dateArrivee` date NOT NULL,
  `heureArrivee` time NOT NULL,
  `nombreNuitees` smallint unsigned NOT NULL,
  `nombrePersonnes` tinyint unsigned NOT NULL DEFAULT '1',
  `prixNuitee` decimal(12,2) NOT NULL,
  `montantTotal` decimal(12,2) NOT NULL,
  `montantVerse` decimal(12,2) NOT NULL DEFAULT '0.00',
  `dateDepart` date DEFAULT NULL COMMENT 'Renseignee au check-out',
  `heureDepart` time DEFAULT NULL,
  `provenance` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destination` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `motif` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `moyenTransport` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Enum MoyenTransport',
  `immatriculation` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idClient` bigint unsigned NOT NULL,
  `idChambre` bigint unsigned NOT NULL,
  `idReservation` bigint unsigned DEFAULT NULL,
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idOccupation`),
  UNIQUE KEY `occupation_numerooccupation_unique` (`numeroOccupation`),
  KEY `occupation_idclient_foreign` (`idClient`),
  KEY `occupation_idreservation_foreign` (`idReservation`),
  KEY `occupation_idchambre_datearrivee_index` (`idChambre`,`dateArrivee`),
  CONSTRAINT `occupation_idchambre_foreign` FOREIGN KEY (`idChambre`) REFERENCES `gestionhotel_hotel_exemple`.`chambre` (`idChambre`) ON DELETE RESTRICT,
  CONSTRAINT `occupation_idclient_foreign` FOREIGN KEY (`idClient`) REFERENCES `gestionhotel_hotel_exemple`.`client` (`idClient`) ON DELETE RESTRICT,
  CONSTRAINT `occupation_idreservation_foreign` FOREIGN KEY (`idReservation`) REFERENCES `gestionhotel_hotel_exemple`.`reservation` (`idReservation`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `gestionhotel_hotel_exemple`.`paiementoccupation` (
  `idPaiementOccupation` bigint unsigned NOT NULL AUTO_INCREMENT,
  `idOccupation` bigint unsigned NOT NULL,
  `datePaiement` datetime NOT NULL,
  `montant` decimal(12,2) NOT NULL COMMENT 'Negatif pour un remboursement',
  `modePaiement` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Enum ModePaiement',
  `libelle` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Ex. : Avance de la reservation RES-2026-00001',
  `idUtilisateur` bigint unsigned DEFAULT NULL COMMENT 'Utilisateur (base centrale) ayant encaisse',
  `dateCreation` timestamp NULL DEFAULT NULL,
  `dateModification` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`idPaiementOccupation`),
  KEY `paiementoccupation_idoccupation_datepaiement_index` (`idOccupation`,`datePaiement`),
  CONSTRAINT `paiementoccupation_idoccupation_foreign` FOREIGN KEY (`idOccupation`) REFERENCES `gestionhotel_hotel_exemple`.`occupation` (`idOccupation`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
