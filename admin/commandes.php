<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $paymentId = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT);
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if (!$paymentId || !in_array($action, ['validate', 'fail'], true)) {
        set_flash('danger', 'Action de paiement invalide.');
        redirect('/admin/commandes.php');
    }

    try {
        $pdo->beginTransaction();
        $findPayment = $pdo->prepare(
            'SELECT p.id, p.commande_id, p.statut_paiement, c.total
             FROM paiements p JOIN commandes c ON c.id = p.commande_id
             WHERE p.id = :id FOR UPDATE'
        );
        $findPayment->execute(['id' => $paymentId]);
        $payment = $findPayment->fetch();
        if (!$payment || $payment['statut_paiement'] !== 'en_attente') {
            throw new DomainException('Ce paiement n’existe plus ou a déjà été traité.');
        }

        $newStatus = $action === 'validate' ? 'valide' : 'echoue';
        $updatePayment = $pdo->prepare(
            'UPDATE paiements SET statut_paiement = :status, date_paiement = :paid_at WHERE id = :id'
        );
        $updatePayment->execute([
            'status' => $newStatus,
            'paid_at' => $newStatus === 'valide' ? date('Y-m-d H:i:s') : null,
            'id' => $paymentId,
        ]);

        $totals = $pdo->prepare(
            "SELECT COALESCE(SUM(montant_cdf), 0) AS paid_cdf,
                    SUM(statut_paiement = 'en_attente') AS pending_count
             FROM paiements WHERE commande_id = :order_id AND statut_paiement IN ('valide', 'en_attente')"
        );
        $totals->execute(['order_id' => $payment['commande_id']]);
        $paymentTotals = $totals->fetch();
        if ((float) $paymentTotals['paid_cdf'] >= (float) $payment['total']) {
            $markSold = $pdo->prepare(
                "UPDATE vehicules v JOIN details_commandes d ON d.vehicule_id = v.id
                 SET v.statut = 'vendu', v.reserve_expires_at = NULL
                 WHERE d.commande_id = :order_id AND v.statut = 'reserve'"
            );
            $markSold->execute(['order_id' => $payment['commande_id']]);
        } elseif ($newStatus === 'echoue' && (int) $paymentTotals['pending_count'] === 0
            && (float) $paymentTotals['paid_cdf'] === 0.0) {
            $releaseVehicles = $pdo->prepare(
                "UPDATE vehicules v JOIN details_commandes d ON d.vehicule_id = v.id
                 SET v.statut = 'disponible', v.reserve_expires_at = NULL
                 WHERE d.commande_id = :order_id AND v.statut = 'reserve'"
            );
            $releaseVehicles->execute(['order_id' => $payment['commande_id']]);
        }

        $pdo->commit();
        set_flash('success', $action === 'validate' ? 'Paiement vérifié et validé.' : 'Paiement marqué comme échoué.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Admin payment update failed: ' . $exception->getMessage());
        set_flash('danger', 'Impossible de mettre à jour le paiement.');
    }
    redirect('/admin/commandes.php');
}

$orderStatement = $pdo->query(
    'SELECT c.id, c.numero, c.total, c.statut, c.cree_le, u.prenom, u.nom, u.email,
            d.marque_snapshot, d.modele_snapshot, d.annee_snapshot, d.prix_unitaire
     FROM commandes c JOIN utilisateurs u ON u.id = c.utilisateur_id
     LEFT JOIN details_commandes d ON d.commande_id = c.id
     ORDER BY c.cree_le DESC, d.id'
);
$orders = [];
foreach ($orderStatement->fetchAll() as $row) {
    $orders[$row['id']]['numero'] = $row['numero'];
    $orders[$row['id']]['total'] = $row['total'];
    $orders[$row['id']]['statut'] = $row['statut'];
    $orders[$row['id']]['cree_le'] = $row['cree_le'];
    $orders[$row['id']]['client'] = $row['prenom'] . ' ' . $row['nom'] . ' — ' . $row['email'];
    if ($row['marque_snapshot'] !== null) {
        $orders[$row['id']]['items'][] = $row;
    }
}
$paymentStatement = $pdo->query(
    'SELECT id, commande_id, methode_paiement, operateur_ou_banque, reference_transaction,
            reference_externe, montant, devise, montant_cdf, type_paiement, numero_payeur,
            statut_paiement, date_paiement
     FROM paiements ORDER BY cree_le DESC'
);
foreach ($paymentStatement->fetchAll() as $payment) {
    $orders[$payment['commande_id']]['payments'][] = $payment;
}
$paymentStatusLabels = [
    'valide' => 'Payé / vérifié',
    'en_attente' => 'En attente de vérification',
    'echoue' => 'Échoué',
    'rembourse' => 'Remboursé',
];
$pageTitle = 'Suivi des commandes';
require __DIR__ . '/../includes/header.php';
?>
<section class="container section-space">
    <h1 class="h2 mb-4">Commandes clients et paiements</h1>
    <?php if (!$orders): ?><div class="alert alert-info">Aucune commande enregistrée.</div><?php endif; ?>
    <?php foreach ($orders as $order): ?>
        <article class="card shadow-sm mb-3"><div class="card-body">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <h2 class="h5"><?= h($order['numero']) ?></h2>
                <span><?= h(date('d/m/Y H:i', strtotime($order['cree_le']))) ?> · <?= h(ucfirst($order['statut'])) ?></span>
            </div>
            <p class="text-secondary"><?= h($order['client']) ?></p>
            <ul><?php foreach ($order['items'] ?? [] as $item): ?>
                <li><?= h($item['marque_snapshot'] . ' ' . $item['modele_snapshot'] . ' (' . $item['annee_snapshot'] . ')') ?> — <?= h(format_price($item['prix_unitaire'])) ?></li>
            <?php endforeach; ?></ul>
            <strong>Total : <?= h(format_price($order['total'])) ?></strong>
            <?php foreach ($order['payments'] ?? [] as $payment): ?>
                <hr>
                <p class="mb-1"><strong><?= h(payment_method_label($payment['methode_paiement'])) ?></strong>
                    · <?= h(number_format((float) $payment['montant'], 2, ',', ' ') . ' ' . $payment['devise']) ?>
                    · <?= h($paymentStatusLabels[$payment['statut_paiement']] ?? 'Inconnu') ?>
                    <?= $payment['type_paiement'] === 'acompte' ? ' · acompte' : '' ?>
                </p>
                <p class="small text-secondary mb-2">
                    Réf. Esomba : <?= h($payment['reference_transaction']) ?>
                    · <?= h($payment['operateur_ou_banque']) ?>
                    <?= $payment['numero_payeur'] ? ' · ' . h($payment['numero_payeur']) : '' ?>
                    <?= $payment['reference_externe'] ? ' · Bordereau : ' . h($payment['reference_externe']) : '' ?>
                </p>
                <?php if ($payment['statut_paiement'] === 'en_attente'): ?>
                    <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                        <input type="hidden" name="action" value="validate">
                        <button class="btn btn-sm btn-success" type="submit">Confirmer après vérification</button>
                    </form>
                    <form method="post" class="d-inline" onsubmit="return confirm('Marquer ce paiement comme échoué ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                        <input type="hidden" name="action" value="fail">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Refuser / échoué</button>
                    </form>
                <?php endif; ?>
            <?php endforeach; ?>
        </div></article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
