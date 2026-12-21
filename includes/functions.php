<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . app_url($url));
    exit;
}

function app_url(string $path): string
{
    return APP_BASE_PATH . '/' . ltrim($path, '/');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function current_user(PDO $pdo): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) {
        return null;
    }

    $statement = $pdo->prepare(
        'SELECT id, nom, prenom, email, telephone, adresse, role, actif
         FROM utilisateurs WHERE id = :id LIMIT 1'
    );
    $statement->execute(['id' => $id]);
    $found = $statement->fetch();
    if (!$found || !(bool) $found['actif']) {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        return null;
    }

    $user = $found;
    return $user;
}

function require_login(PDO $pdo): array
{
    $user = current_user($pdo);
    if ($user === null) {
        set_flash('warning', 'Connectez-vous pour accéder à cette page.');
        redirect('/connexion.php');
    }
    return $user;
}

function require_admin(PDO $pdo): array
{
    $user = require_login($pdo);
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Accès réservé à l’administration.');
    }
    return $user;
}

function format_price(string|float|int $price): string
{
    return number_format((float) $price, 0, ',', ' ') . ' CDF';
}

function normalize_drc_phone(string $phone): ?string
{
    $normalized = preg_replace('/[\s().-]+/', '', trim($phone));
    if (!is_string($normalized)) {
        return null;
    }

    if (preg_match('/^0[89][0-9]{8}$/', $normalized)) {
        return '+243' . substr($normalized, 1);
    }
    if (preg_match('/^\+243[89][0-9]{7}$/', $normalized)) {
        return $normalized;
    }

    return null;
}

function mask_drc_phone(string $phone): string
{
    return '+243 ** *** ' . substr($phone, -3);
}

function payment_method_label(string $method): string
{
    return [
        'mpesa' => 'M-Pesa',
        'airtel_money' => 'Airtel Money',
        'orange_money' => 'Orange Money',
        'afrimo_money' => 'Afrimoney',
        'carte_bancaire' => 'Carte bancaire (simulation)',
        'virement_bancaire' => 'Virement bancaire',
        'paiement_livraison' => 'Paiement à la livraison',
        'acompte_agence' => 'Acompte de réservation',
    ][$method] ?? 'Mode de paiement';
}

function cart_items(PDO $pdo): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart) || $cart === []) {
        return [];
    }

    $ids = [];
    foreach (array_keys($cart) as $id) {
        $validId = filter_var($id, FILTER_VALIDATE_INT);
        if ($validId && $validId > 0) {
            $ids[] = $validId;
        }
    }
    $ids = array_values(array_unique($ids));
    if ($ids === []) {
        $_SESSION['cart'] = [];
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = $pdo->prepare(
        "SELECT v.id, v.modele, v.annee, v.kilometrage, v.description, v.prix, v.image,
                v.statut, m.nom AS marque
         FROM vehicules v JOIN marques m ON m.id = v.marque_id
         WHERE v.id IN ({$placeholders})"
    );
    $statement->execute($ids);
    $rows = $statement->fetchAll();
    $available = [];
    foreach ($rows as $row) {
        if ($row['statut'] === 'disponible') {
            $available[(int) $row['id']] = $row;
        } else {
            unset($_SESSION['cart'][(int) $row['id']]);
        }
    }

    return array_values($available);
}

function cart_total(array $items): float
{
    return array_sum(array_map(static fn(array $item): float => (float) $item['prix'], $items));
}

function vehicle_image(?string $image): string
{
    if ($image !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $image)) {
        return app_url('/uploads/vehicules/' . rawurlencode($image));
    }
    return app_url('/assets/images/vehicle-placeholder.svg');
}

function vehicle_image_lists(PDO $pdo, array $vehicles): array
{
    $legacyImages = [];
    $ids = [];
    foreach ($vehicles as $vehicle) {
        $id = filter_var($vehicle['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $ids[] = $id;
            $legacyImages[$id] = is_string($vehicle['image'] ?? null) ? $vehicle['image'] : null;
        }
    }

    $images = [];
    if ($ids !== []) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $pdo->prepare(
            "SELECT vehicule_id, image FROM vehicule_images
             WHERE vehicule_id IN ({$placeholders}) ORDER BY position, id"
        );
        $statement->execute($ids);
        foreach ($statement->fetchAll() as $row) {
            $images[(int) $row['vehicule_id']][] = vehicle_image($row['image']);
        }
    }

    foreach ($legacyImages as $id => $legacyImage) {
        if (!isset($images[$id])) {
            $images[$id] = [vehicle_image($legacyImage)];
        }
    }
    return $images;
}

function release_expired_reservations(PDO $pdo): void
{
    $pdo->exec(
        "UPDATE vehicules
         SET statut = 'disponible', reserve_expires_at = NULL
         WHERE statut = 'reserve'
           AND reserve_expires_at IS NOT NULL
           AND reserve_expires_at <= NOW()"
    );
}
