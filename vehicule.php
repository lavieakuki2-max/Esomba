<?php
require_once __DIR__ . '/config/bootstrap.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(404);
    exit('Véhicule introuvable.');
}
$statement = $pdo->prepare(
    'SELECT v.*, m.nom AS marque FROM vehicules v JOIN marques m ON m.id = v.marque_id WHERE v.id = :id'
);
$statement->execute(['id' => $id]);
$vehicle = $statement->fetch();
if (!$vehicle) {
    http_response_code(404);
    exit('Véhicule introuvable.');
}
$vehicleImages = vehicle_image_lists($pdo, [$vehicle])[(int) $id];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($vehicle['statut'] !== 'disponible') {
        set_flash('warning', 'Ce véhicule n’est plus disponible.');
        redirect('/vehicule.php?id=' . $id);
    }
    $_SESSION['cart'] ??= [];
    $_SESSION['cart'][$id] = 1;
    set_flash('success', 'Véhicule ajouté au panier.');
    redirect('/panier.php');
}

$pageTitle = $vehicle['marque'] . ' ' . $vehicle['modele'];
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space">
    <div class="row g-5 align-items-start">
        <div class="col-lg-7">
            <div class="vehicle-gallery">
                <?php foreach ($vehicleImages as $index => $imageUrl): ?>
                    <img class="vehicle-detail-image" src="<?= h($imageUrl) ?>" alt="<?= h($pageTitle . ' - photo ' . ($index + 1)) ?>">
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <p class="text-uppercase text-secondary mb-1">Véhicule</p><h1 class="h2"><?= h($pageTitle) ?></h1>
            <p class="price fs-4"><?= h(format_price($vehicle['prix'])) ?></p>
            <dl class="row">
                <dt class="col-5">Année</dt><dd class="col-7"><?= (int) $vehicle['annee'] ?></dd>
                <dt class="col-5">Kilométrage</dt><dd class="col-7"><?= number_format((int) $vehicle['kilometrage'], 0, ',', ' ') ?> km</dd>
                <dt class="col-5">Disponibilité</dt><dd class="col-7"><?= h(ucfirst($vehicle['statut'])) ?></dd>
            </dl>
            <p><?= nl2br(h($vehicle['description'])) ?></p>
            <?php if ($vehicle['statut'] === 'disponible'): ?>
                <form method="post"><?= csrf_field() ?><button class="btn btn-warning btn-lg" type="submit">Ajouter au panier</button></form>
            <?php else: ?><p class="alert alert-secondary">Ce véhicule n’est actuellement pas disponible à la vente.</p><?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
