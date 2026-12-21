<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_admin($pdo);
$errors = [];
$brands = $pdo->query('SELECT id, nom FROM marques ORDER BY nom')->fetchAll();
$form = ['id' => '', 'marque_id' => '', 'modele' => '', 'annee' => (string) date('Y'), 'kilometrage' => '0', 'description' => '', 'prix' => '', 'statut' => 'disponible', 'vedette' => '0'];
$allowedStatuses = ['disponible', 'reserve', 'vendu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id) {
            $statement = $pdo->prepare('SELECT image FROM vehicules WHERE id = :id');
            $statement->execute(['id' => $id]);
            $oldImage = $statement->fetchColumn();
            $imageStatement = $pdo->prepare('SELECT image FROM vehicule_images WHERE vehicule_id = :id');
            $imageStatement->execute(['id' => $id]);
            $storedImages = $imageStatement->fetchAll(PDO::FETCH_COLUMN);
            $delete = $pdo->prepare('DELETE FROM vehicules WHERE id = :id');
            $delete->execute(['id' => $id]);
            if ($delete->rowCount()) {
                foreach (array_merge($storedImages, [$oldImage]) as $image) {
                    if (is_string($image) && $image !== '') {
                        $path = __DIR__ . '/../uploads/vehicules/' . basename($image);
                        if (is_file($path)) unlink($path);
                    }
                }
            }
            set_flash('success', 'Le véhicule a été supprimé.');
        }
        redirect('/admin/vehicules.php');
    }

    foreach (array_keys($form) as $key) {
        if (isset($_POST[$key]) && is_scalar($_POST[$key])) $form[$key] = trim((string) $_POST[$key]);
    }
    $id = $form['id'] === '' ? null : filter_var($form['id'], FILTER_VALIDATE_INT);
    $brandId = filter_var($form['marque_id'], FILTER_VALIDATE_INT);
    $year = filter_var($form['annee'], FILTER_VALIDATE_INT);
    $mileage = filter_var($form['kilometrage'], FILTER_VALIDATE_INT);
    $price = filter_var($form['prix'], FILTER_VALIDATE_FLOAT);
    if (!$brandId) $errors[] = 'Sélectionnez une marque.';
    if ($form['modele'] === '' || mb_strlen($form['modele']) > 120) $errors[] = 'Le modèle est obligatoire (120 caractères maximum).';
    if (!$year || $year < 1950 || $year > (int) date('Y') + 1) $errors[] = 'Année invalide.';
    if ($mileage === false || $mileage < 0) $errors[] = 'Kilométrage invalide.';
    if ($price === false || $price <= 0 || $price > 9999999999) $errors[] = 'Prix invalide.';
    if ($form['description'] === '' || mb_strlen($form['description']) > 10000) $errors[] = 'La description est obligatoire (10 000 caractères maximum).';
    if (!in_array($form['statut'], $allowedStatuses, true)) $errors[] = 'Statut invalide.';
    if ($id === false) $errors[] = 'Identifiant invalide.';

    $newImages = [];
    $upload = $_FILES['images'] ?? null;
    if ($upload !== null) {
        if (!is_array($upload) || !isset($upload['name'], $upload['type'], $upload['tmp_name'], $upload['error'], $upload['size'])
            || !is_array($upload['name']) || !is_array($upload['type']) || !is_array($upload['tmp_name'])
            || !is_array($upload['error']) || !is_array($upload['size'])) {
            $errors[] = 'Sélection des photos invalide.';
        } else {
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $fileCount = count($upload['name']);
            if ($fileCount > 10) {
                $errors[] = 'Ajoutez au maximum 10 photos par envoi.';
            }
            for ($index = 0; $index < min($fileCount, 10); $index++) {
                $uploadError = $upload['error'][$index] ?? null;
                if ($uploadError === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $tempPath = $upload['tmp_name'][$index] ?? null;
                $fileSize = filter_var($upload['size'][$index] ?? null, FILTER_VALIDATE_INT);
                if (!is_int($uploadError) || $uploadError !== UPLOAD_ERR_OK || !is_string($tempPath)
                    || !is_uploaded_file($tempPath) || $fileSize === false || $fileSize < 1
                    || $fileSize > 5 * 1024 * 1024) {
                    $errors[] = 'Chaque photo doit être valide et ne pas dépasser 5 Mo.';
                    continue;
                }
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tempPath);
                if (!isset($extensions[$mime]) || !getimagesize($tempPath)) {
                    $errors[] = 'Formats autorisés : JPEG, PNG ou WebP.';
                    continue;
                }
                $newImages[] = [
                    'name' => bin2hex(random_bytes(16)) . '.' . $extensions[$mime],
                    'temp_path' => $tempPath,
                ];
            }
        }
    }

    $removeImageIds = [];
    if (isset($_POST['remove_images'])) {
        if (!is_array($_POST['remove_images'])) {
            $errors[] = 'Sélection de suppression de photos invalide.';
        } else {
            foreach ($_POST['remove_images'] as $imageId) {
                $validImageId = filter_var($imageId, FILTER_VALIDATE_INT);
                if (!$validImageId || $validImageId < 1) {
                    $errors[] = 'Identifiant de photo invalide.';
                    break;
                }
                $removeImageIds[] = $validImageId;
            }
        }
    }

    $existingGalleryImages = [];
    $legacyImage = null;
    if ($id) {
        $existingVehicle = $pdo->prepare('SELECT image FROM vehicules WHERE id = :id');
        $existingVehicle->execute(['id' => $id]);
        $legacyImage = $existingVehicle->fetchColumn();
        if ($legacyImage === false) {
            $errors[] = 'Le véhicule à modifier est introuvable.';
        } else {
            $existingPhotos = $pdo->prepare('SELECT id, image FROM vehicule_images WHERE vehicule_id = :id');
            $existingPhotos->execute(['id' => $id]);
            $existingGalleryImages = $existingPhotos->fetchAll();
            if ($removeImageIds !== []) {
                $removeImageIds = array_values(array_unique($removeImageIds));
                $removeStatement = $pdo->prepare(
                    'SELECT id, image FROM vehicule_images WHERE vehicule_id = :vehicle_id AND id = :image_id'
                );
                $removableImages = [];
                foreach ($removeImageIds as $imageId) {
                    $removeStatement->execute(['vehicle_id' => $id, 'image_id' => $imageId]);
                    $removeImage = $removeStatement->fetch();
                    if (!$removeImage) {
                        $errors[] = 'Une photo sélectionnée n’appartient pas à ce véhicule.';
                        break;
                    }
                    $removableImages[] = $removeImage;
                }
                $removeImageIds = array_column($removableImages, 'id');
            }
        }
    }
    $remainingPhotoCount = count($existingGalleryImages) - count($removeImageIds)
        + ($legacyImage ? 1 : 0) + count($newImages);
    if ($remainingPhotoCount < 3) {
        $errors[] = 'Chaque véhicule doit conserver au moins 3 photos. Ajoutez-en avant de supprimer des photos.';
    }

    if (!$errors) {
        $uploadPath = __DIR__ . '/../uploads/vehicules';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true) && !is_dir($uploadPath)) {
            throw new RuntimeException('Impossible de créer le dossier d’images.');
        }
        $movedImages = [];
        foreach ($newImages as $image) {
            $destination = $uploadPath . '/' . $image['name'];
            if (!move_uploaded_file($image['temp_path'], $destination)) {
                foreach ($movedImages as $movedImage) {
                    if (is_file($movedImage)) unlink($movedImage);
                }
                throw new RuntimeException('Échec de l’enregistrement d’une photo.');
            }
            $movedImages[] = $destination;
        }

        $values = [
            'brand_id' => $brandId, 'model' => $form['modele'], 'year' => $year,
            'mileage' => $mileage, 'description' => $form['description'], 'price' => $price,
            'status' => $form['statut'], 'featured' => isset($_POST['vedette']) ? 1 : 0,
        ];
        $removedImageNames = [];
        try {
            $pdo->beginTransaction();
            if ($id) {
                $statement = $pdo->prepare(
                    'UPDATE vehicules SET marque_id=:brand_id, modele=:model, annee=:year, kilometrage=:mileage,
                     description=:description, prix=:price, statut=:status, vedette=:featured WHERE id=:id'
                );
                $values['id'] = $id;
                $statement->execute($values);
                $vehicleId = $id;
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO vehicules (marque_id, modele, annee, kilometrage, description, prix, statut, vedette)
                     VALUES (:brand_id, :model, :year, :mileage, :description, :price, :status, :featured)'
                );
                $statement->execute($values);
                $vehicleId = (int) $pdo->lastInsertId();
            }

            $insertImage = $pdo->prepare(
                'INSERT INTO vehicule_images (vehicule_id, image, position) VALUES (:vehicle_id, :image, :position)'
            );
            $position = count($existingGalleryImages);
            foreach ($newImages as $image) {
                $insertImage->execute([
                    'vehicle_id' => $vehicleId,
                    'image' => $image['name'],
                    'position' => $position++,
                ]);
            }
            if ($removeImageIds !== []) {
                $deleteImage = $pdo->prepare('DELETE FROM vehicule_images WHERE vehicule_id = :vehicle_id AND id = :image_id');
                foreach ($removeImageIds as $imageId) {
                    $deleteImage->execute(['vehicle_id' => $vehicleId, 'image_id' => $imageId]);
                }
                foreach ($existingGalleryImages as $existingImage) {
                    if (in_array((int) $existingImage['id'], $removeImageIds, true)) {
                        $removedImageNames[] = $existingImage['image'];
                    }
                }
            }
            $pdo->commit();
            foreach ($removedImageNames as $removedImage) {
                $path = $uploadPath . '/' . basename($removedImage);
                if (is_file($path)) unlink($path);
            }
            set_flash('success', $id ? 'Le véhicule a été modifié.' : 'Le véhicule a été ajouté.');
            redirect('/admin/vehicules.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($movedImages as $movedImage) {
                if (is_file($movedImage)) unlink($movedImage);
            }
            error_log('Vehicle save failed: ' . $exception->getMessage());
            $errors[] = 'Impossible d’enregistrer le véhicule et ses photos.';
        }
    }
}

if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId) {
        $statement = $pdo->prepare('SELECT * FROM vehicules WHERE id = :id');
        $statement->execute(['id' => $editId]);
        $record = $statement->fetch();
        if ($record) {
            foreach ($form as $key => $_) {
                $column = ['marque_id' => 'marque_id', 'modele' => 'modele', 'annee' => 'annee', 'kilometrage' => 'kilometrage', 'description' => 'description', 'prix' => 'prix', 'statut' => 'statut', 'vedette' => 'vedette', 'id' => 'id'][$key] ?? null;
                if ($column) $form[$key] = (string) $record[$column];
            }
        }
    }
}
$existingImages = [];
$legacyEditImage = null;
if ($form['id'] !== '' && filter_var($form['id'], FILTER_VALIDATE_INT)) {
    $legacyStatement = $pdo->prepare('SELECT image FROM vehicules WHERE id = :id');
    $legacyStatement->execute(['id' => $form['id']]);
    $legacyEditImage = $legacyStatement->fetchColumn();
    $imagesStatement = $pdo->prepare('SELECT id, image FROM vehicule_images WHERE vehicule_id = :id ORDER BY position, id');
    $imagesStatement->execute(['id' => $form['id']]);
    $existingImages = $imagesStatement->fetchAll();
}
$vehicles = $pdo->query('SELECT v.id, v.modele, v.annee, v.prix, v.statut, m.nom AS marque FROM vehicules v JOIN marques m ON m.id=v.marque_id ORDER BY v.id DESC')->fetchAll();
$pageTitle = 'Gestion des véhicules';
require __DIR__ . '/../includes/header.php';
?>
<section class="container section-space">
    <h1 class="h2 mb-4">Gestion des véhicules</h1>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="card card-body shadow-sm mb-5">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= h($form['id']) ?>"><input type="hidden" name="action" value="save">
        <h2 class="h5"><?= $form['id'] ? 'Modifier le véhicule' : 'Ajouter un véhicule' ?></h2>
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label" for="marque_id">Marque</label><select class="form-select" id="marque_id" name="marque_id" required><option value="">Sélectionner</option><?php foreach ($brands as $brand): ?><option value="<?= (int) $brand['id'] ?>" <?= (int) $form['marque_id'] === (int) $brand['id'] ? 'selected' : '' ?>><?= h($brand['nom']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label" for="modele">Modèle</label><input class="form-control" id="modele" name="modele" maxlength="120" required value="<?= h($form['modele']) ?>"></div>
            <div class="col-md-2"><label class="form-label" for="annee">Année</label><input class="form-control" id="annee" name="annee" type="number" min="1950" max="<?= (int) date('Y') + 1 ?>" required value="<?= h($form['annee']) ?>"></div>
            <div class="col-md-2"><label class="form-label" for="kilometrage">Kilométrage</label><input class="form-control" id="kilometrage" name="kilometrage" type="number" min="0" required value="<?= h($form['kilometrage']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="prix">Prix (FCFA)</label><input class="form-control" id="prix" name="prix" type="number" min="1" step="0.01" required value="<?= h($form['prix']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="statut">Statut</label><select class="form-select" id="statut" name="statut"><?php foreach ($allowedStatuses as $status): ?><option value="<?= h($status) ?>" <?= $form['statut'] === $status ? 'selected' : '' ?>><?= h(ucfirst($status)) ?></option><?php endforeach; ?></select></div>
            <div class="col-12">
                <label class="form-label" for="images">Photos du véhicule (JPEG, PNG ou WebP; 5 Mo par photo)</label>
                <input class="form-control" id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                <div class="form-text"><?= $form['id'] ? 'Ajoutez des photos ou cochez celles à supprimer. Il faut en garder au moins 3 au total.' : 'Sélectionnez au moins 3 photos. Vous pouvez en ajouter jusqu’à 10 par envoi.' ?></div>
            </div>
            <?php if ($legacyEditImage || $existingImages): ?>
                <div class="col-12">
                    <p class="form-label mb-2">Photos enregistrées</p>
                    <div class="row g-3">
                        <?php if ($legacyEditImage): ?>
                            <div class="col-6 col-md-3">
                                <img class="img-fluid rounded" src="<?= h(vehicle_image($legacyEditImage)) ?>" alt="Photo du véhicule">
                                <small class="d-block text-secondary mt-1">Photo existante</small>
                            </div>
                        <?php endif; ?>
                        <?php foreach ($existingImages as $existingImage): ?>
                            <div class="col-6 col-md-3">
                                <img class="img-fluid rounded" src="<?= h(vehicle_image($existingImage['image'])) ?>" alt="Photo du véhicule">
                                <label class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" name="remove_images[]" value="<?= (int) $existingImage['id'] ?>">
                                    <span class="form-check-label">Supprimer cette photo</span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="10000" required><?= h($form['description']) ?></textarea></div>
            <div class="col-12 form-check ms-2"><input class="form-check-input" id="vedette" name="vedette" type="checkbox" value="1" <?= $form['vedette'] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="vedette">Mettre en vedette</label></div>
            <div class="col-12"><button class="btn btn-warning" type="submit"><?= $form['id'] ? 'Enregistrer les modifications' : 'Ajouter le véhicule' ?></button><?php if ($form['id']): ?> <a class="btn btn-outline-secondary" href="<?= h(app_url('/admin/vehicules.php')) ?>">Annuler</a><?php endif; ?></div>
        </div>
    </form>
    <div class="table-responsive bg-white rounded shadow-sm"><table class="table mb-0"><thead><tr><th>Véhicule</th><th>Prix</th><th>Statut</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($vehicles as $vehicle): ?><tr><td><?= h($vehicle['marque'] . ' ' . $vehicle['modele'] . ' (' . $vehicle['annee'] . ')') ?></td><td><?= h(format_price($vehicle['prix'])) ?></td><td><?= h(ucfirst($vehicle['statut'])) ?></td><td class="text-nowrap">
            <a class="btn btn-sm btn-outline-dark" href="<?= h(app_url('/admin/vehicules.php?edit=' . (int) $vehicle['id'])) ?>">Modifier</a>
            <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce véhicule ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $vehicle['id'] ?>"><button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
        </td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
