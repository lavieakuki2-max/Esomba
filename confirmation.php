<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);
$orderId = filter_var($_SESSION['last_order_id'] ?? null, FILTER_VALIDATE_INT);
$paymentId = filter_var($_SESSION['last_payment_id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId || !$paymentId) {
    redirect('/mes_commandes.php');
}

$orderStatement = $pdo->prepare(
    'SELECT id, numero, total, statut, cree_le FROM commandes
     WHERE id = :id AND utilisateur_id = :user_id'
);
$orderStatement->execute(['id' => $orderId, 'user_id' => $user['id']]);
$order = $orderStatement->fetch();
if (!$order) {
    redirect('/mes_commandes.php');
}

$paymentStatement = $pdo->prepare(
    'SELECT p.*, c.numero FROM paiements p JOIN commandes c ON c.id = p.commande_id
     WHERE p.id = :payment_id AND p.commande_id = :order_id'
);
$paymentStatement->execute(['payment_id' => $paymentId, 'order_id' => $orderId]);
$payment = $paymentStatement->fetch();
if (!$payment) {
    redirect('/mes_commandes.php');
}

$detailsStatement = $pdo->prepare(
    'SELECT marque_snapshot, modele_snapshot, annee_snapshot, prix_unitaire
     FROM details_commandes WHERE commande_id = :order_id ORDER BY id'
);
$detailsStatement->execute(['order_id' => $orderId]);
$details = $detailsStatement->fetchAll();
unset($_SESSION['last_order_id'], $_SESSION['last_payment_id']);

$paymentStatus = match ($payment['statut_paiement']) {
    'valide' => 'Payé (simulation)',
    'en_attente' => 'En attente de vérification',
    'echoue' => 'Échoué',
    'rembourse' => 'Remboursé',
    default => 'Inconnu',
};
$pageTitle = 'Reçu de commande';
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space">
    <article class="card receipt mx-auto shadow-sm" id="receipt">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 border-bottom pb-3 mb-4">
                <div><p class="text-uppercase text-secondary mb-1">Reçu de commande</p><h1 class="h3 mb-0">Esomba Logistique</h1></div>
                <button class="btn btn-outline-secondary no-print" type="button" onclick="window.print()">Imprimer le reçu</button>
            </div>
            <p><strong>Référence commande :</strong> <?= h($order['numero']) ?><br>
                <strong>Date :</strong> <?= h(date('d/m/Y H:i', strtotime($order['cree_le']))) ?><br>
                <strong>Client :</strong> <?= h($user['prenom'] . ' ' . $user['nom']) ?></p>
            <h2 class="h5 mt-4">Véhicule(s)</h2>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Article</th><th class="text-end">Prix</th></tr></thead>
                <tbody><?php foreach ($details as $detail): ?>
                    <tr><td><?= h($detail['marque_snapshot'] . ' ' . $detail['modele_snapshot'] . ' (' . $detail['annee_snapshot'] . ')') ?></td>
                        <td class="text-end"><?= h(format_price($detail['prix_unitaire'])) ?></td></tr>
                <?php endforeach; ?></tbody>
                <tfoot><tr><th>Total de commande</th><th class="text-end"><?= h(format_price($order['total'])) ?></th></tr></tfoot>
            </table></div>
            <h2 class="h5 mt-4">Paiement</h2>
            <p><strong>Moyen :</strong> <?= h(payment_method_label($payment['methode_paiement'])) ?><br>
                <strong>Montant enregistré :</strong> <?= h(number_format((float) $payment['montant'], 2, ',', ' ') . ' ' . $payment['devise']) ?><br>
                <strong>Type :</strong> <?= $payment['type_paiement'] === 'acompte' ? 'Acompte de réservation (30 %)' : 'Paiement total' ?><br>
                <strong>Référence transaction :</strong> <code><?= h($payment['reference_transaction']) ?></code><br>
                <strong>Statut :</strong> <?= h($paymentStatus) ?></p>
            <p class="small text-secondary mb-0">Ce reçu concerne une démonstration académique. Il ne prouve pas un encaissement réel. Le solde d’un acompte reste payable auprès de l’agence.</p>
        </div>
    </article>
    <div class="text-center mt-4 no-print"><a class="btn btn-dark" href="<?= h(app_url('/mes_commandes.php')) ?>">Mes commandes</a></div>
</section>
<style media="print">
    body { background: #fff; }
    nav, footer, .no-print { display: none !important; }
    .receipt { box-shadow: none !important; border: 0; }
</style>
<?php require __DIR__ . '/includes/footer.php'; ?>
