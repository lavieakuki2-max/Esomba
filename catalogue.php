<?php
require_once __DIR__ . '/config/bootstrap.php';

$pageTitle = 'Catalogue';
$searchValue = $_GET['q'] ?? '';
$search = is_string($searchValue) ? trim($searchValue) : '';
$brandId = filter_var($_GET['marque'] ?? null, FILTER_VALIDATE_INT);
$yearFrom = filter_var($_GET['annee_min'] ?? null, FILTER_VALIDATE_INT);
$yearTo = filter_var($_GET['annee_max'] ?? null, FILTER_VALIDATE_INT);
$priceFrom = filter_var($_GET['prix_min'] ?? null, FILTER_VALIDATE_FLOAT);
$priceTo = filter_var($_GET['prix_max'] ?? null, FILTER_VALIDATE_FLOAT);
$sort = is_string($_GET['tri'] ?? null) ? $_GET['tri'] : 'recent';
$page = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$perPage = 9;
$brands = $pdo->query('SELECT id, nom FROM marques ORDER BY nom')->fetchAll();
$where = " WHERE v.statut = 'disponible'";
$params = [];
if ($search !== '') {
    $where .= ' AND (v.modele LIKE :model_search OR m.nom LIKE :brand_search)';
    $params['model_search'] = '%' . $search . '%';
    $params['brand_search'] = '%' . $search . '%';
}
if ($brandId && $brandId > 0) {
    $where .= ' AND v.marque_id = :brand';
    $params['brand'] = $brandId;
}
if ($yearFrom && $yearFrom >= 1950) {
    $where .= ' AND v.annee >= :year_from';
    $params['year_from'] = $yearFrom;
}
if ($yearTo && $yearTo <= (int) date('Y') + 1) {
    $where .= ' AND v.annee <= :year_to';
    $params['year_to'] = $yearTo;
}
if ($priceFrom !== false && $priceFrom >= 0) {
    $where .= ' AND v.prix >= :price_from';
    $params['price_from'] = $priceFrom;
}
if ($priceTo !== false && $priceTo >= 0) {
    $where .= ' AND v.prix <= :price_to';
    $params['price_to'] = $priceTo;
}

$countStatement = $pdo->prepare(
    "SELECT COUNT(*)
     FROM vehicules v JOIN marques m ON m.id = v.marque_id" . $where
);
$countStatement->execute($params);
$totalVehicles = (int) $countStatement->fetchColumn();
$totalPages = max(1, (int) ceil($totalVehicles / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$orderBy = match ($sort) {
    'prix_asc' => 'v.prix ASC, v.cree_le DESC',
    'prix_desc' => 'v.prix DESC, v.cree_le DESC',
    'annee_desc' => 'v.annee DESC, v.cree_le DESC',
    'kilometrage_asc' => 'v.kilometrage ASC, v.cree_le DESC',
    default => 'v.vedette DESC, v.cree_le DESC',
};
$sql = "SELECT v.id, v.modele, v.annee, v.kilometrage, v.prix, v.image, m.nom AS marque
        FROM vehicules v JOIN marques m ON m.id = v.marque_id
        " . $where . " ORDER BY " . $orderBy . " LIMIT :limit OFFSET :offset";
$statement = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $statement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$statement->bindValue('limit', $perPage, PDO::PARAM_INT);
$statement->bindValue('offset', $offset, PDO::PARAM_INT);
$statement->execute();
$vehicles = $statement->fetchAll();
$vehicleImages = vehicle_image_lists($pdo, $vehicles);
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space">
    <div class="mb-4"><p class="section-kicker mb-2">Esomba Logistique</p><h1 class="h2">Catalogue des véhicules</h1></div>
    <form class="filter-panel row g-3 mb-4" method="get">
        <div class="col-md-4"><label class="form-label" for="q">Marque ou modèle</label><input id="q" class="form-control" name="q" value="<?= h($search) ?>"></div>
        <div class="col-md-3"><label class="form-label" for="marque">Marque</label>
            <select id="marque" class="form-select" name="marque"><option value="">Toutes les marques</option>
                <?php foreach ($brands as $brand): ?><option value="<?= (int) $brand['id'] ?>" <?= $brandId === (int) $brand['id'] ? 'selected' : '' ?>><?= h($brand['nom']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><label class="form-label" for="annee_min">Année min.</label><input id="annee_min" class="form-control" name="annee_min" type="number" min="1950" value="<?= $yearFrom && $yearFrom > 0 ? (int) $yearFrom : '' ?>"></div>
        <div class="col-md-2"><label class="form-label" for="annee_max">Année max.</label><input id="annee_max" class="form-control" name="annee_max" type="number" min="1950" value="<?= $yearTo && $yearTo > 0 ? (int) $yearTo : '' ?>"></div>
        <div class="col-md-1 d-flex align-items-end"><button class="btn btn-dark w-100" type="submit" aria-label="Filtrer">OK</button></div>
        <div class="col-md-3"><label class="form-label" for="prix_min">Prix min. (CDF)</label><input id="prix_min" class="form-control" name="prix_min" type="number" min="0" step="1" value="<?= $priceFrom !== false ? h((string) $priceFrom) : '' ?>"></div>
        <div class="col-md-3"><label class="form-label" for="prix_max">Prix max. (CDF)</label><input id="prix_max" class="form-control" name="prix_max" type="number" min="0" step="1" value="<?= $priceTo !== false ? h((string) $priceTo) : '' ?>"></div>
        <div class="col-md-3"><label class="form-label" for="tri">Trier par</label>
            <select id="tri" class="form-select" name="tri">
                <option value="recent" <?= $sort === 'recent' ? 'selected' : '' ?>>Plus récent</option>
                <option value="prix_asc" <?= $sort === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
                <option value="prix_desc" <?= $sort === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                <option value="annee_desc" <?= $sort === 'annee_desc' ? 'selected' : '' ?>>Année récente</option>
                <option value="kilometrage_asc" <?= $sort === 'kilometrage_asc' ? 'selected' : '' ?>>Faible kilométrage</option>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end"><a class="btn btn-outline-secondary w-100" href="<?= h(app_url('/catalogue.php')) ?>">Réinitialiser</a></div>
    </form>
    <div class="row g-4">
        <?php foreach ($vehicles as $vehicle): ?>
            <div class="col-md-6 col-lg-4"><article class="card vehicle-card">
                <img src="<?= h($vehicleImages[(int) $vehicle['id']][0]) ?>" class="card-img-top" alt="<?= h($vehicle['marque'] . ' ' . $vehicle['modele']) ?>">
                <div class="card-body d-flex flex-column"><h2 class="h5"><?= h($vehicle['marque'] . ' ' . $vehicle['modele']) ?></h2>
                    <p class="text-secondary"><?= (int) $vehicle['annee'] ?> · <?= number_format((int) $vehicle['kilometrage'], 0, ',', ' ') ?> km</p>
                    <p class="price mt-auto"><?= h(format_price($vehicle['prix'])) ?></p>
                    <a class="btn btn-outline-dark" href="<?= h(app_url('/vehicule.php?id=' . (int) $vehicle['id'])) ?>">Détails</a>
                </div>
            </article></div>
        <?php endforeach; ?>
        <?php if ($vehicles === []): ?><div class="col"><p class="alert alert-info">Aucun véhicule disponible ne correspond à ces filtres.</p></div><?php endif; ?>
    </div>
    <?php if ($totalPages > 1): ?>
        <nav class="mt-4" aria-label="Pagination du catalogue">
            <ul class="pagination justify-content-center">
                <?php
                $queryParams = $_GET;
                unset($queryParams['page']);
                for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++):
                    $queryParams['page'] = $pageNumber;
                    $pageUrl = app_url('/catalogue.php?' . http_build_query($queryParams));
                ?>
                    <li class="page-item <?= $pageNumber === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= h($pageUrl) ?>" <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
