USE esomba_logistique;

CREATE TABLE IF NOT EXISTS paiements (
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
) ENGINE=InnoDB;
