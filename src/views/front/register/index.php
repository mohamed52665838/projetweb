<?php
session_start();
if (isset($_SESSION['participant'])) {
    header("Location: ../home/index.php");
    exit();
}

require_once '../../../controllers/userController.php';
require_once '../../../models/User.php';

$ctl = new UsersController();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom     = trim($_POST['nom'] ?? '');
    $prenom  = trim($_POST['prenom'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $role    = 'participant';
    $password = $_POST['password'] ?? '';

    // Validation côté serveur
    if (strlen($nom) < 4)       $errors['nom'] = "Le nom doit contenir au moins 4 caractères.";
    if (strlen($prenom) < 4)    $errors['prenom'] = "Le prénom doit contenir au moins 4 caractères.";
    if (!str_contains($email, '@gmail.com')) $errors['email'] = "L'email doit contenir '@gmail.com'.";
    if (strlen($password) < 8)  $errors['password'] = "Le mot de passe doit contenir au moins 8 caractères.";

  if (empty($errors)) {
    try {
        $user = new User($nom, $prenom, $password, $role, $email);
        $ctl->add($user);

        // 🔹 Redirection vers login avec message
        header("Location: ../login/index.php?success=" . urlencode("✅ Compte créé avec succès. Vous pouvez maintenant vous connecter."));
        exit();

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { 
            $errors['email'] = "⚠️ Cet email est déjà utilisé. Veuillez en choisir un autre.";
        } else {
            $errors['db'] = "Une erreur s'est produite. Veuillez réessayer.";
        }
    }
}

}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Créer un compte — Event Manager</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body {
  background: linear-gradient(135deg, #eef2ff, #f8f9fa);
  min-height: 100vh;
}
.card {
  border-radius: 15px;
  border: none;
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}
.card-header {
  background: linear-gradient(135deg, #7c3aed, #ff4d88);
  color: white;
  font-size: 1.4rem;
  font-weight: bold;
}
.btn-gradient {
  background: linear-gradient(135deg, #7c3aed, #ff4d88);
  border: none;
  border-radius: 25px;
  font-weight: bold;
}
.btn-gradient:hover {
  background: linear-gradient(135deg, #6b2fc4, #e13f79);
}
.form-control {
  border-radius: 10px;
}
.invalid-feedback {
  font-size: 0.9em;
}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold text-primary" href="../home/index.php">
      <i class="bi bi-calendar-event"></i> EventPro
    </a>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-6">

      <div class="card">
        <div class="card-header text-center">
          <i class="bi bi-person-plus"></i> Créer un compte
        </div>
        <div class="card-body p-4">

          <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
          <?php endif; ?>
          <?php if (isset($errors['db'])): ?>
            <div class="alert alert-danger"><?= $errors['db'] ?></div>
          <?php endif; ?>

          <form id="registerForm" method="post" novalidate>

            <!-- Nom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-badge"></i> Nom</label>
              <input type="text" name="nom" id="nom" class="form-control <?= isset($errors['nom'])?'is-invalid':'' ?>" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['nom'] ?? "Le nom doit contenir au moins 4 caractères." ?></div>
            </div>

            <!-- Prénom -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person"></i> Prénom</label>
              <input type="text" name="prenom" id="prenom" class="form-control <?= isset($errors['prenom'])?'is-invalid':'' ?>" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['prenom'] ?? "Le prénom doit contenir au moins 4 caractères." ?></div>
            </div>

            <!-- Email -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-envelope"></i> Email</label>
              <input type="email" name="email" id="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['email'] ?? "L'email doit contenir '@gmail.com'." ?></div>
            </div>

            <!-- Rôle -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-person-gear"></i> Rôle</label>
              <input type="text" class="form-control" value="participant" disabled>
              <input type="hidden" name="role" value="participant">
            </div>

            <!-- Mot de passe -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock"></i> Mot de passe</label>
              <div class="input-group">
                <input type="password" name="password" id="password" class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>">
                <button type="button" class="btn btn-outline-secondary" id="togglePassword"><i class="bi bi-eye"></i></button>
              </div>
              <div class="invalid-feedback"><?= $errors['password'] ?? "Le mot de passe doit contenir au moins 8 caractères." ?></div>
            </div>

            <!-- Confirmation -->
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-lock-fill"></i> Confirmer le mot de passe</label>
              <div class="input-group">
                <input type="password" id="confirm_password" class="form-control">
                <button type="button" class="btn btn-outline-secondary" id="toggleConfirm"><i class="bi bi-eye"></i></button>
              </div>
              <div class="invalid-feedback">Les mots de passe ne correspondent pas.</div>
            </div>

<button type="submit" class="btn btn-gradient w-100">Créer le compte</button>

<!-- Lien se connecter -->
<div class="text-center mt-3">
  <small class="text-muted">
    Déjà un compte ? 
    <a href="../login/index.php" class="fw-semibold text-decoration-none text-primary">
      Se connecter
    </a>
  </small>
</div>
          </form>

        </div>
      </div>

    </div>
  </div>
</div>

<script>
// Voir / masquer mot de passe
document.getElementById('togglePassword').addEventListener('click', function() {
  const pwd = document.getElementById('password');
  const icon = this.querySelector('i');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye');
  icon.classList.toggle('bi-eye-slash');
});
document.getElementById('toggleConfirm').addEventListener('click', function() {
  const pwd = document.getElementById('confirm_password');
  const icon = this.querySelector('i');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye');
  icon.classList.toggle('bi-eye-slash');
});

// Validation JS
document.getElementById('registerForm').addEventListener('submit', function(e) {
  let valid = true;

  const nom = document.getElementById('nom');
  if (nom.value.trim().length < 4) { nom.classList.add('is-invalid'); valid = false; } else nom.classList.remove('is-invalid');

  const prenom = document.getElementById('prenom');
  if (prenom.value.trim().length < 4) { prenom.classList.add('is-invalid'); valid = false; } else prenom.classList.remove('is-invalid');

  const email = document.getElementById('email');
  if (!email.value.includes('@gmail.com')) { email.classList.add('is-invalid'); valid = false; } else email.classList.remove('is-invalid');

  const password = document.getElementById('password');
  if (password.value.trim().length < 8) { password.classList.add('is-invalid'); valid = false; } else password.classList.remove('is-invalid');

  const confirm = document.getElementById('confirm_password');
  if (confirm.value.trim() !== password.value.trim()) { confirm.classList.add('is-invalid'); valid = false; } else confirm.classList.remove('is-invalid');

  if (!valid) {
    e.preventDefault();
    e.stopPropagation();
  }
});
</script>
</body>
</html>
