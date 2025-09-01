<?php
session_start();

require_once '../../../models/User.php';
require_once '../../../controllers/userController.php';

$ctl = new UsersController();

// ---- DELETE (redirection pour éviter re-submit) ----
if (isset($_GET['delete'])) {
    $ctl->delete((int)$_GET['delete']);
    header('Location: indexUsers.php?msg=' . urlencode('Utilisateur supprimé.'));
    exit;
}
$role = strtolower($_SESSION['user']['role'] ?? '');
if ($role === 'admin') {
    $logoLink = "../dashboard/index.php"; // dashboard admin
 }
// ---- Filtres ----
$q   = trim($_GET['q'] ?? '');
$tri = $_GET['tri'] ?? '';           // 'asc' | 'desc' | ''
$msg = $_GET['msg'] ?? '';

if ($q !== '') {
    $users = $ctl->searchByName($q);
} else {
    $stmt  = $ctl->getUsersTri($tri);
    $users = $stmt instanceof PDOStatement ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Gestion des utilisateurs — Event Admin</title>
<meta name="viewport" content="width=device-width,initial-scale=1">

<!-- Bootstrap + Icons -->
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
    color: #fff !important; font-weight: 700; letter-spacing: .3px;
    display: inline-flex; gap: .6rem; align-items: center;
  }
  .badge-soft {
    background: rgba(255,255,255,.15); color: #fff; border-radius: 999px; padding: .25rem .6rem;
  }
  .card-elev {
    border: 1px solid rgba(124,58,237,.12);
    border-radius: 14px;
    box-shadow: 0 10px 24px rgba(124,58,237,.08);
  }
  .btn-gradient {
    background: linear-gradient(90deg, var(--brand-a), var(--brand-b));
    color: #fff; border: none;
  }
  .btn-gradient:hover { opacity: .95; color: #fff; }
  .table thead th { font-weight: 600; }
  .table-hover tbody tr:hover { background: rgba(124,58,237,.04); }
  .badge-role { font-weight: 600; letter-spacing: .2px; }
  .badge-admin { background: #ffe3e3; color: #c1121f; }
  .badge-org   { background: #fff3cd; color: #664d03; }
  .badge-part  { background: #e7eaf6; color: #343a40; }
  .empty {
    border: 2px dashed rgba(124,58,237,.25);
    padding: 2rem; border-radius: 14px; text-align: center; background: #fff;
  }
  .filter-chip {
    display: inline-flex; align-items: center; gap: .35rem;
    background: #fff; border: 1px solid #e9ecef; border-radius: 999px;
    padding: .35rem .7rem; font-size: .85rem; color: #6c757d;
  }
</style>
</head>
<body>

<!-- Navbar (sans image) -->
<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="<?= htmlspecialchars($logoLink) ?>">
      <i class="bi bi-calendar-event"></i> Event Admin 
      <span class="badge-soft">Événements</span>
    </a>
    <div class="ms-auto d-flex gap-2">
      <a href="addUser.php" class="btn btn-light btn-sm">
        <i class="bi bi-plus-circle"></i> Ajouter
      </a>
    </div>
  </div>
</nav>

<div class="container py-4">

  <?php if ($msg): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($msg) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Barre de filtres -->
  <div class="card card-elev p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label fw-semibold">Recherche</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Nom / Prénom"
                 value="<?= htmlspecialchars($q) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Tri par nom</label>
        <select name="tri" class="form-select">
          <option value="">Par défaut</option>
          <option value="asc"  <?= $tri==='asc'?'selected':''; ?>>A → Z</option>
          <option value="desc" <?= $tri==='desc'?'selected':''; ?>>Z → A</option>
        </select>
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-gradient flex-grow-1">
          <i class="bi bi-funnel"></i> Appliquer
        </button>
        <a href="indexUsers.php" class="btn btn-outline-secondary flex-grow-1">
          <i class="bi bi-arrow-repeat"></i> Réinitialiser
        </a>
      </div>
    </form>

    <!-- Petits raccourcis de tri -->
    <div class="mt-2 d-flex align-items-center gap-2">
      <span class="text-secondary small">Raccourcis :</span>
      <a class="filter-chip" href="?tri=asc<?= $q!=='' ? '&q='.urlencode($q):'' ?>">
        <i class="bi bi-caret-up-fill"></i> A → Z
      </a>
      <a class="filter-chip" href="?tri=desc<?= $q!=='' ? '&q='.urlencode($q):'' ?>">
        <i class="bi bi-caret-down-fill"></i> Z → A
      </a>
    </div>
  </div>

  <!-- Tableau -->
  <div class="card card-elev p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th style="width:80px">ID</th>
            <th>Nom</th>
            <th>Prénom</th>
            <th>Email</th>
            <th style="width:140px">Rôle</th>
            <th class="text-center" style="width:140px">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!empty($users)): ?>
          <?php foreach ($users as $u): ?>
            <tr>
              <td class="fw-semibold">#<?= (int)$u['id'] ?></td>
              <td><?= htmlspecialchars($u['nom']) ?></td>
              <td><?= htmlspecialchars($u['prenom']) ?></td>
              <td><?= htmlspecialchars($u['email']) ?></td>
              <td>
                <?php
                  $role = strtolower($u['role']);
                  $cls = $role === 'admin' ? 'badge-admin' : ($role === 'organisateur' ? 'badge-org' : 'badge-part');
                ?>
                <span class="badge badge-role <?= $cls ?> text-capitalize"><?= htmlspecialchars($u['role']) ?></span>
              </td>
              <td class="text-center">
                <div class="btn-group btn-group-sm" role="group">
                  <a href="addUser.php?id=<?= (int)$u['id'] ?>" class="btn btn-outline-primary" title="Modifier">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="indexUsers.php?delete=<?= (int)$u['id'] ?>"
                     onclick="return confirm('Supprimer cet utilisateur ?')" 
                     class="btn btn-outline-danger" title="Supprimer">
                    <i class="bi bi-trash"></i>
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6">
              <div class="empty">
                <div class="mb-2"><i class="bi bi-emoji-neutral fs-3 text-secondary"></i></div>
                <div class="fw-semibold">Aucun résultat</div>
                <div class="text-secondary small">Essayez un autre nom / prénom, ou réinitialisez les filtres.</div>
              </div>
            </td>
          </tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
