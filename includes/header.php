<?php
$pageTitle = $pageTitle ?? 'Esomba Logistique';
$loggedInUser = current_user($pdo);
$flashMessage = take_flash();
$cartCount = is_array($_SESSION['cart'] ?? null) ? count($_SESSION['cart']) : 0;
$requestPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$isAdminArea = str_contains($requestPath, '/admin/');
$stylesheetPath = __DIR__ . '/../assets/css/style.css';
$stylesheetVersion = is_file($stylesheetPath) ? (string) filemtime($stylesheetPath) : '1';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Vente de véhicules sélectionnés par Esomba Logistique.">
    <title><?= h($pageTitle) ?> | Esomba Logistique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= h(app_url('/assets/css/style.css?v=' . $stylesheetVersion)) ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold" href="<?= h(app_url('/index.php')) ?>">
            <span class="brand-mark">EL</span>
            <span>Esomba <span class="text-warning">Logistique</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="<?= h(app_url('/index.php')) ?>">Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= h(app_url('/catalogue.php')) ?>">Véhicules</a></li>
                <li class="nav-item">
                    <a class="nav-link cart-link" href="<?= h(app_url('/panier.php')) ?>">
                        Panier
                        <?php if ($cartCount > 0): ?><span class="cart-count"><?= $cartCount ?></span><?php endif; ?>
                    </a>
                </li>
                <?php if ($loggedInUser): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= h(app_url('/profil.php')) ?>">Mon compte</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= h(app_url('/mes_commandes.php')) ?>">Commandes</a></li>
                    <?php if ($loggedInUser['role'] === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= h(app_url('/admin/index.php')) ?>">Administration</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <form method="post" action="<?= h(app_url('/deconnexion.php')) ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <button class="nav-link btn btn-link" type="submit">Déconnexion</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= h(app_url('/connexion.php')) ?>">Connexion</a></li>
                    <li class="nav-item"><a class="btn btn-warning btn-sm ms-lg-2" href="<?= h(app_url('/inscription.php')) ?>">Créer un compte</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<?php if ($isAdminArea && $loggedInUser && $loggedInUser['role'] === 'admin'): ?>
<nav class="admin-subnav" aria-label="Navigation administration">
    <div class="container">
        <a class="<?= basename($requestPath) === 'index.php' ? 'active' : '' ?>" href="<?= h(app_url('/admin/index.php')) ?>">Tableau de bord</a>
        <a class="<?= basename($requestPath) === 'vehicules.php' ? 'active' : '' ?>" href="<?= h(app_url('/admin/vehicules.php')) ?>">Véhicules</a>
        <a class="<?= basename($requestPath) === 'marques.php' ? 'active' : '' ?>" href="<?= h(app_url('/admin/marques.php')) ?>">Marques</a>
        <a class="<?= basename($requestPath) === 'commandes.php' ? 'active' : '' ?>" href="<?= h(app_url('/admin/commandes.php')) ?>">Commandes</a>
        <a class="<?= basename($requestPath) === 'utilisateurs.php' ? 'active' : '' ?>" href="<?= h(app_url('/admin/utilisateurs.php')) ?>">Utilisateurs</a>
    </div>
</nav>
<?php endif; ?>
<main>
    <div class="container pt-3">
        <?php if ($flashMessage): ?>
            <div class="alert alert-<?= h($flashMessage['type']) ?> alert-dismissible fade show" role="alert">
                <?= h($flashMessage['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        <?php endif; ?>
    </div>
