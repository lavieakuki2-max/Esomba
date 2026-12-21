<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);
$orderId = filter_var($_SESSION['last_order_id'] ?? null, FILTER_VALIDATE_INT);
$paymentId = filter_var($_SESSION['last_payment_id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId || !$paymentId) {
    redirect('/mes_commandes.php');
}

$statement = $pdo->prepare(
    'SELECT c.numero, p.reference_transaction, p.methode_paiement, p.statut_paiement,
            p.montant, p.devise, p.type_paiement
     FROM commandes c JOIN paiements p ON p.commande_id = c.id
     WHERE c.id = :order_id AND c.utilisateur_id = :user_id AND p.id = :payment_id'
);
$statement->execute(['order_id' => $orderId, 'user_id' => $user['id'], 'payment_id' => $paymentId]);
$payment = $statement->fetch();
if (!$payment) {
    redirect('/mes_commandes.php');
}

$pageTitle = 'Traitement du paiement';
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space">
    <div class="row justify-content-center"><div class="col-lg-7">
        <p class="badge text-bg-warning">Simulation académique — aucun débit réel</p>
        <?php if ($payment['statut_paiement'] === 'valide'): ?>
            <h1 class="h2">Simulation d’autorisation réussie</h1>
            <p>Le paiement de démonstration a été enregistré. Cette confirmation n’est pas une preuve d’encaissement auprès d’un opérateur ou d’une banque.</p>
        <?php else: ?>
            <h1 class="h2">Paiement en attente de vérification</h1>
            <p>L’Agence doit confirmer le virement ou le règlement à la livraison avant de finaliser la vente.</p>
        <?php endif; ?>
        <dl class="row card card-body">
            <dt class="col-sm-5">Commande</dt><dd class="col-sm-7"><?= h($payment['numero']) ?></dd>
            <dt class="col-sm-5">Moyen de paiement</dt><dd class="col-sm-7"><?= h(payment_method_label($payment['methode_paiement'])) ?></dd>
            <dt class="col-sm-5">Montant enregistré</dt><dd class="col-sm-7"><?= h(number_format((float) $payment['montant'], 2, ',', ' ') . ' ' . $payment['devise']) ?></dd>
            <dt class="col-sm-5">Type</dt><dd class="col-sm-7"><?= $payment['type_paiement'] === 'acompte' ? 'Acompte de 30 %' : 'Paiement total' ?></dd>
            <dt class="col-sm-5">Référence paiement</dt><dd class="col-sm-7"><code><?= h($payment['reference_transaction']) ?></code></dd>
            <dt class="col-sm-5">Statut</dt><dd class="col-sm-7"><?= h(ucfirst(str_replace('_', ' ', $payment['statut_paiement']))) ?></dd>
        </dl>
        <a class="btn btn-warning" href="<?= h(app_url('/confirmation.php')) ?>">Afficher le reçu</a>
    </div></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
