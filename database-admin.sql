USE esomba_logistique;

INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, actif)
VALUES (
    'Administrateur',
    'Esomba',
    'admin@esomba.cd',
    '$2y$10$35lNLRzI5DXo4J2htI.pX.xRh7y/X2m2DlI6eAQZqT3lzIJvsQSfm',
    'admin',
    1
) ON DUPLICATE KEY UPDATE role = 'admin', actif = 1;
