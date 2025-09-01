<?php
session_start();
require_once __DIR__ . '/../../../controllers/evenementController.php';
require_once __DIR__ . '/../../../controllers/organisateurController.php';

$ctl = new EvenementController();

if (isset($_GET['delete'])) {
    $ctl->delete((int)$_GET['delete']);
    header('Location: index.php?msg=' . urlencode('Événement supprimé.'));
    exit;
}

$q   = trim($_GET['q'] ?? '');
$tri = $_GET['tri'] ?? '';
$msg = $_GET['msg'] ?? '';

$events = $ctl->getAll();

if ($q !== '') {
    $events = array_filter($events, fn($e) =>
        stripos($e['nom'], $q) !== false || stripos($e['description'] ?? '', $q) !== false
    );
}

if ($tri === 'asc')  usort($events, fn($a,$b)=>strcmp($a['nom'],$b['nom']));
if ($tri === 'desc') usort($events, fn($a,$b)=>strcmp($b['nom'],$a['nom']));

// Déterminer le lien du logo selon le rôle
$role = strtolower($_SESSION['user']['role'] ?? '');
if ($role === 'admin') {
    $logoLink = "../dashboard/index.php";
} elseif ($role === 'organisateur') {
    $logoLink = "../organisateur/organisateur.php";
} else {
    $logoLink = "#";
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Gestion des événements — Event Admin</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root { --brand-a:#7c3aed; --brand-b:#ff4d88; }
    body {
      background: radial-gradient(900px 420px at 110% -10%, rgba(255,77,136,.07), transparent 60%),
                  radial-gradient(1100px 460px at -10% -20%, rgba(124,58,237,.08), transparent 60%),
                  #f8f9fa; min-height:100vh;
    }
    .navbar { background: linear-gradient(90deg, var(--brand-a), var(--brand-b)); }
    .navbar-brand { color:#fff!important; font-weight:700; letter-spacing:.3px; display:inline-flex; gap:.6rem; align-items:center; }
    .badge-soft { background:rgba(255,255,255,.15); color:#fff; border-radius:999px; padding:.25rem .6rem; }
    .card-elev { border:1px solid rgba(124,58,237,.12); border-radius:14px; box-shadow:0 10px 24px rgba(124,58,237,.08); }
    .btn-gradient { background:linear-gradient(90deg, var(--brand-a), var(--brand-b)); color:#fff; border:none; }
    .btn-gradient:hover { opacity:.95; color:#fff; }
    .table-hover tbody tr:hover { background:rgba(124,58,237,.04); }
    .empty { border:2px dashed rgba(124,58,237,.25); padding:2rem; border-radius:14px; text-align:center; background:#fff; }
    .thumb { width: 72px; height: 48px; object-fit: cover; border-radius: 6px; border:1px solid #eee; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="<?= htmlspecialchars($logoLink) ?>">
      <i class="bi bi-calendar-event"></i> Event Admin <span class="badge-soft">Événements</span>
    </a>
    <div class="ms-auto d-flex gap-2">
      <a href="addEvent.php" class="btn btn-light btn-sm">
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

  <div class="card card-elev p-3 mb-3">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-md-5">
        <label class="form-label fw-semibold">Recherche</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Nom ou description" value="<?= htmlspecialchars($q) ?>">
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
        <button type="submit" class="btn btn-gradient flex-grow-1"><i class="bi bi-funnel"></i> Appliquer</button>
        <a href="index.php" class="btn btn-outline-secondary flex-grow-1"><i class="bi bi-arrow-repeat"></i> Réinitialiser</a>
      </div>
    </form>
  </div>

  <div class="card card-elev p-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr>
            <th style="width:70px">Photo</th>
            <th style="width:60px">ID</th>
            <th>Nom</th>
            <th>Description</th>
            <th>Prix (€)</th>
            <th>Dates</th>
            <th class="text-center" style="width:140px">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!empty($events)): foreach ($events as $e): ?>
          <tr>
            <td>
              <?php
              $img = $e['image_url'] ?? '';
              $img = str_replace('\\', '/', $img); // normaliser Windows->URL
              $src = 'https://via.placeholder.com/144x96?text=No+Image';
              if ($img !== '') {
                  if (stripos($img, 'http://') === 0 || stripos($img, 'https://') === 0) {
                      $src = $img; // URL externe
                  } elseif (strpos($img, '/voyage/') === 0) {
                      $src = $img; // déjà absolu
                  } else {
                      // ex: "public/uploads/events/xxx.jpg" -> "/voyage/public/uploads/events/xxx.jpg"
                      $src = '/voyage/' . ltrim($img, '/');
                  }
              }
              ?>
              <img
                src="<?= htmlspecialchars($src) ?>"
                class="thumb"
                alt="<?= htmlspecialchars($e['nom']) ?>"
                onerror="this.onerror=null;this.src='https://via.placeholder.com/144x96?text=No+Image';">
            </td>
            <td class="fw-semibold">#<?= (int)$e['id'] ?></td>
            <td><?= htmlspecialchars($e['nom']) ?></td>
            <td><?= htmlspecialchars(mb_strimwidth($e['description'] ?? '', 0, 40, '...')) ?></td>
            <td><?= number_format((float)$e['prix'], 2, ',', ' ') ?> €</td>
            <td><?= htmlspecialchars($e['date_debut'] ?? '') ?> → <?= htmlspecialchars($e['date_fin'] ?? '') ?></td>
            <td class="text-center">
              <div class="btn-group btn-group-sm" role="group">
                <a href="addEvent.php?id=<?= (int)$e['id'] ?>" class="btn btn-outline-primary" title="Modifier"><i class="bi bi-pencil"></i></a>
                <a href="index.php?delete=<?= (int)$e['id'] ?>" onclick="return confirm('Supprimer cet événement ?')" class="btn btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></a>
              </div>
            </td>
          </tr>
        <?php endforeach; else: ?>
          <tr>
            <td colspan="7">
              <div class="empty">
                <div class="mb-2"><i class="bi bi-emoji-neutral fs-3 text-secondary"></i></div>
                <div class="fw-semibold">Aucun événement trouvé</div>
                <div class="text-secondary small">Essayez un autre mot-clé ou réinitialisez les filtres.</div>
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
