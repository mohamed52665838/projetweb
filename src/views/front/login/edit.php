<?php
// /voyage/src/views/front/profile/edit.php
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}

$u = $_SESSION['user'];
$nom     = $u['nom']    ?? '';
$prenom  = $u['prenom'] ?? '';
$email   = $u['email']  ?? '';
$role    = $u['role']   ?? 'participant';




// Après session_start() et la vérif de connexion
$role = strtolower($_SESSION['user']['role'] ?? 'participant');

switch ($role) {
  case 'admin':
    $logoHref   = '/voyage/src/views/back/dashboard/index.php';
    $backHref   = '/voyage/src/views/back/dashboard/index.php';
    break;

  case 'organisateur':
    $logoHref   = '/voyage/src/views/back/organisateur/organisateur.php';
    $backHref   = '/voyage/src/views/back/organisateur/organisateur.php';
    break;

  case 'participant':
  default:
    $logoHref   = '/voyage/src/views/front/home/index.php';
    $backHref   = '/voyage/src/views/front/home/index.php';
    break;
}


function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Modifier le profil — EventPro</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root { --brand-a:#7c3aed; --brand-b:#ff4d88; --ink:#0f172a; --muted:#6b7280; }
body { background: radial-gradient(1000px 420px at 120% -15%, rgba(255,77,136,.08), transparent 60%),
                  radial-gradient(1200px 500px at -10% -20%, rgba(124,58,237,.09), transparent 60%), #f6f7fb; }
.topbar {
  background: linear-gradient(90deg, var(--brand-a), var(--brand-b));
  color:#fff;
}
.brand { font-weight:700; letter-spacing:.3px; color:#fff!important; }
.card-pro {
  border: 1px solid rgba(124,58,237,.12);
  border-radius: 18px;
  box-shadow: 0 16px 38px rgba(124,58,237,.12);
}
.section-title { font-weight: 700; color: var(--ink); }
.help { color: var(--muted); font-size: .9rem; }
.badge-role { background: rgba(124,58,237,.12); color:#6b21a8; border-radius: 999px; }
.btn-grad { background: linear-gradient(90deg, var(--brand-a), var(--brand-b)); color: #fff; border: none; }
.btn-grad:hover { opacity: .95; color:#fff; }
.form-control, .form-select { border-radius: 12px; }
.input-icon { position: absolute; left:.9rem; top:50%; transform:translateY(-50%); color:#9ca3af; }
.input-with-icon { padding-left: 2.3rem; }
.strength-bar { height:8px; border-radius:999px; background:#e5e7eb; overflow:hidden; }
.strength-bar > span { display:block; height:100%; width:0; background:linear-gradient(90deg,#ef4444,#f59e0b,#10b981); transition:width .25s ease; }
.nav-pills .nav-link { border-radius: 999px; }
.preview-name { font-weight:700; color:var(--ink); }
</style>
</head>
<body>

<!-- Top bar -->
<header class="topbar py-3">
  <div class="container d-flex align-items-center justify-content-between">
<a class="navbar-brand brand d-flex align-items-center gap-2" href="<?= htmlspecialchars($logoHref) ?>">
      <i class="bi bi-calendar-event"></i> EventPro
    </a>
    <div class="d-none d-md-flex align-items-center gap-3">
      <span class="small">Connecté : <strong><?= e($prenom . ' ' . $nom) ?></strong></span>
<a href="<?= htmlspecialchars($backHref) ?>" class="btn btn-light btn-sm">
        <i class="bi bi-arrow-left"></i> Retour
      </a>
    </div>
  </div>
</header>

<!-- Fil d’Ariane -->
<nav class="bg-white border-bottom">
  <div class="container py-2">
    <ol class="breadcrumb m-0 small">
<li class="breadcrumb-item"><a href="<?= htmlspecialchars($logoHref) ?>">Accueil</a></li>
      <li class="breadcrumb-item active" aria-current="page">Modifier le profil</li>
    </ol>
  </div>
</nav>

<div class="container py-4 py-md-5">
  <div class="row g-4">
    <!-- Col gauche : résumé compte -->
    <div class="col-lg-4">
      <div class="card card-pro p-4">
        <div class="d-flex align-items-center gap-3">
          <img src="https://api.dicebear.com/7.x/initials/svg?seed=<?= urlencode(trim($prenom.' '.$nom)) ?>" class="rounded-circle" alt="avatar" style="width:64px;height:64px;">
          <div>
            <div class="preview-name" id="previewName"><?= e(trim($prenom.' '.$nom)) ?></div>
            <div class="small text-muted" id="previewEmail"><?= e($email) ?></div>
          </div>
        </div>

        <div class="mt-3">
          <span class="badge badge-role px-3 py-2"><i class="bi bi-shield-check me-1"></i> Rôle : <?= e(ucfirst($role)) ?></span>
        </div>

        <hr class="my-4">

        <ul class="list-unstyled m-0 small text-muted">
          <li class="mb-2"><i class="bi bi-check2-circle text-success me-1"></i> Données protégées</li>
          <li class="mb-2"><i class="bi bi-check2-circle text-success me-1"></i> Connexion sécurisée</li>
          <li><i class="bi bi-check2-circle text-success me-1"></i> Historique des changements (back-office)</li>
        </ul>
      </div>
    </div>

    <!-- Col droite : formulaire -->
    <div class="col-lg-8">
      <div class="card card-pro p-4 p-md-5">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
          <h2 class="section-title m-0">Modifier mes informations</h2>
          <ul class="nav nav-pills">
            <li class="nav-item"><button class="nav-link active" id="tab-info" data-bs-toggle="pill" data-bs-target="#pane-info" type="button"><i class="bi bi-person-lines-fill me-1"></i> Informations</button></li>
            <li class="nav-item"><button class="nav-link" id="tab-security" data-bs-toggle="pill" data-bs-target="#pane-security" type="button"><i class="bi bi-shield-lock me-1"></i> Sécurité</button></li>
          </ul>
        </div>

        <hr class="my-4">

        <?php if (isset($_GET['success'])): ?>
          <div class="alert alert-success d-flex align-items-center" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            <div><?= e($_GET['success']) ?></div>
          </div>
        <?php endif; ?>
        <?php if (isset($_GET['error'])): ?>
          <div class="alert alert-danger d-flex align-items-center" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <div><?= e($_GET['error']) ?></div>
          </div>
        <?php endif; ?>

        <form method="post" action="/voyage/src/controllers/editProfilController.php" id="profileForm" novalidate class="mt-2">

          <div class="tab-content">
            <!-- Onglet Informations -->
            <div class="tab-pane fade show active" id="pane-info" role="tabpanel" aria-labelledby="tab-info">
              <div class="row g-3">
                <div class="col-md-6 position-relative">
                  <label class="form-label">Nom</label>
                  <span class="input-icon"><i class="bi bi-person-badge"></i></span>
                  <input type="text" name="nom" id="nom" class="form-control input-with-icon" value="<?= e($nom) ?>" required>
                  <div class="invalid-feedback">Le nom doit contenir au moins 2 caractères.</div>
                </div>

                <div class="col-md-6 position-relative">
                  <label class="form-label">Prénom</label>
                  <span class="input-icon"><i class="bi bi-person"></i></span>
                  <input type="text" name="prenom" id="prenom" class="form-control input-with-icon" value="<?= e($prenom) ?>" required>
                  <div class="invalid-feedback">Le prénom doit contenir au moins 2 caractères.</div>
                </div>

                <div class="col-12 position-relative">
                  <label class="form-label">Email</label>
                  <span class="input-icon"><i class="bi bi-envelope"></i></span>
                  <input type="email" name="email" id="email" class="form-control input-with-icon" value="<?= e($email) ?>" required>
                  <div class="invalid-feedback">Veuillez entrer un email valide.</div>
                </div>

                <div class="col-12">
                  <label class="form-label">Rôle</label>
                  <input type="text" class="form-control" value="<?= e(ucfirst($role)) ?>" disabled>
                  <div class="form-text help">Le rôle est géré par l’administrateur.</div>
                </div>
              </div>
            </div>

            <!-- Onglet Sécurité -->
            <div class="tab-pane fade" id="pane-security" role="tabpanel" aria-labelledby="tab-security">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Nouveau mot de passe (optionnel)</label>
                  <div class="input-group">
                    <input type="password" name="password" id="password" class="form-control" placeholder="Laisser vide pour ne pas changer">
                    <button type="button" class="btn btn-outline-secondary" id="togglePassword"><i class="bi bi-eye"></i></button>
                  </div>
                  <div class="form-text help">Au moins 8 caractères si vous souhaitez le changer.</div>
                  <div class="strength-bar mt-2"><span id="pwdBar"></span></div>
                </div>

                <div class="col-12">
                  <label class="form-label">Confirmer le mot de passe</label>
                  <div class="input-group">
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Confirmez le mot de passe">
                    <button type="button" class="btn btn-outline-secondary" id="toggleConfirm"><i class="bi bi-eye"></i></button>
                  </div>
                  <div class="invalid-feedback">La confirmation ne correspond pas.</div>
                </div>
              </div>
            </div>
          </div>

          <hr class="my-4">
          <div class="d-flex flex-column flex-sm-row gap-2">
            <button type="submit" class="btn btn-grad px-4">
              <i class="bi bi-save me-1"></i> Enregistrer les modifications
            </button>
            <a href="/voyage/src/views/front/participant/index.php" class="btn btn-outline-secondary px-4">
              <i class="bi bi-x-circle me-1"></i> Annuler
            </a>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<!-- Toasts (affichent aussi les messages via JS si besoin) -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1080">
  <div id="toastMsg" class="toast align-items-center text-white bg-dark border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="toastBody">—</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Eye toggles
document.getElementById('togglePassword').addEventListener('click', function() {
  const inp = document.getElementById('password');
  const i = this.querySelector('i');
  inp.type = inp.type === 'password' ? 'text' : 'password';
  i.classList.toggle('bi-eye'); i.classList.toggle('bi-eye-slash');
});
document.getElementById('toggleConfirm').addEventListener('click', function() {
  const inp = document.getElementById('confirm_password');
  const i = this.querySelector('i');
  inp.type = inp.type === 'password' ? 'text' : 'password';
  i.classList.toggle('bi-eye'); i.classList.toggle('bi-eye-slash');
});

// Live preview nom/email
const nomEl = document.getElementById('nom');
const prenomEl = document.getElementById('prenom');
const mailEl = document.getElementById('email');
const pvName = document.getElementById('previewName');
const pvEmail = document.getElementById('previewEmail');

function updatePreview(){
  const n = nomEl.value.trim();
  const p = prenomEl.value.trim();
  pvName.textContent = (p + ' ' + n).trim() || 'Utilisateur';
  pvEmail.textContent = mailEl.value.trim() || 'email@exemple.com';
}
[nomEl, prenomEl, mailEl].forEach(el => el.addEventListener('input', updatePreview));

// Strength indicator
const pwd = document.getElementById('password');
const bar = document.getElementById('pwdBar');
// pwd.addEventListener('input', function(){
//   const v = pwd.value || '';
//   //let score = 0;
//   if (v.length >= 8) score++;
//   // if (/[A-Z]/.test(v)) score++;
//   // if (/[0-9]/.test(v)) score++;
//   // if (/[^A-Za-z0-9]/.test(v)) score++;
//   // // 0..4 → %
//   // const pct = [0,25,50,75,100][score];
//   // bar.style.width = pct + '%';
// });

// Validation front
document.getElementById('profileForm').addEventListener('submit', function(e){
  let ok = true;

  if (nomEl.value.trim().length < 2) { nomEl.classList.add('is-invalid'); ok = false; } else nomEl.classList.remove('is-invalid');
  if (prenomEl.value.trim().length < 2) { prenomEl.classList.add('is-invalid'); ok = false; } else prenomEl.classList.remove('is-invalid');

  if (!mailEl.value.includes('@') || !mailEl.value.includes('.')) {
    mailEl.classList.add('is-invalid'); ok = false;
  } else mailEl.classList.remove('is-invalid');

  const pwdV = pwd.value.trim();
  const cfm  = document.getElementById('confirm_password').value.trim();
  if (pwdV !== '') {
    if (pwdV.length < 8) ok = false;
    if (pwdV !== cfm) { document.getElementById('confirm_password').classList.add('is-invalid'); ok = false; }
    else document.getElementById('confirm_password').classList.remove('is-invalid');
  } else {
    document.getElementById('confirm_password').classList.remove('is-invalid');
  }

  if (!ok) { e.preventDefault(); e.stopPropagation(); }
});

// Toast helper (si tu veux afficher un message côté client)
(function(){
  const params = new URLSearchParams(location.search);
  const ok = params.get('success');
  const err = params.get('error');
  if (ok || err) {
    const toastEl = document.getElementById('toastMsg');
    const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
    const body = document.getElementById('toastBody');
    if (ok) {
      toastEl.classList.remove('bg-dark','bg-danger');
      toastEl.classList.add('bg-success');
      body.textContent = ok;
    } else {
      toastEl.classList.remove('bg-dark','bg-success');
      toastEl.classList.add('bg-danger');
      body.textContent = err;
    }
    toast.show();
  }
})();
</script>
</body>
</html>
