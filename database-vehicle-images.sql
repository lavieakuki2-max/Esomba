USE esomba_logistique;

CREATE TABLE IF NOT EXISTS vehicule_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicule_id BIGINT UNSIGNED NOT NULL,
    image VARCHAR(40) NOT NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    cree_le TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vehicule_images_vehicules FOREIGN KEY (vehicule_id)
        REFERENCES vehicules(id) ON UPDATE CASCADE ON DELETE CASCADE,
    UNIQUE KEY uq_vehicule_images_image (image),
    INDEX idx_vehicule_images_position (vehicule_id, position, id)
) ENGINE=InnoDB;

INSERT IGNORE INTO vehicule_images (vehicule_id, image, position)
SELECT id, image, 0 FROM vehicules WHERE image IS NOT NULL AND image <> '';
