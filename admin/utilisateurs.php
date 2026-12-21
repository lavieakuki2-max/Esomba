<?php
require_once __DIR__ . '/../config/bootstrap.php';
$admin = require_admin($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    if (!$id || $id === (int) $admin['id']) {
        set_flash('danger', 'Action invalide ou interdite sur votre propre compte.');
        redirect('/admin/utilisateurs.php');
    }
    $target = $pdo->prepare('SELECT id, role, actif FROM utilisateurs WHERE id = :id');
    $target->execute(['id' => $id]);
    $account = $target->fetch();
    if (!$account) {
        set_flash('warning', 'Compte introuvable.');
        redirect('/admin/utilisateurs.php');
    }
    if ($action === 'toggle') {
        if ($account['role'] === 'admin' && (bool) $account['actif']) {
            $count = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='admin' AND actif=1")->fetchColumn();
            if ((int) $count <= 1) {
                set_flash('danger', 'Impossible de désactiver le dernier administrateur actif.');
                redirect('/admin/utilisateurs.php');
            }
        }
        $update = $pdo->prepare('UPDATE utilisateurs SET actif = :active WHERE id = :id');
        $update->execute(['active' => (int) !(bool) $account['actif'], 'id' => $id]);
        set_flash('success', 'Statut du compte modifié.');
    } elseif ($action === 'role' && in_array($_POST['role'] ?? '', ['client', 'admin'], true)) {
        if ($account['role'] === 'admin' && $_POST['role'] === 'client' && (bool) $account['actif']) {
            $count = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='admin' AND actif=1")->fetchColumn();
            if ((int) $count <= 1) {
                set_flash('danger', 'Impossible de retirer le rôle au dernier administrateur actif.');
                redirect('/admin/utilisateurs.php');
            }
        }
        $update = $pdo->prepare('UPDATE utilisateurs SET role = :role WHERE id = :id');
        $update->execute(['role' => $_POST['role'], 'id' => $id]);
        set_flash('success', 'Rôle mis à jour.');
    } elseif ($action === 'delete') {
        $adminCount = null;
        if ($account['role'] === 'admin' && (bool) $account['actif']) {
            $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role='admin' AND actif=1")->fetchColumn();
        }
        $count = $pdo->prepare('SELECT COUNT(*) FROM commandes WHERE utilisateur_id = :id');
        $count->execute(['id' => $id]);
        if ($adminCount !== null && $adminCount <= 1) {
            set_flash('danger', 'Impossible de supprimer le dernier administrateur actif.');
        } elseif ((int) $count->fetchColumn() > 0) {
            set_flash('danger', 'Ce compte possède un historique de commandes et ne peut pas être supprimé. Désactivez-le plutôt.');
        } else {
            $delete = $pdo->prepare('DELETE FROM utilisateurs WHERE id = :id');
            $delete->execute(['id' => $id]);
            set_flash('success', 'Compte supprimé.');
        }
    }
    redirect('/admin/utilisateurs.php');
}

$users = $pdo->query('SELECT id, nom, prenom, email, role, actif, cree_le FROM utilisateurs ORDER BY cree_le DESC')->fetchAll();
$pageTitle = 'Gestion des utilisateurs';
require __DIR__ . '/../includes/header.php';
?>
<section class="container section-space"><h1 class="h2 mb-4">Gestion des utilisateurs</h1>
    <div class="table-responsive bg-white rounded shadow-sm"><table class="table mb-0"><thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Compte</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($users as $account): ?><tr><td><?= h($account['prenom'] . ' ' . $account['nom']) ?></td><td><?= h($account['email']) ?></td><td><?= h($account['role']) ?></td><td><?= $account['actif'] ? 'Actif' : 'Désactivé' ?></td><td class="text-nowrap">
        <?php if ((int) $account['id'] !== (int) $admin['id']): ?>
            <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $account['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-outline-secondary"><?= $account['actif'] ? 'Désactiver' : 'Activer' ?></button></form>
            <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $account['id'] ?>"><input type="hidden" name="action" value="role"><input type="hidden" name="role" value="<?= $account['role'] === 'admin' ? 'client' : 'admin' ?>"><button class="btn btn-sm btn-outline-dark"><?= $account['role'] === 'admin' ? 'Rendre client' : 'Promouvoir admin' ?></button></form>
            <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce compte ?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $account['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
        <?php else: ?><span class="text-secondary">Compte courant</span><?php endif; ?>
    </td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
