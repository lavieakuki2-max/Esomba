<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin($pdo);

$stats = [
    'vehicles_available' => (int) $pdo->query("SELECT COUNT(*) FROM vehicules WHERE statut='disponible'")->fetchColumn(),
    'vehicles_reserved' => (int) $pdo->query("SELECT COUNT(*) FROM vehicules WHERE statut='reserve'")->fetchColumn(),
    'vehicles_sold' => (int) $pdo->query("SELECT COUNT(*) FROM vehicules WHERE statut='vendu'")->fetchColumn(),
    'users' => (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn(),
    'active_users' => (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE actif=1")->fetchColumn(),
    'orders' => (int) $pdo->query("SELECT COUNT(*) FROM commandes")->fetchColumn(),
    'pending_payments' => (int) $pdo->query("SELECT COUNT(*) FROM paiements WHERE statut_paiement='en_attente'")->fetchColumn(),
    'revenue' => (float) $pdo->query("SELECT COALESCE(SUM(montant_cdf), 0) FROM paiements WHERE statut_paiement='valide'")->fetchColumn(),
];
$recentOrders = $pdo->query(
    'SELECT c.id, c.numero, c.total, c.statut, c.cree_le, u.prenom, u.nom
     FROM commandes c JOIN utilisateurs u ON u.id=c.utilisateur_id
     ORDER BY c.cree_le DESC LIMIT 5'
)->fetchAll();
$pageTitle = 'Administration';
require __DIR__ . '/../includes/header.php';
?>
<section class="container section-space">
    <div class="admin-page-heading">
        <div>
            <p class="section-kicker mb-2">Espace sécurisé</p>
            <h1>Tableau de bord</h1>
            <p>Vue d’ensemble de l’activité et des opérations à traiter.</p>
        </div>
        <a class="btn btn-warning" href="<?= h(app_url('/admin/vehicules.php')) ?>">Ajouter un véhicule</a>
    </div>

    <div class="admin-stat-grid">
        <article class="admin-stat-card">
            <div class="admin-stat-icon">V</div>
            <div><span>Véhicules disponibles</span><strong><?= $stats['vehicles_available'] ?></strong></div>
        </article>
        <article class="admin-stat-card">
            <div class="admin-stat-icon reserve">R</div>
            <div><span>Réservés</span><strong><?= $stats['vehicles_reserved'] ?></strong></div>
        </article>
        <article class="admin-stat-card">
            <div class="admin-stat-icon sold">S</div>
            <div><span>Vendus</span><strong><?= $stats['vehicles_sold'] ?></strong></div>
        </article>
        <article class="admin-stat-card">
            <div class="admin-stat-icon users">U</div>
            <div><span>Utilisateurs actifs</span><strong><?= $stats['active_users'] ?></strong></div>
        </article>
        <article class="admin-stat-card">
            <div class="admin-stat-icon orders">C</div>
            <div><span>Commandes</span><strong><?= $stats['orders'] ?></strong></div>
        </article>
        <article class="admin-stat-card">
            <div class="admin-stat-icon pending">P</div>
            <div><span>Paiements en attente</span><strong><?= $stats['pending_payments'] ?></strong></div>
        </article>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <section class="admin-panel">
                <div class="admin-panel-heading">
                    <div><span class="section-kicker">Activité récente</span><h2>Dernières commandes</h2></div>
                    <a class="admin-link" href="<?= h(app_url('/admin/commandes.php')) ?>">Voir tout</a>
                </div>
                <?php if (!$recentOrders): ?>
                    <div class="admin-empty">Aucune commande enregistrée pour le moment.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table admin-table mb-0">
                            <thead><tr><th>Commande</th><th>Client</th><th>Montant</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($recentOrders as $order):
                                $statusClass = match ($order['statut']) {
                                    'payee', 'livree' => 'success',
                                    'annulee' => 'danger',
                                    default => 'warning',
                                };
                            ?>
                                <tr>
                                    <td><strong><?= h($order['numero']) ?></strong><small><?= h(date('d/m/Y H:i', strtotime($order['cree_le']))) ?></small></td>
                                    <td><?= h(trim($order['prenom'] . ' ' . $order['nom'])) ?></td>
                                    <td><strong><?= h(format_price($order['total'])) ?></strong></td>
                                    <td><span class="status-badge <?= $statusClass ?>"><?= h(ucfirst($order['statut'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-lg-4">
            <aside class="admin-revenue">
                <span>Montant encaissé</span>
                <strong><?= h(format_price($stats['revenue'])) ?></strong>
                <small>Paiements vérifiés</small>
            </aside>
            <section class="admin-panel mt-4">
                <div class="admin-panel-heading"><div><span class="section-kicker">Raccourcis</span><h2>Actions rapides</h2></div></div>
                <div class="admin-actions">
                    <a href="<?= h(app_url('/admin/vehicules.php')) ?>"><span>Gérer les véhicules</span><b>→</b></a>
                    <a href="<?= h(app_url('/admin/commandes.php')) ?>"><span>Voir les paiements</span><b>→</b></a>
                    <a href="<?= h(app_url('/admin/utilisateurs.php')) ?>"><span>Gérer les utilisateurs</span><b>→</b></a>
                    <a href="<?= h(app_url('/admin/marques.php')) ?>"><span>Gérer les marques</span><b>→</b></a>
                </div>
            </section>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
