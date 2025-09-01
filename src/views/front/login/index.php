<?php
session_start();

// ✅ si déjà connecté on va direct vers Home
if (isset($_SESSION['user'])) {
    header("Location: /voyage/src/views/front/home/index.php");
    exit();
}

// NE PAS require le contrôleur ici (on postera vers lui)
$errors = [];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Connexion — EventPro</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #eef2ff, #f8f9fa); min-height: 100vh; }
.card { border-radius: 15px; border: none; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
.card-header { background: linear-gradient(135deg, #7c3aed, #ff4d88); color: white; font-size: 1.4rem; font-weight: bold; }
.btn-gradient { background: linear-gradient(135deg, #7c3aed, #ff4d88); border: none; border-radius: 25px; font-weight: bold; }
.btn-gradient:hover { background: linear-gradient(135deg, #6b2fc4, #e13f79); }
.form-control { border-radius: 10px; }
.invalid-feedback { font-size: 0.9em; }
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold text-primary" href="/voyage/src/views/front/home/index.php">
      <i class="bi bi-calendar-event"></i> EventPro
    </a>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-5">
      <div class="card">
        <div class="card-header text-center">
          <i class="bi bi-box-arrow-in-right"></i> Connexion
        </div>
        <div class="card-body p-4">

          <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
          <?php endif; ?>
          <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
          <?php endif; ?>

          <!-- ✅ On poste vers le contrôleur en chemin ABSOLU -->
          <form id="loginForm" method="post" action="/voyage/src/controllers/loginController.php" novalidate>

            <div class="mb-3">
              <label for="email" class="form-label"><i class="bi bi-envelope"></i> Email</label>
              <input type="email" name="email" id="email"
                class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
              <div class="invalid-feedback"><?= $errors['email'] ?? "Veuillez entrer un email valide." ?></div>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label"><i class="bi bi-lock"></i> Mot de passe</label>
              <div class="input-group">
                <input type="password" name="password" id="password"
                  class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>">
                <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
              <div class="invalid-feedback"><?= $errors['password'] ?? "Le mot de passe doit contenir au moins 8 caractères." ?></div>
            </div>

            <div class="d-flex justify-content-between mb-3">
              <div class="form-check">
                <input type="checkbox" name="remember" class="form-check-input" id="remember">
                <label for="remember" class="form-check-label">Se souvenir de moi</label>
              </div>
              <a href="#" class="text-primary">Mot de passe oublié ?</a>
            </div>

            <button type="submit" class="btn btn-gradient w-100 py-2">Se connecter</button>
          </form>

          <div class="mt-4 text-center">
            <p>Pas de compte ? <a href="/voyage/src/views/front/register/index.php" class="text-primary fw-bold">Créer un compte</a></p>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Voir / masquer mot de passe
document.getElementById('togglePassword').addEventListener('click', function() {
  const pwd = document.getElementById('password');
  const icon = this.querySelector('i');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('bi-eye');
  icon.classList.toggle('bi-eye-slash');
});

// Validation JS
document.getElementById('loginForm').addEventListener('submit', function(e) {
  let valid = true;

  const email = document.getElementById('email');
  if (!email.value || !email.value.includes('@') || !email.value.includes('.')) {
    email.classList.add('is-invalid');
    valid = false;
  } else {
    email.classList.remove('is-invalid');
  }

  const password = document.getElementById('password');
  if (password.value.trim().length < 8) {
    password.classList.add('is-invalid');
    valid = false;
  } else {
    password.classList.remove('is-invalid');
  }

  if (!valid) {
    e.preventDefault();
    e.stopPropagation();
  }
});
</script>
</body>
</html>
