<?php
require_once __DIR__ . '/config/bootstrap.php';

if (current_user($pdo)) redirect('/profil.php');
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $rawEmail = $_POST['email'] ?? '';
    $rawPassword = $_POST['mot_de_passe'] ?? '';
    $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';
    $password = is_string($rawPassword) ? $rawPassword : '';
    if (filter_var($email, FILTER_VALIDATE_EMAIL) && $password !== '') {
        $statement = $pdo->prepare('SELECT id, mot_de_passe, actif FROM utilisateurs WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        $account = $statement->fetch();
        if ($account && (bool) $account['actif'] && password_verify($password, $account['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $account['id'];
            redirect('/profil.php');
        }
    }
    $error = 'Identifiants incorrects ou compte désactivé.';
}
$pageTitle = 'Connexion';
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space"><div class="row justify-content-center"><div class="col-lg-5">
    <p class="section-kicker mb-2">Bienvenue</p>
    <h1 class="h2 mb-4">Connexion</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="auth-card card card-body">
        <?= csrf_field() ?>
        <label class="form-label" for="email">E-mail</label><input class="form-control mb-3" id="email" name="email" type="email" required autocomplete="username" value="<?= h($email) ?>">
        <label class="form-label" for="mot_de_passe">Mot de passe</label><input class="form-control mb-3" id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password">
        <button class="btn btn-warning" type="submit">Se connecter</button>
    </form>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
