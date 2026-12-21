<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);
$statement = $pdo->prepare(
    'SELECT c.id, c.numero, c.total, c.statut, c.cree_le,
            d.marque_snapshot, d.modele_snapshot, d.annee_snapshot, d.prix_unitaire
     FROM commandes c LEFT JOIN details_commandes d ON d.commande_id = c.id
     WHERE c.utilisateur_id = :user_id ORDER BY c.cree_le DESC, d.id'
);
$statement->execute(['user_id' => $user['id']]);
$rows = $statement->fetchAll();
$paymentStatement = $pdo->prepare(
    'SELECT p.commande_id, p.methode_paiement, p.reference_transaction, p.montant,
            p.devise, p.montant_cdf, p.type_paiement, p.statut_paiement, p.date_paiement
     FROM paiements p JOIN commandes c ON c.id = p.commande_id
     WHERE c.utilisateur_id = :user_id ORDER BY p.cree_le'
);
$paymentStatement->execute(['user_id' => $user['id']]);
$orders = [];
foreach ($rows as $row) {
    $orders[$row['id']]['numero'] = $row['numero'];
    $orders[$row['id']]['total'] = $row['total'];
    $orders[$row['id']]['statut'] = $row['statut'];
    $orders[$row['id']]['cree_le'] = $row['cree_le'];
    if ($row['marque_snapshot'] !== null) $orders[$row['id']]['items'][] = $row;
}
foreach ($paymentStatement->fetchAll() as $payment) {
    $orders[$payment['commande_id']]['payments'][] = $payment;
}
$paymentStatusLabels = [
    'valide' => 'Payé (simulation)',
    'en_attente' => 'En attente de vérification bancaire / agence',
    'echoue' => 'Échoué',
    'rembourse' => 'Remboursé',
];
$pageTitle = 'Mes commandes';
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space">
    <h1 class="h2 mb-4">Mes commandes</h1>
    <?php if (!$orders): ?><div class="alert alert-info">Vous n’avez pas encore passé de commande.</div><?php endif; ?>
    <?php foreach ($orders as $order): ?>
        <article class="card mb-3 shadow-sm"><div class="card-body">
            <div class="d-flex flex-wrap justify-content-between gap-2"><h2 class="h5"><?= h($order['numero']) ?></h2><span><?= h(date('d/m/Y H:i', strtotime($order['cree_le']))) ?> · <?= h(ucfirst($order['statut'])) ?></span></div>
            <ul class="mb-2"><?php foreach ($order['items'] ?? [] as $item): ?><li><?= h($item['marque_snapshot'] . ' ' . $item['modele_snapshot'] . ' (' . $item['annee_snapshot'] . ')') ?> — <?= h(format_price($item['prix_unitaire'])) ?></li><?php endforeach; ?></ul>
            <strong>Total : <?= h(format_price($order['total'])) ?></strong>
            <?php foreach ($order['payments'] ?? [] as $payment): ?>
                <hr><p class="mb-1"><strong>Paiement :</strong> <?= h(payment_method_label($payment['methode_paiement'])) ?>
                    · <?= h(number_format((float) $payment['montant'], 2, ',', ' ') . ' ' . $payment['devise']) ?>
                    · <?= h($paymentStatusLabels[$payment['statut_paiement']] ?? 'Inconnu') ?></p>
                <p class="small text-secondary mb-0">Référence <?= h($payment['reference_transaction']) ?><?= $payment['type_paiement'] === 'acompte' ? ' · acompte de 30 %, solde à régler à l’agence' : '' ?></p>
            <?php endforeach; ?>
        </div></article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
