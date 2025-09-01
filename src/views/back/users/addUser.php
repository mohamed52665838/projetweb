<?php
session_start();

require_once '../../../controllers/userController.php';
require_once '../../../models/User.php';

$ctl = new UsersController();
$editUser = null;

/* ---- MODE EDITION ---- */
if (isset($_GET['id'])) {
    $editUser = $ctl->find((int)$_GET['id']);
    if (!$editUser) {
        header('Location: indexUsers.php?msg=' . urlencode("Utilisateur introuvable."));
        exit;
    }
}
$role = strtolower($_SESSION['user']['role'] ?? '');
if ($role === 'admin') {
    $logoLink = "../dashboard/index.php"; // dashboard admin
 }//  else {
//     $logoLink = "../organisateur/organisateur.php"; // aucun lien ou page publique
//  }

/* ---- SUBMIT ---- */
if (!empty($_POST['action']) && $_POST['action'] === 'add') {
    $u = new User($_POST['nom'], $_POST['prenom'], $_POST['password'], $_POST['role'], $_POST['email']);
    $ctl->add($u);
    header('Location: indexUsers.php?msg=' . urlencode("✅ Utilisateur ajouté."));
    exit;
}

if (!empty($_POST['action']) && $_POST['action'] === 'update') {
    $u = new User($_POST['nom'], $_POST['prenom'], $_POST['password'], $_POST['role'], $_POST['email']);
    $ctl->update($u, (int)$_POST['id']);
    header('Location: indexUsers.php?msg=' . urlencode("✅ Utilisateur modifié."));
    exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title><?= $editUser ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' ?> — Event Manager</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --brand-a: #7c3aed; /* violet */
      --brand-b: #ff4d88; /* rose */
    }
    body {
      background:
        radial-gradient(900px 420px at 110% -10%, rgba(255,77,136,.07), transparent 60%),
        radial-gradient(1100px 460px at -10% -20%, rgba(124,58,237,.08), transparent 60%),
        #f8f9fa;
      min-height: 100vh;
    }
    .navbar {
      background: linear-gradient(90deg, var(--brand-a), var(--brand-b));
    }
    .navbar-brand {
      color: #fff !important;
      font-weight: 700;
      letter-spacing: .3px;
      display: inline-flex;
      gap: .6rem;
      align-items: center;
    }
    .badge-soft {
      background: rgba(255,255,255,.15);
      color: #fff;
      border-radius: 999px;
      padding: .25rem .6rem;
    }
    .card {
      border-radius: 15px;
      border: 1px solid rgba(124,58,237,.12);
      box-shadow: 0 10px 24px rgba(124,58,237,.08);
    }
    .card-header {
      background: linear-gradient(135deg, var(--brand-a), var(--brand-b));
      color: white;
      font-size: 1.4rem;
      font-weight: bold;
      padding: 15px;
    }
    .btn-primary {
      background: linear-gradient(135deg, var(--brand-a), var(--brand-b));
      border: none;
      border-radius: 25px;
      padding: 10px 20px;
      font-weight: bold;
    }
    .btn-primary:hover {
      opacity: 0.95;
    }
    .form-control, .form-select {
      border-radius: 10px;
    }
    .invalid-feedback {
      font-size: 0.9em;
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="../dashboard/index.php">
      <i class="bi bi-stars"></i> Event Admin
      <span class="badge-soft">Utilisateurs</span>
    </a>
    <div class="ms-auto">
      <a href="indexUsers.php" class="btn btn-light btn-sm">
        <i class="bi bi-arrow-left"></i> Retour à la liste
      </a>
    </div>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6">

      <div class="card shadow-lg">
        <div class="card-header text-center">
          <i class="bi bi-people-fill"></i> <?= $editUser ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' ?>
        </div>
        <div class="card-body p-4">

          <form id="userForm" method="post" novalidate>
            <?php if ($editUser): ?>
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$editUser['id'] ?>">
            <?php else: ?>
              <input type="hidden" name="action" value="add">
            <?php endif; ?>

            <!-- Nom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-badge"></i> Nom</label>
              <input name="nom" id="nom" class="form-control" required
                     value="<?= htmlspecialchars($editUser['nom'] ?? '') ?>">
              <div class="invalid-feedback">Le nom doit contenir au moins 4 caractères.</div>
            </div>

            <!-- Prénom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person"></i> Prénom</label>
              <input name="prenom" id="prenom" class="form-control" required
                     value="<?= htmlspecialchars($editUser['prenom'] ?? '') ?>">
              <div class="invalid-feedback">Le prénom doit contenir au moins 4 caractères.</div>
            </div>

            <!-- Email -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-envelope"></i> Email</label>
              <input name="email" id="email" type="email" class="form-control" required
                     value="<?= htmlspecialchars($editUser['email'] ?? '') ?>">
              <div class="invalid-feedback">L'email doit contenir "@gmail.com".</div>
            </div>

            <!-- Rôle -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-gear"></i> Rôle</label>
              <select name="role" class="form-select" required>
                <?php
                  $roles = ['participant','organisateur','admin'];
                  $cur = $editUser['role'] ?? 'participant';
                  foreach ($roles as $r) {
                    $sel = $r === $cur ? 'selected' : '';
                    echo "<option $sel value=\"$r\">$r</option>";
                  }
                ?>
              </select>
            </div>

            <!-- Mot de passe -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock"></i> Mot de passe</label>
              <input type="password" name="password" id="password" class="form-control"
                     placeholder="<?= $editUser ? 'Laisser vide pour garder l\'ancien' : '' ?>">
              <div class="invalid-feedback">Le mot de passe doit contenir au moins 8 caractères.</div>
            </div>

            <div class="d-flex gap-2 mt-4">
              <button type="submit" class="btn btn-primary flex-grow-1">
                <?= $editUser ? '💾 Enregistrer' : '➕ Ajouter' ?>
              </button>
              <a href="indexUsers.php" class="btn btn-outline-secondary flex-grow-1">↩ Retour</a>
            </div>
          </form>

        </div>
      </div>

    </div>
  </div>
</div>

<script>
// Validation JS personnalisée
document.getElementById('userForm').addEventListener('submit', function(e) {
  let valid = true;

  const nom = document.getElementById('nom');
  if (nom.value.trim().length < 4) {
    nom.classList.add('is-invalid');
    valid = false;
  } else {
    nom.classList.remove('is-invalid');
  }

  const prenom = document.getElementById('prenom');
  if (prenom.value.trim().length < 4) {
    prenom.classList.add('is-invalid');
    valid = false;
  } else {
    prenom.classList.remove('is-invalid');
  }

  const email = document.getElementById('email');
  if (!email.value.includes('@gmail.com')) {
    email.classList.add('is-invalid');
    valid = false;
  } else {
    email.classList.remove('is-invalid');
  }

  const password = document.getElementById('password');
  <?php if (!$editUser): ?>
    if (password.value.trim().length < 8) {
      password.classList.add('is-invalid');
      valid = false;
    } else {
      password.classList.remove('is-invalid');
    }
  <?php else: ?>
    if (password.value.trim() !== '' && password.value.trim().length < 8) {
      password.classList.add('is-invalid');
      valid = false;
    } else {
      password.classList.remove('is-invalid');
    }
  <?php endif; ?>

  if (!valid) {
    e.preventDefault();
    e.stopPropagation();
  }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
