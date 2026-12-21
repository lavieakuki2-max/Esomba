<?php
require_once __DIR__ . '/config/bootstrap.php';

$user = require_login($pdo);
$items = cart_items($pdo);
if ($items === []) {
    set_flash('warning', 'Votre panier est vide ou ne contient plus de véhicules disponibles.');
    redirect('/panier.php');
}

$errors = [];
$totalCdf = cart_total($items);
$postedCurrency = is_string($_POST['devise'] ?? null) ? $_POST['devise'] : 'USD';
$bankAccount = $postedCurrency === 'CDF'
    ? $paymentConfig['account_cdf']
    : $paymentConfig['account_usd'];
$bankReady = $paymentConfig['bank_name'] !== '' && $paymentConfig['swift'] !== '' && $bankAccount !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $method = is_string($_POST['methode_paiement'] ?? null) ? $_POST['methode_paiement'] : '';
    $currency = is_string($_POST['devise'] ?? null) ? $_POST['devise'] : '';
    $deposit = ($_POST['acompte'] ?? '') === '1';
    $allowedMethods = ['mpesa', 'airtel_money', 'orange_money', 'afrimo_money', 'carte_bancaire', 'virement_bancaire', 'paiement_livraison'];
    if (!in_array($method, $allowedMethods, true)) {
        $errors[] = 'Sélectionnez un mode de paiement valide.';
    }
    if (!in_array($currency, ['USD', 'CDF'], true)) {
        $errors[] = 'Sélectionnez une devise valide.';
    }
    if ($deposit && !in_array($method, ['mpesa', 'airtel_money', 'orange_money', 'afrimo_money', 'carte_bancaire'], true)) {
        $errors[] = 'L’acompte de 30 % est disponible uniquement par Mobile Money ou carte simulée.';
    }
    if ($method === 'virement_bancaire') {
        $account = $currency === 'CDF' ? $paymentConfig['account_cdf'] : $paymentConfig['account_usd'];
        if ($paymentConfig['bank_name'] === '' || $paymentConfig['swift'] === '' || $account === '') {
            $errors[] = 'Les coordonnées bancaires officielles ne sont pas encore configurées par l’agence.';
        }
    }

    $phoneMasked = null;
    $referenceExternal = null;
    $operator = '';
    $paymentMethod = $deposit ? 'acompte_agence' : $method;
    $onlineMethods = ['mpesa', 'airtel_money', 'orange_money', 'afrimo_money'];
    if (in_array($method, $onlineMethods, true)) {
        $operator = payment_method_label($method);
        $phone = is_string($_POST['numero_payeur'] ?? null) ? $_POST['numero_payeur'] : '';
        $normalizedPhone = normalize_drc_phone($phone);
        if ($normalizedPhone === null) {
            $errors[] = 'Entrez un numéro RDC valide, par exemple +243 81 234 5678 ou 081 234 5678.';
        } else {
            $phoneMasked = mask_drc_phone($normalizedPhone);
        }
    } elseif ($method === 'carte_bancaire') {
        $operator = 'Carte bancaire (simulation)';
        $lastFour = is_string($_POST['card_last4'] ?? null) ? $_POST['card_last4'] : '';
        $cardDemoValid = ($_POST['card_demo_valid'] ?? '') === '1';
        if (!$cardDemoValid || !preg_match('/^[0-9]{4}$/', $lastFour)) {
            $errors[] = 'La validation locale de la carte de démonstration a échoué.';
        } else {
            $phoneMasked = '**** ' . $lastFour;
        }
    } elseif ($method === 'virement_bancaire') {
        $operator = $paymentConfig['bank_name'];
        $referenceExternal = is_string($_POST['reference_externe'] ?? null)
            ? trim($_POST['reference_externe'])
            : '';
        if (mb_strlen($referenceExternal) > 120) {
            $errors[] = 'La référence de virement ne peut dépasser 120 caractères.';
        }
        $referenceExternal = $referenceExternal !== '' ? $referenceExternal : null;
    } elseif ($method === 'paiement_livraison') {
        $operator = 'Règlement à la remise des clés';
    }

    if ($errors === []) {
        $baseAmountCdf = round($totalCdf * ($deposit ? 0.30 : 1), 2);
        $exchangeRate = $currency === 'USD' ? (float) PAYMENT_CDF_PER_USD : 1.0;
        $paymentAmount = $currency === 'USD'
            ? round($baseAmountCdf / $exchangeRate, 2)
            : $baseAmountCdf;
        $amountCdf = $currency === 'USD'
            ? round($paymentAmount * $exchangeRate, 2)
            : $paymentAmount;
        $pending = in_array($method, ['virement_bancaire', 'paiement_livraison'], true);
        $paymentStatus = $pending ? 'en_attente' : 'valide';

        try {
            $pdo->beginTransaction();
            $cartIds = array_map(static fn(array $item): int => (int) $item['id'], $items);
            $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
            $lock = $pdo->prepare(
                "SELECT v.id, v.modele, v.annee, v.prix, m.nom AS marque
                 FROM vehicules v JOIN marques m ON m.id = v.marque_id
                 WHERE v.id IN ({$placeholders}) AND v.statut = 'disponible'
                 FOR UPDATE"
            );
            $lock->execute($cartIds);
            $lockedVehicles = $lock->fetchAll();
            if (count($lockedVehicles) !== count($cartIds)) {
                throw new DomainException('Un ou plusieurs véhicules viennent d’être réservés ou vendus. Vérifiez votre panier.');
            }

            $totalCdf = cart_total($lockedVehicles);
            $baseAmountCdf = round($totalCdf * ($deposit ? 0.30 : 1), 2);
            $paymentAmount = $currency === 'USD'
                ? round($baseAmountCdf / $exchangeRate, 2)
                : $baseAmountCdf;
            $amountCdf = $currency === 'USD'
                ? round($paymentAmount * $exchangeRate, 2)
                : $paymentAmount;

            $orderNumber = 'ES-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $insertOrder = $pdo->prepare(
                'INSERT INTO commandes (utilisateur_id, numero, total, statut)
                 VALUES (:user_id, :numero, :total, :status)'
            );
            $insertOrder->execute([
                'user_id' => $user['id'],
                'numero' => $orderNumber,
                'total' => $totalCdf,
                'status' => 'confirmee',
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $insertDetail = $pdo->prepare(
                'INSERT INTO details_commandes
                    (commande_id, vehicule_id, marque_snapshot, modele_snapshot, annee_snapshot, prix_unitaire)
                 VALUES (:order_id, :vehicle_id, :brand, :model, :year, :price)'
            );
            foreach ($lockedVehicles as $vehicle) {
                $insertDetail->execute([
                    'order_id' => $orderId,
                    'vehicle_id' => $vehicle['id'],
                    'brand' => $vehicle['marque'],
                    'model' => $vehicle['modele'],
                    'year' => $vehicle['annee'],
                    'price' => $vehicle['prix'],
                ]);
            }

            $paymentReference = 'PAY-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(6)));
            $insertPayment = $pdo->prepare(
                'INSERT INTO paiements
                    (commande_id, methode_paiement, operateur_ou_banque, reference_transaction,
                     reference_externe, type_paiement, montant, devise, montant_cdf,
                     taux_cdf_par_unite, numero_payeur, statut_paiement, date_paiement)
                 VALUES
                    (:order_id, :method, :operator, :reference, :external_reference, :payment_type,
                     :amount, :currency, :amount_cdf, :exchange_rate, :payer, :status, :paid_at)'
            );
            $insertPayment->execute([
                'order_id' => $orderId,
                'method' => $paymentMethod,
                'operator' => $operator,
                'reference' => $paymentReference,
                'external_reference' => $referenceExternal,
                'payment_type' => $deposit ? 'acompte' : 'total',
                'amount' => $paymentAmount,
                'currency' => $currency,
                'amount_cdf' => $amountCdf,
                'exchange_rate' => $exchangeRate,
                'payer' => $phoneMasked,
                'status' => $paymentStatus,
                'paid_at' => $paymentStatus === 'valide' ? date('Y-m-d H:i:s') : null,
            ]);
            $paymentId = (int) $pdo->lastInsertId();

            $vehicleStatus = $paymentStatus === 'valide' && !$deposit ? 'vendu' : 'reserve';
            $reservationHours = filter_var(getenv('RESERVATION_HOURS') ?: '48', FILTER_VALIDATE_INT);
            if ($reservationHours === false || $reservationHours < 1) {
                $reservationHours = 48;
            }
            $updateSoldVehicle = $pdo->prepare(
                "UPDATE vehicules
                 SET statut = 'vendu', reserve_expires_at = NULL
                 WHERE id = :id AND statut = 'disponible'"
            );
            $updateReservedVehicle = $pdo->prepare(
                "UPDATE vehicules
                 SET statut = 'reserve',
                     reserve_expires_at = :expires_at
                 WHERE id = :id AND statut = 'disponible'"
            );
            $reservationExpiresAt = date('Y-m-d H:i:s', time() + $reservationHours * 3600);
            foreach ($lockedVehicles as $vehicle) {
                $updateResult = $vehicleStatus === 'vendu'
                    ? $updateSoldVehicle->execute(['id' => $vehicle['id']])
                    : $updateReservedVehicle->execute([
                        'expires_at' => $reservationExpiresAt,
                        'id' => $vehicle['id'],
                    ]);
                $updateVehicle = $vehicleStatus === 'vendu'
                    ? $updateSoldVehicle
                    : $updateReservedVehicle;
                if (!$updateResult || $updateVehicle->rowCount() !== 1) {
                    throw new DomainException('La disponibilité d’un véhicule a changé. La commande a été annulée.');
                }
            }

            $pdo->commit();
            $_SESSION['cart'] = [];
            $_SESSION['last_order_id'] = $orderId;
            $_SESSION['last_payment_id'] = $paymentId;
            redirect('/traitement_paiement.php');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $exception->getMessage();
            $items = cart_items($pdo);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Checkout/payment creation failed: ' . $exception->getMessage());
            $errors[] = 'La commande n’a pas pu être enregistrée. Vérifiez que la migration paiements a été importée, puis réessayez.';
        }
    }
}

$totalCdf = cart_total($items);
$pageTitle = 'Commande et paiement';
require __DIR__ . '/includes/header.php';
?>
<section class="container section-space">
    <div class="row justify-content-center"><div class="col-lg-9">
        <p class="badge text-bg-warning">Démonstration académique — aucun paiement réel</p>
        <h1 class="h2 mb-3">Récapitulatif et moyen de paiement</h1>
        <p>Les paiements Mobile Money et carte sont simulés. Les virements et paiements à la livraison restent en attente jusqu’à vérification par l’agence.</p>
        <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

        <div class="card card-body shadow-sm mb-4">
            <?php foreach ($items as $item): ?>
                <div class="d-flex justify-content-between border-bottom py-2 gap-3">
                    <span><?= h($item['marque'] . ' ' . $item['modele']) ?></span>
                    <strong><?= h(format_price($item['prix'])) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="d-flex justify-content-between pt-3">
                <span>Total de la commande</span>
                <strong><?= h(format_price($totalCdf)) ?></strong>
            </div>
            <div class="d-flex justify-content-between text-secondary small mt-1">
                <span>Frais de paiement</span><span>0 (simulation)</span>
            </div>
            <div class="d-flex justify-content-between text-secondary small mt-1" data-deposit-label hidden>
                <span>Acompte de réservation (30 %); solde à régler à l’agence</span>
                <span>Montant calculé ci-dessous</span>
            </div>
        </div>

        <form method="post" class="card card-body shadow-sm"
              data-checkout-form data-total-cdf="<?= h((string) $totalCdf) ?>"
              data-cdf-per-usd="<?= h((string) PAYMENT_CDF_PER_USD) ?>">
            <?= csrf_field() ?>
            <fieldset class="mb-4">
                <legend class="h5">1. Choisissez un moyen de paiement</legend>
                <div class="row g-2">
                    <?php
                    $options = [
                        'mpesa' => ['M-Pesa', 'Vodacom · Mobile Money'],
                        'airtel_money' => ['Airtel Money', 'Mobile Money'],
                        'orange_money' => ['Orange Money', 'Mobile Money'],
                        'afrimo_money' => ['Afrimoney', 'Mobile Money'],
                        'carte_bancaire' => ['Visa / Mastercard', 'Carte de démonstration'],
                    ];
                    foreach ($options as $value => [$label, $note]):
                    ?>
                        <div class="col-sm-6 col-lg-4">
                            <label class="payment-option card h-100 p-3">
                                <span><input type="radio" name="methode_paiement" value="<?= h($value) ?>" required <?= $value === 'mpesa' ? 'checked' : '' ?>>
                                    <strong class="ms-1"><?= h($label) ?></strong></span>
                                <small class="text-secondary mt-1"><?= h($note) ?></small>
                            </label>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-sm-6 col-lg-4">
                        <label class="payment-option card h-100 p-3 <?= $bankReady ? '' : 'text-secondary' ?>">
                            <span><input type="radio" name="methode_paiement" value="virement_bancaire" <?= $bankReady ? '' : 'disabled' ?>>
                                <strong class="ms-1">Virement / dépôt bancaire</strong></span>
                            <small class="mt-1"><?= $bankReady ? 'Vérification manuelle par l’agence' : 'Coordonnées officielles à configurer par l’agence' ?></small>
                        </label>
                    </div>
                    <div class="col-sm-6 col-lg-4">
                        <label class="payment-option card h-100 p-3">
                            <span><input type="radio" name="methode_paiement" value="paiement_livraison">
                                <strong class="ms-1">Paiement à la livraison</strong></span>
                            <small class="text-secondary mt-1">Règlement à la remise des clés; véhicule réservé.</small>
                        </label>
                    </div>
                </div>
            </fieldset>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="acompte" value="1" id="acompte">
                <label class="form-check-label" for="acompte">Verser un acompte de réservation de 30 % par Mobile Money ou carte simulée; solde à l’agence.</label>
            </div>

            <div data-payment-fields="phone" class="mb-4">
                <label class="form-label" for="numero_payeur">Numéro Mobile Money</label>
                <input class="form-control" id="numero_payeur" name="numero_payeur" autocomplete="tel"
                       placeholder="+243 81 234 5678 ou 081 234 5678">
                <div class="form-text">Le numéro complet n’est pas enregistré; seule une version masquée sera conservée.</div>
            </div>

            <div data-payment-fields="card" class="mb-4" hidden>
                <h2 class="h6">Carte de démonstration</h2>
                <p class="alert alert-warning small">Simulation uniquement. N’entrez jamais une vraie carte : le numéro et le CVV sont validés dans le navigateur et ne sont pas envoyés au serveur.</p>
                <label class="form-label" for="card_holder">Titulaire</label>
                <input class="form-control mb-2" id="card_holder" autocomplete="cc-name" data-card-holder>
                <label class="form-label" for="card_number">Numéro de carte de test</label>
                <input class="form-control mb-2" id="card_number" type="password" inputmode="numeric" autocomplete="off" data-card-number placeholder="4242 4242 4242 4242">
                <div class="row g-2">
                    <div class="col-6"><label class="form-label" for="card_expiry">Expiration (MM/AA)</label><input class="form-control" id="card_expiry" inputmode="numeric" autocomplete="off" data-card-expiry placeholder="12/29"></div>
                    <div class="col-6"><label class="form-label" for="card_cvv">CVV de test</label><input class="form-control" id="card_cvv" type="password" inputmode="numeric" autocomplete="off" data-card-cvv placeholder="123"></div>
                </div>
                <input type="hidden" name="card_last4" value="">
                <input type="hidden" name="card_demo_valid" value="">
            </div>

            <div data-payment-fields="bank" class="mb-4" hidden>
                <h2 class="h6">Coordonnées bancaires officielles</h2>
                <?php if ($bankReady): ?>
                    <dl class="row">
                        <dt class="col-sm-4">Banque</dt><dd class="col-sm-8"><?= h($paymentConfig['bank_name']) ?></dd>
                        <dt class="col-sm-4">Compte <?= h($_POST['devise'] ?? 'USD') ?></dt>
                        <dd class="col-sm-8"><?= h($bankAccount) ?></dd>
                        <dt class="col-sm-4">SWIFT</dt><dd class="col-sm-8"><?= h($paymentConfig['swift']) ?></dd>
                        <dt class="col-sm-4">Référence obligatoire</dt><dd class="col-sm-8">La référence de commande sera affichée sur le reçu.</dd>
                    </dl>
                <?php else: ?>
                    <p class="alert alert-info">L’agence doit renseigner ses comptes réels dans la configuration serveur avant d’activer ce moyen. Aucun numéro de compte fictif n’est affiché.</p>
                <?php endif; ?>
                <label class="form-label" for="reference_externe">Référence du bordereau (si déjà disponible)</label>
                <input class="form-control" id="reference_externe" name="reference_externe" maxlength="120">
            </div>

            <div class="mb-4">
                <label class="form-label" for="devise">Devise du paiement</label>
                <select class="form-select" name="devise" id="devise">
                    <option value="USD">USD ($)</option>
                    <option value="CDF">CDF (FC)</option>
                </select>
                <div class="form-text">Taux de démonstration configurable : 1 USD = <?= h(number_format((float) PAYMENT_CDF_PER_USD, 2, ',', ' ')) ?> CDF. Vérifier le taux réel avant toute intégration en production.</div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <p class="fs-5 mb-0"><strong>À payer : <span data-payment-total></span></strong></p>
                <button class="btn btn-warning btn-lg" type="submit">Confirmer la commande</button>
            </div>
        </form>
        <p class="text-secondary small mt-3">M-Pesa, Airtel Money, Orange Money et Afrimoney nécessitent un contrat et une API officielle pour encaisser réellement. Ce projet n’effectue aucune demande de paiement aux opérateurs.</p>
    </div></div>
</section>
<script src="<?= h(app_url('/assets/js/checkout.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
