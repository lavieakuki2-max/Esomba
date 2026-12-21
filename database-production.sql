CREATE TABLE utilisateurs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    prenom VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(30) NULL,
    adresse VARCHAR(255) NULL,
    role ENUM('client', 'admin') NOT NULL DEFAULT 'client',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_utilisateurs_role_actif (role, actif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE marques (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    marque_id BIGINT UNSIGNED NOT NULL,
    modele VARCHAR(120) NOT NULL,
    annee SMALLINT UNSIGNED NOT NULL,
    kilometrage INT UNSIGNED NOT NULL DEFAULT 0,
    description TEXT NOT NULL,
    prix DECIMAL(12, 2) NOT NULL,
    image VARCHAR(255) NULL,
    statut ENUM('disponible', 'reserve', 'vendu') NOT NULL DEFAULT 'disponible',
    reserve_expires_at DATETIME NULL,
    vedette TINYINT(1) NOT NULL DEFAULT 0,
    cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_vehicules_marques FOREIGN KEY (marque_id)
        REFERENCES marques(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_vehicules_prix CHECK (prix > 0),
    CONSTRAINT chk_vehicules_annee CHECK (annee BETWEEN 1950 AND 2100),
    INDEX idx_vehicules_statut (statut),
    INDEX idx_vehicules_marque_modele (marque_id, modele),
    INDEX idx_vehicules_vedette_statut (vedette, statut),
    INDEX idx_vehicules_prix (prix),
    INDEX idx_vehicules_reservation_expiration (statut, reserve_expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicule_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id BIGINT UNSIGNED NOT NULL,
    image VARCHAR(40) NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vehicule_images_vehicules FOREIGN KEY (vehicule_id)
        REFERENCES vehicules(id) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_vehicule_images_image (image),
    INDEX idx_vehicule_images_position (vehicule_id, position, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE commandes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id BIGINT UNSIGNED NOT NULL,
    numero VARCHAR(32) NOT NULL UNIQUE,
    total DECIMAL(12, 2) NOT NULL,
    statut ENUM('confirmee', 'annulee') NOT NULL DEFAULT 'confirmee',
    cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_commandes_utilisateurs FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_commandes_total CHECK (total >= 0),
    INDEX idx_commandes_utilisateur_date (utilisateur_id, cree_le),
    INDEX idx_commandes_statut_date (statut, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE details_commandes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id BIGINT UNSIGNED NOT NULL,
    vehicule_id BIGINT UNSIGNED NULL,
    marque_snapshot VARCHAR(100) NOT NULL,
    modele_snapshot VARCHAR(120) NOT NULL,
    annee_snapshot SMALLINT UNSIGNED NOT NULL,
    prix_unitaire DECIMAL(12, 2) NOT NULL,
    CONSTRAINT fk_details_commandes FOREIGN KEY (commande_id)
        REFERENCES commandes(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_details_vehicules FOREIGN KEY (vehicule_id)
        REFERENCES vehicules(id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_details_prix CHECK (prix_unitaire > 0),
    INDEX idx_details_commande (commande_id),
    INDEX idx_details_vehicule (vehicule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE paiements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id BIGINT UNSIGNED NOT NULL,
    methode_paiement ENUM(
        'mpesa',
        'airtel_money',
        'orange_money',
        'afrimo_money',
        'carte_bancaire',
        'virement_bancaire',
        'paiement_livraison',
        'acompte_agence'
    ) NOT NULL,
    operateur_ou_banque VARCHAR(100) NOT NULL,
    reference_transaction VARCHAR(40) NOT NULL UNIQUE,
    reference_externe VARCHAR(120) NULL,
    type_paiement ENUM('total', 'acompte') NOT NULL DEFAULT 'total',
    montant DECIMAL(14, 2) NOT NULL,
    devise ENUM('USD', 'CDF') NOT NULL,
    montant_cdf DECIMAL(14, 2) NOT NULL,
    taux_cdf_par_unite DECIMAL(14, 4) NOT NULL DEFAULT 1,
    numero_payeur VARCHAR(30) NULL,
    statut_paiement ENUM('en_attente', 'valide', 'echoue', 'rembourse') NOT NULL DEFAULT 'en_attente',
    date_paiement DATETIME NULL,
    cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_paiements_commandes FOREIGN KEY (commande_id)
        REFERENCES commandes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_paiements_montants CHECK (montant > 0 AND montant_cdf > 0),
    CONSTRAINT chk_paiements_taux CHECK (taux_cdf_par_unite > 0),
    INDEX idx_paiements_commande_date (commande_id, cree_le),
    INDEX idx_paiements_statut_date (statut_paiement, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
