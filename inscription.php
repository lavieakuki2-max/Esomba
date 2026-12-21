<?php
require_once __DIR__ . '/config/bootstrap.php';

if (current_user($pdo)) {
    redirect('/profil.php');
}
$errors = [];
$values = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($values as $key => $_) {
        $values[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }
    $password = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
    if ($values['nom'] === '' || mb_strlen($values['nom']) > 80) $errors[] = 'Le nom est obligatoire (80 caractères maximum).';
    if ($values['prenom'] === '' || mb_strlen($values['prenom']) > 80) $errors[] = 'Le prénom est obligatoire (80 caractères maximum).';
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 190) $errors[] = 'Adresse e-mail invalide.';
    if ($values['telephone'] !== '' && !preg_match('/^[0-9+().\-\s]{6,30}$/', $values['telephone'])) $errors[] = 'Numéro de téléphone invalide.';
    if (strlen($password) < 10 || strlen($password) > 200) $errors[] = 'Le mot de passe doit contenir au moins 10 caractères.';
    if ($errors === []) {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone)
                 VALUES (:nom, :prenom, :email, :password, :telephone)'
            );
            $statement->execute([
                'nom' => $values['nom'],
                'prenom' => $values['prenom'],
                'email' => mb_strtolower($values['email']),
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'telephone' => $values['telephone'] ?: null,
            ]);
            set_flash('success', 'Votre compte est créé. Vous pouvez maintenant vous connecter.');
            redirect('/connexion.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Cette adresse e-mail est déjà associée à un compte.';
            } else {
                throw $exception;
            }
        }
    }
}
$pageTitle = 'Inscription';
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space"><div class="row justify-content-center"><div class="col-lg-7">
    <p class="section-kicker mb-2">Votre espace client</p>
    <h1 class="h2 mb-4">Créer votre compte</h1>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="auth-card card card-body">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="prenom">Prénom</label><input class="form-control" id="prenom" name="prenom" maxlength="80" required value="<?= h($values['prenom']) ?>"></div>
            <div class="col-md-6"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" name="nom" maxlength="80" required value="<?= h($values['nom']) ?>"></div>
            <div class="col-12"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" name="email" type="email" maxlength="190" required value="<?= h($values['email']) ?>"></div>
            <div class="col-12"><label class="form-label" for="telephone">Téléphone (facultatif)</label><input class="form-control" id="telephone" name="telephone" maxlength="30" value="<?= h($values['telephone']) ?>"></div>
            <div class="col-12"><label class="form-label" for="mot_de_passe">Mot de passe</label><input class="form-control" id="mot_de_passe" name="mot_de_passe" type="password" minlength="10" maxlength="200" required></div>
            <div class="col-12"><button class="btn btn-warning" type="submit">Créer mon compte</button></div>
        </div>
    </form>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
