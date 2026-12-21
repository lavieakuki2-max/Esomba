USE esomba_logistique;

ALTER TABLE vehicules
    ADD COLUMN reserve_expires_at DATETIME NULL AFTER statut,
    ADD INDEX idx_vehicules_reservation_expiration (statut, reserve_expires_at);
