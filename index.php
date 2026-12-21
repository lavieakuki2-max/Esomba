<?php
require_once __DIR__ . '/config/bootstrap.php';

$pageTitle = 'Accueil';
$statement = $pdo->query(
    "SELECT v.id, v.modele, v.annee, v.kilometrage, v.prix, v.image, m.nom AS marque
     FROM vehicules v JOIN marques m ON m.id = v.marque_id
     WHERE v.statut = 'disponible'
     ORDER BY v.vedette DESC, v.cree_le DESC"
);
$vehicles = $statement->fetchAll();
$vehicleImages = vehicle_image_lists($pdo, $vehicles);
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container">
        <p class="hero-eyebrow">Esomba Logistique</p>
        <h1>Trouvez le véhicule qui vous accompagne plus loin.</h1>
        <p class="hero-lead my-4">Une sélection de véhicules contrôlés, des informations transparentes et un accompagnement de proximité.</p>
        <div class="d-flex flex-wrap gap-3">
            <a class="btn btn-warning btn-lg" href="<?= h(app_url('/catalogue.php')) ?>">Découvrir le catalogue</a>
            <a class="btn btn-outline-light btn-lg" href="<?= h(app_url('/inscription.php')) ?>">Créer un compte</a>
        </div>
        <div class="hero-proof">
            <span>Fiches détaillées</span>
            <span>Stock vérifié</span>
            <span>Commande sécurisée</span>
        </div>
    </div>
</section>
<section class="container section-space">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div><p class="section-kicker mb-2">Nos véhicules disponibles</p><h2 class="h2 mb-0">Découvrez nos véhicules</h2></div>
        <a href="<?= h(app_url('/catalogue.php')) ?>" class="btn btn-outline-dark d-none d-sm-inline-flex">Tout le catalogue</a>
    </div>
    <div class="row g-4">
        <?php foreach ($vehicles as $vehicle): ?>
            <div class="col-md-6 col-lg-4">
                <article class="card vehicle-card">
                    <img src="<?= h($vehicleImages[(int) $vehicle['id']][0]) ?>" class="card-img-top" alt="<?= h($vehicle['marque'] . ' ' . $vehicle['modele']) ?>">
                    <div class="card-body d-flex flex-column">
                        <h3 class="h5"><?= h($vehicle['marque'] . ' ' . $vehicle['modele']) ?></h3>
                        <p class="vehicle-meta"><span><?= (int) $vehicle['annee'] ?></span><span><?= number_format((int) $vehicle['kilometrage'], 0, ',', ' ') ?> km</span></p>
                        <p class="price mt-auto"><?= h(format_price($vehicle['prix'])) ?></p>
                        <a class="btn btn-outline-dark" href="<?= h(app_url('/vehicule.php?id=' . (int) $vehicle['id'])) ?>">Voir le véhicule</a>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
        <?php if ($vehicles === []): ?>
            <div class="col"><p class="text-secondary">Notre sélection est en cours de mise à jour. Consultez bientôt le catalogue.</p></div>
        <?php endif; ?>
    </div>
</section>
<section class="trust-section section-space">
    <div class="container">
        <div class="text-center mb-5"><p class="section-kicker mb-2">Pourquoi Esomba</p><h2 class="h2 mb-0">Acheter avec plus de sérénité</h2></div>
        <div class="row g-4">
            <div class="col-md-4"><div class="trust-item"><span class="trust-icon">01</span><div><h3 class="h5">Sélection rigoureuse</h3><p class="text-secondary mb-0">Chaque annonce présente les informations essentielles pour choisir en confiance.</p></div></div></div>
            <div class="col-md-4"><div class="trust-item"><span class="trust-icon">02</span><div><h3 class="h5">Accompagnement direct</h3><p class="text-secondary mb-0">Notre équipe vous accompagne dans votre projet d’achat de véhicule.</p></div></div></div>
            <div class="col-md-4"><div class="trust-item"><span class="trust-icon">03</span><div><h3 class="h5">Parcours simple</h3><p class="text-secondary mb-0">Consultez les disponibilités et simulez votre commande en ligne.</p></div></div></div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
