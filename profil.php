<?php
require_once __DIR__ . '/config/bootstrap.php';
$user = require_login($pdo);
$errors = [];
$profileValues = [
    'nom' => $user['nom'],
    'prenom' => $user['prenom'],
    'telephone' => $user['telephone'] ?? '',
    'adresse' => $user['adresse'] ?? '',
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (array_keys($profileValues) as $key) {
        $profileValues[$key] = isset($_POST[$key]) && is_scalar($_POST[$key])
            ? trim((string) $_POST[$key])
            : '';
    }
    $nom = $profileValues['nom'];
    $prenom = $profileValues['prenom'];
    $telephone = $profileValues['telephone'];
    $adresse = $profileValues['adresse'];
    if ($nom === '' || mb_strlen($nom) > 80) $errors[] = 'Le nom est obligatoire (80 caractères maximum).';
    if ($prenom === '' || mb_strlen($prenom) > 80) $errors[] = 'Le prénom est obligatoire (80 caractères maximum).';
    if ($telephone !== '' && !preg_match('/^[0-9+().\-\s]{6,30}$/', $telephone)) $errors[] = 'Numéro de téléphone invalide.';
    if (mb_strlen($adresse) > 255) $errors[] = 'L’adresse ne peut dépasser 255 caractères.';
    if (!$errors) {
        $statement = $pdo->prepare('UPDATE utilisateurs SET nom = :nom, prenom = :prenom, telephone = :telephone, adresse = :adresse WHERE id = :id');
        $statement->execute(['nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone ?: null, 'adresse' => $adresse ?: null, 'id' => $user['id']]);
        set_flash('success', 'Vos informations ont été mises à jour.');
        redirect('/profil.php');
    }
}
$pageTitle = 'Mon profil';
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space"><div class="row justify-content-center"><div class="col-lg-7">
    <h1 class="h2 mb-4">Mon profil</h1>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="card card-body shadow-sm"><?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="prenom">Prénom</label><input class="form-control" id="prenom" name="prenom" required maxlength="80" value="<?= h($profileValues['prenom']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" name="nom" required maxlength="80" value="<?= h($profileValues['nom']) ?>"></div>
            <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" value="<?= h($user['email']) ?>" disabled></div>
            <div class="col-md-6"><label class="form-label" for="telephone">Téléphone</label><input class="form-control" id="telephone" name="telephone" maxlength="30" value="<?= h($profileValues['telephone']) ?>"></div>
            <div class="col-12"><label class="form-label" for="adresse">Adresse</label><input class="form-control" id="adresse" name="adresse" maxlength="255" value="<?= h($profileValues['adresse']) ?>"></div>
            <div class="col-12"><button class="btn btn-warning">Enregistrer</button></div>
        </div>
    </form>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
