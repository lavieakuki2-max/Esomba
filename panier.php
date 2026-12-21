<?php
require_once __DIR__ . '/config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = filter_var($_POST['vehicule_id'] ?? null, FILTER_VALIDATE_INT);
    if ($action === 'remove' && $id) {
        unset($_SESSION['cart'][$id]);
        set_flash('success', 'Véhicule retiré du panier.');
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
        set_flash('success', 'Panier vidé.');
    } elseif ($action === 'add' && $id) {
        $statement = $pdo->prepare("SELECT id FROM vehicules WHERE id = :id AND statut = 'disponible'");
        $statement->execute(['id' => $id]);
        if ($statement->fetch()) {
            $_SESSION['cart'] ??= [];
            $_SESSION['cart'][$id] = 1;
            set_flash('success', 'Véhicule ajouté au panier.');
        } else {
            set_flash('warning', 'Ce véhicule n’est plus disponible.');
        }
    }
    redirect('/panier.php');
}

$pageTitle = 'Mon panier';
$items = cart_items($pdo);
$total = cart_total($items);
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space">
    <h1 class="h2 mb-4">Votre panier</h1>
    <?php if ($items === []): ?>
        <div class="alert alert-info">Votre panier est vide. <a href="<?= h(app_url('/catalogue.php')) ?>">Parcourir le catalogue</a>.</div>
    <?php else: ?>
        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table mb-0">
                <thead><tr><th>Véhicule</th><th>Prix</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr><td><?= h($item['marque'] . ' ' . $item['modele'] . ' (' . $item['annee'] . ')') ?></td>
                        <td><?= h(format_price($item['prix'])) ?></td><td class="text-end">
                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="vehicule_id" value="<?= (int) $item['id'] ?>">
                                <button class="btn btn-outline-danger btn-sm" type="submit">Retirer</button>
                            </form>
                        </td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mt-4">
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-outline-secondary" type="submit">Vider le panier</button></form>
            <div class="text-sm-end"><p class="fs-5 mb-2"><strong>Total : <?= h(format_price($total)) ?></strong></p><a class="btn btn-warning" href="<?= h(app_url('/commander.php')) ?>">Continuer vers la commande</a></div>
        </div>
        <p class="text-secondary small mt-3">Chaque véhicule est un article unique; les quantités multiples ne s’appliquent pas.</p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
