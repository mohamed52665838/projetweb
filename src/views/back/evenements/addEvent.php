<?php
session_start();

// /voyage/src/views/back/evenements/addEvent.php
require_once __DIR__ . '/../../../controllers/evenementController.php';

$ctl = new EvenementController();
$editEvent = null;
$role = strtolower($_SESSION['user']['role'] ?? '');
if ($role === 'admin') {
    $logoLink = "../dashboard/index.php"; // dashboard admin
}  else {
    $logoLink = "../organisateur/organisateur.php"; // organisateur
}

/* ---- MODE EDITION ---- */
if (isset($_GET['id'])) {
    $editEvent = $ctl->find((int)$_GET['id']);
    if (!$editEvent) {
        header('Location: index.php?msg=' . urlencode("Événement introuvable."));
        exit;
    }
}

/* ---- FONCTION UPLOAD ---- */
function handle_event_image_upload(?array $file, ?string $oldPath = null): ?string {
    if (!$file || empty($file['name'])) {
        return null; // pas d'upload
    }

    // 1) Erreurs natives PHP
    if (!empty($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Erreur d’upload (code {$file['error']}).");
    }

    // 2) Taille max 2 Mo
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException("Fichier trop volumineux (max 2 Mo).");
    }

    // 3) Validation MIME + extension
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']) ?: '';//image/png") en cas de succès.  erreur en echec
    $map   = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];
    $ext = array_search($mime, $map, true);
    if ($ext === false) {
        throw new RuntimeException("Format non supporté. Formats autorisés: jpg, jpeg, png, webp.");
    }

    // 4) Dossier de destination (filesystem) et chemin web
    // IMPORTANT: depuis /voyage/src/views/back/evenements -> remonter 4 niveaux pour arriver à /voyage
    $fsDir   = __DIR__ . '/../../../../public/uploads/events'; // => htdocs/voyage/public/uploads/events (CORRIGÉ)
    $webBase = 'public/uploads/events';                        // chemin stocké en DB (utilisé côté web à /voyage/public/uploads/events)

    if (!is_dir($fsDir)) {
        if (!mkdir($fsDir, 0775, true) && !is_dir($fsDir)) {
            throw new RuntimeException("Impossible de créer le dossier d’upload.");
        }
    }

    // 5) Nom unique
    $basename = bin2hex(random_bytes(8)) . '_' . time();
    $filename = $basename . '.' . $ext;

    // 6) Déplacement du image uploadé vers le disque dur physique car il est enregistrer dans un fichier temporaire
    $fsPath = $fsDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $fsPath)) {
        throw new RuntimeException("Échec du déplacement du fichier.");
    }

    // 7) Suppression de l’ancienne image si remplacée (édition)
    if ($oldPath) {
        // $oldPath ressemble à "public/uploads/events/xxx.jpg"
        $oldFs = __DIR__ . '/../../../../' . ltrim($oldPath, '/'); // CORRIGÉ (remonte 4 niveaux)
        if (is_file($oldFs)) { @unlink($oldFs); }
    }

    // 8) Retourne le chemin web à stocker en DB
    return $webBase . '/' . $filename;
}

/* ---- SUBMIT ---- */
if (!empty($_POST['action']) && $_POST['action'] === 'add') {
    try {
        // 1) Upload si fourni
        $uploadedPath = null;
        if (!empty($_FILES['image_file']) && !empty($_FILES['image_file']['name'])) {
            $uploadedPath = handle_event_image_upload($_FILES['image_file'], null);
        }

        // 2) Vérif description min 10 caractères
        if (strlen(trim($_POST['description'] ?? '')) < 10) {
            throw new RuntimeException("La description doit contenir au moins 10 caractères.");
        }

        // 3) Vérif image obligatoire (upload OU URL)
        $imagePath = $uploadedPath ?: trim($_POST['image_url'] ?? '');
        if ($imagePath === '') {
            throw new RuntimeException("Vous devez fournir une image (upload ou URL).");
        }

        // 4) Instancier et insérer
        $e = new Evenement(
            trim($_POST['nom'] ?? ''),
            trim($_POST['description'] ?? ''),
            $_POST['prix'] ?? '',
            $imagePath,
            $_POST['date_debut'] ?? null,
            $_POST['date_fin'] ?? null
        );

        $ok = $ctl->add($e);
        header('Location: index.php?msg=' . urlencode($ok ? "✅ Événement ajouté." : "❌ Erreur lors de l'ajout."));
        exit;
    } catch (Throwable $ex) {
        $errorMsg = $ex->getMessage();
    }
}

if (!empty($_POST['action']) && $_POST['action'] === 'update' && $editEvent) {
    try {
        // 1) Upload si fourni (remplace l’ancien + suppression)
        $uploadedPath = null;
        if (!empty($_FILES['image_file']) && !empty($_FILES['image_file']['name'])) {
            $uploadedPath = handle_event_image_upload($_FILES['image_file'], $editEvent['image_url'] ?? null);
        }

        // 2) Vérif description min 10 caractères
        if (strlen(trim($_POST['description'] ?? '')) < 10) {
            throw new RuntimeException("La description doit contenir au moins 10 caractères.");
        }

        // 3) Sinon garder l’URL saisie OU garder l’ancienne valeur
        if ($uploadedPath) {
            $imagePath = $uploadedPath; // upload prioritaire
        } else {
            $imagePath = trim($_POST['image_url'] ?? ($editEvent['image_url'] ?? ''));
        }

        // 4) Vérif image obligatoire
        if ($imagePath === '') {
            throw new RuntimeException("Vous devez fournir une image (upload ou URL).");
        }

        $e = new Evenement(
            trim($_POST['nom'] ?? ''),
            trim($_POST['description'] ?? ''),
            $_POST['prix'] ?? '',
            $imagePath,
            $_POST['date_debut'] ?? null,
            $_POST['date_fin'] ?? null
        );

        $ok = $ctl->update($e, (int)$_POST['id']);
        header('Location: index.php?msg=' . urlencode($ok ? "✅ Événement modifié." : "❌ Erreur lors de la modification."));
        exit;
    } catch (Throwable $ex) {
        $errorMsg = $ex->getMessage();
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $editEvent ? 'Modifier un événement' : 'Ajouter un événement' ?> — Event Admin</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root { --brand-a:#7c3aed; --brand-b:#ff4d88; }
    body {
      background:
        radial-gradient(900px 420px at 110% -10%, rgba(255,77,136,.07), transparent 60%),
        radial-gradient(1100px 460px at -10% -20%, rgba(124,58,237,.08), transparent 60%),
        #f8f9fa; min-height:100vh;
    }
    .navbar { background: linear-gradient(90deg, var(--brand-a), var(--brand-b)); }
    .navbar-brand { color:#fff!important; font-weight:700; letter-spacing:.3px; display:inline-flex; gap:.6rem; align-items:center; }
    .badge-soft { background:rgba(255,255,255,.15); color:#fff; border-radius:999px; padding:.25rem .6rem; }
    .card { border-radius:15px; border:1px solid rgba(124,58,237,.12); box-shadow:0 10px 24px rgba(124,58,237,.08); }
    .card-header { background:linear-gradient(135deg, var(--brand-a), var(--brand-b)); color:#fff; font-size:1.4rem; font-weight:700; padding:15px; }
    .btn-primary { background:linear-gradient(135deg, var(--brand-a), var(--brand-b)); border:none; border-radius:25px; padding:10px 20px; font-weight:700; }
    .btn-primary:hover { opacity:.95; }
    .form-control, .form-select { border-radius:10px; }
    .invalid-feedback { font-size:.9em; }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="<?=htmlspecialchars($logoLink)?>">
      <i class="bi bi-calendar-event"></i> Event Admin <span class="badge-soft">Événements</span>
    </a>
    <div class="ms-auto d-flex gap-2">
      <a href="index.php" class="btn btn-light btn-sm">
        <i class="bi bi-plus-circle"></i> Voir Liste
      </a>
    </div>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <?php if (!empty($errorMsg)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
      <?php endif; ?>

      <div class="card shadow-lg">
        <div class="card-header text-center">
          <i class="bi bi-calendar-plus"></i> <?= $editEvent ? 'Modifier un événement' : 'Ajouter un événement' ?>
        </div>
        <div class="card-body p-4">

          <!-- IMPORTANT: enctype pour upload -->
          <form id="eventForm" method="post" enctype="multipart/form-data" novalidate>
            <?php if ($editEvent): ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$editEvent['id'] ?>">
            <?php else: ?>
              <input type="hidden" name="action" value="add">
            <?php endif; ?>

            <!-- Nom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-type"></i> Nom</label>
              <input name="nom" id="nom" class="form-control" required
                     value="<?= htmlspecialchars($editEvent['nom'] ?? '') ?>">
              <div class="invalid-feedback">Le nom doit contenir au moins 4 caractères.</div>
            </div>

            <!-- Description -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-card-text"></i> Description</label>
              <textarea name="description" id="description" class="form-control" rows="3"><?= htmlspecialchars($editEvent['description'] ?? '') ?></textarea>
              <div class="form-text">Minimum 10 caractères</div>
            </div>

            <!-- Prix -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-cash-stack"></i> Prix (€)</label>
              <input type="number" step="0.01" name="prix" id="prix" class="form-control" required
                     value="<?= htmlspecialchars($editEvent['prix'] ?? '') ?>">
              <div class="invalid-feedback">Veuillez entrer un prix valide.</div>
            </div>

            <!-- Image: upload OU URL -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-image"></i> Image (upload)</label>
              <input type="file" name="image_file" id="image_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
              <div class="form-text">Formats autorisés: JPG, PNG, WEBP. Taille ≤ 2 Mo.</div>
            </div>

            <div class="mb-3">
              <label class="form-label"><i class="bi bi-link-45deg"></i> ou URL de l'image</label>
              <input type="text" name="image_url" id="image_url" class="form-control"
                     placeholder="https://..." value="<?= htmlspecialchars($editEvent['image_url'] ?? '') ?>">
              <div class="form-text">Si vous uploadez un fichier, l’URL sera ignorée.</div>
            </div>

            <!-- Dates -->
            <div class="row">
              <div class="mb-3 col-md-6">
                <label class="form-label"><i class="bi bi-calendar"></i> Date début</label>
                <input type="date" name="date_debut" id="date_debut" class="form-control"
                       value="<?= htmlspecialchars($editEvent['date_debut'] ?? '') ?>">
              </div>
              <div class="mb-3 col-md-6">
                <label class="form-label"><i class="bi bi-calendar"></i> Date fin</label>
                <input type="date" name="date_fin" id="date_fin" class="form-control"
                       value="<?= htmlspecialchars($editEvent['date_fin'] ?? '') ?>">
              </div>
            </div>

            <?php if (!empty($editEvent['image_url'])): ?>
              <?php
                $img = $editEvent['image_url'] ?? '';
                $img = str_replace('\\', '/', $img);
              //  $src = 'https://via.placeholder.com/220x140?text=No+Image';
                if ($img !== '') {
                    if (stripos($img, 'http://') === 0 || stripos($img, 'https://') === 0) {
                        $src = $img; // URL externe
                    // } elseif (strpos($img, '/voyage/') === 0) {
                    //     $src = $img; // déjà absolu
                    // }
                    }
                     else {
                        $src = '/voyage/' . ltrim($img, '/'); // upload local
                    }
                }
              ?>
              <div class="mb-3">
                <label class="form-label d-block">Aperçu actuel</label>
                <img src="<?= htmlspecialchars($src) ?>" alt="image" style="max-width:220px;border-radius:8px;border:1px solid #eee;"
                     onerror="this.onerror=null;this.src='https://via.placeholder.com/220x140?text=No+Image';">
              </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
              <button type="submit" class="btn btn-primary flex-grow-1">
                <?= $editEvent ? '💾 Enregistrer' : '➕ Ajouter' ?>
              </button>
              <a href="index.php" class="btn btn-outline-secondary flex-grow-1">↩ Retour</a>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Validation côté client
document.getElementById('eventForm').addEventListener('submit', function(e) {
  let valid = true;

  const nom = document.getElementById('nom');
  if (nom.value.trim().length < 4) { nom.classList.add('is-invalid'); valid = false; }
  else { nom.classList.remove('is-invalid'); }

  const prix = document.getElementById('prix');
  if (prix.value.trim() === '' || isNaN(prix.value) || parseFloat(prix.value) < 0) {
    prix.classList.add('is-invalid'); valid = false;
  } else { prix.classList.remove('is-invalid'); }

  const desc = document.getElementById('description');
  if (desc.value.trim().length < 10) {
    alert("La description doit contenir au moins 10 caractères.");
    desc.classList.add('is-invalid');
    valid = false;
  } else {
    desc.classList.remove('is-invalid');
  }

  const dd = document.getElementById('date_debut').value;
  const df = document.getElementById('date_fin').value;
  if (dd && df && df < dd) {
    alert('La date de fin doit être postérieure ou égale à la date de début.');
    valid = false;
  }

  // Image obligatoire (upload OU URL)
  const file = document.getElementById('image_file').value.trim();
  const url  = document.getElementById('image_url').value.trim();
  <?php if (!$editEvent): // en ajout, toujours obligatoire ?>
  if (file === '' && url === '') {
    alert('Veuillez fournir une image (upload ou URL).');
    valid = false;
  }
  <?php else: // en édition, si aucune image existante + pas d’upload + pas d’URL saisie ?>
  if ('<?= isset($editEvent['image_url']) && $editEvent['image_url']!=='' ? '1' : '0' ?>' === '0' && file === '' && url === '') {
    alert('Veuillez fournir une image (upload ou URL).');
    valid = false;
  }
  <?php endif; ?>

  if (!valid) { e.preventDefault(); e.stopPropagation(); }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
