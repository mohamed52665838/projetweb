<?php
// /voyage/src/views/front/participations/index.php
session_start();
if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}
$user = $_SESSION['user'];

require_once  '../../../../config/config.php';
require_once  '../../../controllers/participationController.php';

$pc = new ParticipationController();
$items = $pc->getByUser((int)$user['id']);

// Helpers
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fdate($s){ if(!$s) return '-'; try { return (new DateTime($s))->format('d/m/Y'); } catch(Throwable $e){ return e($s); } }

// Pour afficher les vignettes d'event depuis image_url
const EVENT_UPLOAD_WEB_BASE = '/voyage/public/uploads/events/';
const EVENT_PLACEHOLDER     = 'https://via.placeholder.com/800x500?text=Image+indisponible';
function event_img_src(?string $raw): string {
  $raw = trim((string)$raw);
  if ($raw === '') return EVENT_PLACEHOLDER;
  $raw = str_replace('\\','/',$raw);
  if (stripos($raw,'http://')===0 || stripos($raw,'https://')===0) return $raw;
  //if (isset($raw[0]) && $raw[0]==='/') return $raw;
  return EVENT_UPLOAD_WEB_BASE . rawurlencode(basename($raw));
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mes participations — EventPro</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root {
  --primary: #4f46e5;
  --secondary: #22c55e;
  --accent: #f97316;
  --light: #f8fafc;
  --dark: #1e293b;
}

body {
  background: linear-gradient(135deg, #f0f4ff, #f8f9fa);
  font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  min-height: 100vh;
}


.navbar {
  background: linear-gradient(90deg, #7c3aed, #ff4d88);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}


.navbar-brand {
 
  background: linear-gradient(90deg, #7c3aed, #ff4d88);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);

}

.card {
  border: none;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  height: 100%;
}

.card:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.card-img-top {
  height: 200px;
  object-fit: cover;
}

.event-date {
  position: absolute;
  top: 15px;
  right: 15px;
  background: rgba(0, 0, 0, 0.7);
  color: white;
  padding: 5px 10px;
  border-radius: 5px;
  font-size: 0.9rem;
}

.badge-status {
  padding: 6px 12px;
  border-radius: 20px;
  font-weight: 500;
}

.badge-en_attente {
  background: rgba(249, 115, 22, 0.15);
  color: #f97316;
}

.badge-accepte {
  background: rgba(34, 197, 94, 0.15);
  color: #22c55e;
}

.badge-annule {
  background: rgba(107, 114, 128, 0.15);
  color: #6b7280;
}

.btn-cancel {
  background: rgba(239, 68, 68, 0.1);
  color: #ef4444;
  border: none;
  border-radius: 8px;
  padding: 6px 12px;
  font-weight: 500;
  transition: all 0.3s ease;
}

.btn-cancel:hover {
  background: rgba(239, 68, 68, 0.2);
}

.header-section {
background: linear-gradient(90deg, #7c3aed, #ff4d88);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
  border-radius: 12px;
  padding: 20px;
  color: white;
  margin-bottom: 30px;
}

.empty-state {
  background: white;
  border-radius: 12px;
  padding: 40px 20px;
  text-align: center;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
}

.empty-state-icon {
  font-size: 4rem;
  color: #cbd5e1;
  margin-bottom: 20px;
}

.action-btn {
  background: linear-gradient(135deg, var(--primary), #6366f1);
  border: none;
  border-radius: 8px;
  padding: 10px 20px;
  font-weight: 500;
  color: white;
  transition: all 0.3s ease;
}

.action-btn:hover {
  background: linear-gradient(135deg, #4338ca, #4f46e5);
  color: white;
  transform: translateY(-2px);
}

.status-indicator {
  display: inline-block;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  margin-right: 8px;
}

.indicator-en_attente { background: #f97316; }
.indicator-accepte { background: #22c55e; }
.indicator-annule { background: #6b7280; }
</style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="/voyage/src/views/front/home/index.php">
      <i class="bi bi-calendar-event me-2"></i>EventPro
    </a>
    
    <div class="d-flex align-items-center">
      <div class="text-white me-3 d-none d-md-block">
        <span>Bonjour, <?= e($user['prenom']) ?></span>
      </div>
      <a href="/voyage/src/views/front/home/index.php" class="btn btn-outline-light btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Retour
      </a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <div class="header-section">
    <div class="row align-items-center">
      <div class="col-md-8">
        <h1 class="h2 mb-0"><i class="bi bi-ticket-perforated me-2"></i>Mes participations</h1>
        <p class="mb-0 mt-2 opacity-75">Vos événements réservés et demandes en cours</p>
      </div>
      <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <div class="d-inline-block bg-white text-primary px-3 py-2 rounded-pill">
          <i class="bi bi-person-circle me-1"></i><?= e($user['role']) ?>
        </div>
      </div>
    </div>
  </div>

  <?php if (!empty($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?= e($_GET['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>
  <?php if (!empty($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?= e($_GET['error']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center">
      <div class="me-3">
        <div class="d-flex align-items-center">
          <span class="status-indicator indicator-accepte"></span>
          <span class="me-3">Accepté</span>
        </div>
      </div>
      <div class="me-3">
        <div class="d-flex align-items-center">
          <span class="status-indicator indicator-en_attente"></span>
          <span class="me-3">En attente</span>
        </div>
      </div>
      <div>
        <div class="d-flex align-items-center">
          <span class="status-indicator indicator-annule"></span>
          <span>Annulé</span>
        </div>
      </div>
    </div>
    <div>
      <span class="badge bg-light text-dark fs-6 px-3 py-2">
        <i class="bi bi-calendar-check me-1"></i><?= count($items) ?> participation<?= count($items) > 1 ? 's' : '' ?>
      </span>
    </div>
  </div>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      <div class="empty-state-icon">
        <i class="bi bi-calendar-x"></i>
      </div>
      <h3 class="h4 mb-3">Aucune participation pour le moment</h3>
      <p class="text-muted mb-4">Vous n'avez encore participé à aucun événement. Parcourez notre catalogue et trouvez des événements passionnants !</p>
      <a href="/voyage/src/views/front/home/index.php" class="action-btn">
        <i class="bi bi-search me-1"></i>Explorer les événements
      </a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach($items as $p): ?>
        <?php
          $st = (string)($p['status'] ?? 'en_attente');
          $statusClass = "badge-$st";
        ?>
        <div class="col-12 col-md-6 col-lg-4">
          <div class="card h-100">
            <div class="position-relative">
              <img src="<?= e(event_img_src($p['image_url'] ?? '')) ?>" class="card-img-top" alt="<?= e($p['event_nom'] ?? 'Événement') ?>">
              <div class="event-date">
                <i class="bi bi-calendar me-1"></i><?= e(fdate($p['date_debut'] ?? '')) ?>
              </div>
            </div>
            
            <div class="card-body d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                  <h5 class="card-title mb-0"><?= e($p['event_nom'] ?? 'Événement') ?></h5>
                  <div class="text-muted small mt-1">
                    <i class="bi bi-geo-alt me-1"></i><?= e($p['lieu'] ?? 'Lieu non spécifié') ?>
                  </div>
                </div>
                <span class="badge-status <?= e($statusClass) ?>">
                  <span class="status-indicator indicator-<?= e($st) ?>"></span>
                  <?= str_replace('_',' ', e($st)) ?>
                </span>
              </div>
              
              <div class="mb-3">
                <p class="card-text text-muted small"><?= e(substr($p['description'] ?? 'Description non disponible', 0, 100)) ?>...</p>
              </div>
              
              <div class="mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div class="d-flex align-items-center">
                    <i class="bi bi-people me-2 text-primary"></i>
                    <span><?= (int)($p['nombre_participants'] ?? 0) ?> participant<?= (int)($p['nombre_participants'] ?? 0) > 1 ? 's' : '' ?></span>
                  </div>
                  <div class="text-end">
                    <span class="fw-bold"><?= e($p['prix'] ?? '0') ?> DT</span>
                  </div>
                </div>
                
                <div class="d-flex justify-content-between align-items-center">
                  <div class="text-muted small">
                    <i class="bi bi-clock me-1"></i>Inscrit le: <?= e(fdate($p['date_participation'] ?? '')) ?>
                  </div>
                  
                  <?php if ($st !== 'annule'): ?>
                    <form action="/voyage/src/controllers/participationCancel.php" method="post" class="m-0">
    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
    <button class="btn-cancel" type="submit">
      <i class="bi bi-x-circle me-1"></i> Annuler
    </button>
  </form>
<?php else: ?>
  <button class="btn-cancel" type="button" disabled title="Action indisponible">
    <i class="bi bi-dash-circle me-1"></i> Indisponible
  </button>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<footer class="bg-dark text-white py-5 mt-5">
  <div class="container">
    <div class="row">
      <div class="col-md-4 mb-4 mb-md-0">
        <h5 class="mb-3"><i class="bi bi-calendar-event me-2"></i>EventPro</h5>
        <p class="text-white-50">Votre plateforme pour découvrir et participer aux meilleurs événements près de chez vous.</p>
      </div>
      <div class="col-md-4 mb-4 mb-md-0">
        <h5 class="mb-3">Navigation</h5>
        <ul class="list-unstyled">
          <li class="mb-2"><a href="/voyage/src/views/front/home/index.php" class="text-white-50 text-decoration-none">Accueil</a></li>
          <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">Événements</a></li>
          <li class="mb-2"><a href="#" class="text-white-50 text-decoration-none">À propos</a></li>
          <li><a href="#" class="text-white-50 text-decoration-none">Contact</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h5 class="mb-3">Contact</h5>
        <ul class="list-unstyled text-white-50">
          <li class="mb-2"><i class="bi bi-envelope me-2"></i>contact@eventpro.com</li>
          <li class="mb-2"><i class="bi bi-telephone me-2"></i>+216 12 345 678</li>
          <li><i class="bi bi-geo-alt me-2"></i>Tunis, Tunisie</li>
        </ul>
      </div>
    </div>
    <hr class="my-4 bg-white-20">
    <div class="text-center text-white-50">
      &copy; <?= date('Y') ?> EventPro. Tous droits réservés.
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Animation de confirmation pour l'annulation
document.querySelectorAll('.btn-cancel').forEach(button => {
  button.addEventListener('click', function(e) {
    e.preventDefault();
    const form = this.closest('form');
    const eventName = this.closest('.card').querySelector('.card-title').textContent;
    
    // Animation de confirmation
    const originalText = this.innerHTML;
    this.innerHTML = '<i class="bi bi-check-circle me-1"></i> Confirmation...';
    this.disabled = true;
    
    setTimeout(() => {
      form.submit();
    }, 1000);
  });
});
</script>
</body>
</html>