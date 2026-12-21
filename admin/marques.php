<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin($pdo);

$errors = [];
$formName = '';
$formId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';

    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            try {
                $delete = $pdo->prepare('DELETE FROM marques WHERE id = :id');
                $delete->execute(['id' => $id]);
                set_flash('success', 'La marque a été supprimée.');
            } catch (PDOException $exception) {
                set_flash('danger', 'Cette marque ne peut pas être supprimée car elle possède des véhicules.');
            }
        }
        redirect('/admin/marques.php');
    }

    $formId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $formName = is_string($_POST['nom'] ?? null) ? trim($_POST['nom']) : '';
    if ($formName === '' || mb_strlen($formName) > 100) {
        $errors[] = 'Le nom de la marque est obligatoire (100 caractères maximum).';
    }
    if (!$errors) {
        try {
            if ($formId) {
                $statement = $pdo->prepare('UPDATE marques SET nom = :nom WHERE id = :id');
                $statement->execute(['nom' => $formName, 'id' => $formId]);
                set_flash('success', 'La marque a été modifiée.');
            } else {
                $statement = $pdo->prepare('INSERT INTO marques (nom) VALUES (:nom)');
                $statement->execute(['nom' => $formName]);
                set_flash('success', 'La marque a été ajoutée.');
            }
            redirect('/admin/marques.php');
        } catch (PDOException $exception) {
            $errors[] = 'Cette marque existe déjà ou ne peut pas être enregistrée.';
        }
    }
}

if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId) {
        $statement = $pdo->prepare('SELECT id, nom FROM marques WHERE id = :id');
        $statement->execute(['id' => $editId]);
        $brand = $statement->fetch();
        if ($brand) {
            $formId = (int) $brand['id'];
            $formName = $brand['nom'];
        }
    }
}

$brands = $pdo->query(
    'SELECT m.id, m.nom, COUNT(v.id) AS vehicle_count
     FROM marques m LEFT JOIN vehicules v ON v.marque_id = m.id
     GROUP BY m.id, m.nom ORDER BY m.nom'
)->fetchAll();
$pageTitle = 'Gestion des marques';
require __DIR__ . '/../includes/header.php';
?>
<section class="container section-space">
    <h1 class="h2 mb-4">Gestion des marques</h1>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
    <form method="post" class="card card-body shadow-sm mb-4">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $formId ? (int) $formId : '' ?>">
        <div class="row g-3 align-items-end">
            <div class="col-md-8">
                <label class="form-label" for="nom">Nom de la marque</label>
                <input class="form-control" id="nom" name="nom" maxlength="100" required value="<?= h($formName) ?>">
            </div>
            <div class="col-md-4">
                <button class="btn btn-warning w-100" type="submit"><?= $formId ? 'Modifier' : 'Ajouter' ?></button>
            </div>
        </div>
    </form>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table mb-0">
            <thead><tr><th>Marque</th><th>Véhicules</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($brands as $brand): ?>
                <tr>
                    <td><?= h($brand['nom']) ?></td>
                    <td><?= (int) $brand['vehicle_count'] ?></td>
                    <td class="text-nowrap">
                        <a class="btn btn-sm btn-outline-dark" href="<?= h(app_url('/admin/marques.php?edit=' . (int) $brand['id'])) ?>">Modifier</a>
                        <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette marque ?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $brand['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
