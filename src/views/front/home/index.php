<?php
// /voyage/src/views/front/participant/index.php
session_start();
require_once '../../../../config/config.php';
require_once '../../../controllers/evenementController.php';

/* --------- Sécurité : uniquement participant --------- */
if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}
if (strtolower($_SESSION['user']['role'] ?? '') !== 'participant') {
  header("Location: /voyage/src/views/back/dashboard/index.php");
  exit();
}

$u        = $_SESSION['user'];
$prenom   = trim($u['prenom'] ?? 'Participant');
$nom      = trim($u['nom'] ?? '');
$fullName = trim($prenom . ' ' . $nom);

$ctl    = new EvenementController();
$events = $ctl->getAll(); // ou $ctl->getUpcoming()

/* ---------------- Helpers ---------------- */
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fnum($n){ return number_format((float)$n, 2, ',', ' '); }
function fdate($s){
  if(!$s) return '-';
  try { return (new DateTime($s, new DateTimeZone('Africa/Tunis')))->format('d/m/Y'); }
  catch(Throwable $e){ return e($s); }
}
function isSoon($date){
  try {
    $now  = new DateTime('today', new DateTimeZone('Africa/Tunis'));
    $d    = new DateTime($date, new DateTimeZone('Africa/Tunis'));
    $diff = (int)$now->diff($d)->format('%r%a');
    return $diff >= 0 && $diff <= 14;
  } catch(Throwable $e){ return false; }
}
function isOngoing($start, $end){
  try{
    $now = new DateTime('now', new DateTimeZone('Africa/Tunis'));
    $ds  = new DateTime($start ?? '', new DateTimeZone('Africa/Tunis'));
    $de  = new DateTime($end   ?? '', new DateTimeZone('Africa/Tunis'));
    return $ds <= $now && $now <= $de;
  } catch(Throwable $e){ return false; }
}

$fallbackImage = 'https://via.placeholder.com/800x500?text=Image+indisponible';

/* (Facultatif) calcul min/max prix si tu veux les réutiliser ailleurs */
// $minPrice = 0.00; $maxPrice = 0.00;
// if ($events) {
//   $prices   = array_map(fn($ev)=> (float)($ev['prix'] ?? 0), $events);
//   $minPrice = min($prices);
//   $maxPrice = max($prices);
// }
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Accueil — Participant | EventPro</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root{
  --brand-a:#7c3aed; /* violet */
  --brand-b:#ff4d88; /* rose */
  --ink-700:#334155;
}
body{
  background:
    radial-gradient(900px 420px at 110% -10%, rgba(255,77,136,.07), transparent 60%),
    radial-gradient(1100px 460px at -10% -20%, rgba(124,58,237,.08), transparent 60%),
    #f8f9fa;
  min-height:100vh;
}
.navbar-gradient{ background: linear-gradient(90deg, var(--brand-a), var(--brand-b)); }
.brand{ color:#fff!important; font-weight:700; letter-spacing:.3px; display:inline-flex; gap:.6rem; align-items:center; }
.badge-soft{ background:rgba(124,58,237,.10); color:#5b21b6; border-radius:999px; }
.btn-gradient{ background:linear-gradient(90deg, var(--brand-a), var(--brand-b)); color:#fff; border:none; }
.btn-gradient:hover{ opacity:.95; color:#fff; }
.card-elev{ border:1px solid rgba(124,58,237,.12); border-radius:16px; box-shadow:0 12px 28px rgba(124,58,237,.10); }
.card-lift{ transition: transform .15s ease, box-shadow .15s ease; }
.card-lift:hover{ transform: translateY(-3px); box-shadow:0 16px 36px rgba(124,58,237,.16); }
.event-img{ height: 190px; object-fit:cover; border-top-left-radius:16px; border-top-right-radius:16px; }
.ribbon{
  position:absolute; top:10px; left:10px; padding:.35rem .6rem; font-size:.75rem;
  border-radius:999px; color:#fff; background:linear-gradient(90deg, #22c55e, #16a34a);
  box-shadow:0 4px 10px rgba(22,163,74,.25);
}
.ribbon.soon{ background:linear-gradient(90deg, #f59e0b, #f97316); box-shadow:0 4px 10px rgba(249,115,22,.25); }
.ribbon.now{ background:linear-gradient(90deg, #06b6d4, #0ea5e9); box-shadow:0 4px 10px rgba(14,165,233,.25); }
.footer-gradient{ background:linear-gradient(90deg, #111827, #0b1220); color:#d1d5db; }
.avatar{ width:40px; height:40px; border-radius:50%; object-fit:cover; }
.empty{
  border: 2px dashed rgba(124,58,237,.25); border-radius:14px; background:#fff; padding:2.2rem; text-align:center;
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-gradient shadow-sm sticky-top">
  <div class="container">
    <a class="navbar-brand brand" href="#">
      <i class="bi bi-calendar-event"></i> EventPro
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link text-white-50" href="#">Accueil</a></li>
        <li class="nav-item"><a class="nav-link text-white-50" href="#evenements">Événements</a></li>
        <li class="nav-item"><a class="nav-link text-white-50" href="#contact">Contact</a></li>
        <li class="nav-item"><a class="nav-link text-white-50" href="/voyage/src/views/front/participations/index.php">Mes participations</a></li>
      </ul>

      <!-- Profil -->
      <div class="d-flex align-items-center gap-3">
        <span class="text-white fw-semibold d-none d-md-inline">Bonjour, <?= e($prenom) ?> 👋</span>
        <div class="dropdown">
          <button class="btn btn-light btn-sm d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
            <img class="avatar" src="https://api.dicebear.com/7.x/initials/svg?seed=<?= urlencode($fullName ?: 'User') ?>" alt="avatar">
            <span class="d-none d-sm-inline"><?= e($prenom) ?></span>
            <i class="bi bi-chevron-down"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><h6 class="dropdown-header">Connecté en tant que</h6></li>
            <li class="dropdown-item-text small"><?= e($fullName) ?> — <span class="badge bg-secondary">Participant</span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="/voyage/src/views/front/participations/index.php"><i class="bi bi-ticket-perforated me-2"></i>Mes participations</a></li>
            <li><a class="dropdown-item" href="/voyage/src/views/front/login/edit.php"><i class="bi bi-person-gear me-2"></i>Modifier le profil</a></li>
            <li>
              <form action="/voyage/src/controllers/logoutController.php" method="POST" class="m-0">
                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Se déconnecter</button>
              </form>
            </li>
          </ul>
        </div>
      </div>

    </div>
  </div>
</nav>

<!-- HERO -->
<section class="py-5">
  <div class="container">
    <div class="p-4 p-md-5 bg-white rounded-4 card-elev">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <h1 class="fw-bold mb-2">Bienvenue, <?= e($prenom) ?> !</h1>
          <p class="text-secondary mb-3">Découvrez les événements et inscrivez-vous en 1 clic.</p>
          <span class="badge badge-soft px-3 py-2"><i class="bi bi-lightning-charge-fill me-1"></i>Nouveautés chaque semaine</span>
        </div>
        <div class="col-lg-4 text-center">
          <img src="/voyage/src/views/front/participant/assets/hero.jpg"
               onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1531058020387-3be344556be6?q=80&w=1600&auto=format&fit=crop';"
               class="img-fluid rounded-3 shadow-sm" alt="Events">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- EVENTS GRID (sans recherche/tri/like) -->
<section id="evenements" class="pb-5">
  <div class="container">
    <?php if (!empty($events)): ?>
      <div id="cardsWrap" class="row g-4">
        <?php foreach ($events as $ev):
          $name   = $ev['nom'] ?? '';
          $desc   = $ev['description'] ?? '';
          $px     = (float)($ev['prix'] ?? 0);
          $d1     = $ev['date_debut'] ?? null;
          $d2     = $ev['date_fin'] ?? null;

          // Reconstruire l'URL image depuis image_url (DB)
          $rawImg = str_replace('\\','/', $ev['image_url'] ?? '');
          if ($rawImg === '') {
            $img = $fallbackImage;
          } elseif (stripos($rawImg, 'http://') === 0 || stripos($rawImg, 'https://') === 0) {
            $img = $rawImg; // URL externe
          } elseif (strpos($rawImg, '/voyage/') === 0) {
            $img = $rawImg; // déjà absolu
          } else {
            $img = '/voyage/' . ltrim($rawImg, '/'); // ex: public/uploads/events/xxx.jpg
          }

          $soon   = isSoon($d1);
          $now    = isOngoing($d1,$d2);
        ?>
        <div class="col-12 col-sm-6 col-lg-4">
          <div class="card card-elev card-lift h-100 position-relative">
            <?php if ($now): ?>
              <span class="ribbon now"><i class="bi bi-broadcast-pin me-1"></i>En cours</span>
            <?php elseif ($soon): ?>
              <span class="ribbon soon"><i class="bi bi-hourglass-split me-1"></i>Bientôt</span>
            <?php endif; ?>

            <img src="<?= e($img) ?>" alt="<?= e($name) ?>" class="event-img"
                 onerror="this.onerror=null;this.src='<?= e($fallbackImage) ?>';">

            <div class="card-body d-flex flex-column">
              <h5 class="card-title mb-1"><?= e($name) ?></h5>
              <div class="text-secondary small mb-2">
                <i class="bi bi-calendar2-week me-1"></i><?= fdate($d1) ?> → <?= fdate($d2) ?>
              </div>
              <p class="card-text text-muted flex-grow-1"><?= e(mb_strimwidth($desc,0,140,'…','UTF-8')) ?></p>

              <div class="d-flex align-items-center justify-content-between mt-2">
                <div class="fw-semibold h5 m-0"><?= fnum($px) ?> <small class="text-muted">DT</small></div>
                <button type="button"
                        class="btn btn-gradient btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#participerModal"
                        data-event-id="<?= (int)$ev['id'] ?>"
                        data-event-name="<?= e($name) ?>">
                  <i class="bi bi-check2-circle me-1"></i> Participeree
                </button>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty">
        <div class="mb-2"><i class="bi bi-emoji-neutral fs-3 text-secondary"></i></div>
        <div class="fw-semibold">Aucun événement disponible</div>
        <div class="text-secondary small">Revenez plus tard, de nouveaux événements arrivent bientôt.</div>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- MODAL: Participer -->
<div class="modal fade" id="participerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" action="/voyage/src/controllers/participationStore.php" method="POST">
      <div class="modal-header" style="background:linear-gradient(90deg, var(--brand-a), var(--brand-b)); color:#fff;">
        <h5 class="modal-title"><i class="bi bi-ticket-perforated me-2"></i>Confirmer la participation</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="event_id" id="pmEventId">
        <div class="mb-2"><span class="text-secondary">Événement :</span> <span id="pmEventName" class="fw-semibold"></span></div>
        <div class="mb-3">
          <label class="form-label">Nombre de places</label>
          <input type="number" min="1" value="1" name="nb" id="pmQty" class="form-control" required>
          <div class="form-text">Le total sera calculé côté organisation.</div>
        </div>
        <div class="small text-secondary"><i class="bi bi-shield-check me-1"></i>Votre demande sera enregistrée en <b>en attente</b> si l’organisateur doit confirmer.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-gradient">Confirmer</button>
      </div>
    </form>
  </div>
</div>

<!-- CONTACT + FOOTER -->
<footer id="contact" class="footer-gradient pt-5">
  <div class="container pb-4">
    <div class="row g-4">
      <div class="col-md-4">
        <h5 class="text-white">À propos d’EventPro</h5>
        <p class="text-secondary">Nous organisons des événements inspirants et mémorables. Rejoignez notre communauté et vivez des expériences uniques.</p>
        <div class="d-flex gap-2">
          <a href="#" class="btn btn-outline-light btn-sm"><i class="bi bi-facebook"></i></a>
          <a href="#" class="btn btn-outline-light btn-sm"><i class="bi bi-instagram"></i></a>
          <a href="#" class="btn btn-outline-light btn-sm"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>
      <div class="col-md-4">
        <h5 class="text-white">Coordonnées</h5>
        <ul class="list-unstyled text-secondary">
          <li><i class="bi bi-geo-alt me-2"></i>Centre-ville, Tunis</li>
          <li><i class="bi bi-telephone me-2"></i>+216 12 345 678</li>
          <li><i class="bi bi-envelope me-2"></i>contact@eventpro.tn</li>
        </ul>
        <div class="small text-secondary">Heures : Lun–Ven, 09:00–18:00</div>
      </div>
      <div class="col-md-4">
        <h5 class="text-white">Nous écrire</h5>
        <form action="/voyage/src/controllers/contactController.php" method="POST" class="row g-2">
          <div class="col-12"><input type="text" name="name" class="form-control form-control-sm" placeholder="Votre nom" required></div>
          <div class="col-12"><input type="email" name="email" class="form-control form-control-sm" placeholder="Votre email" required></div>
          <div class="col-12"><textarea name="message" class="form-control form-control-sm" rows="3" placeholder="Votre message" required></textarea></div>
          <div class="col-12"><button class="btn btn-light btn-sm" type="submit"><i class="bi bi-send me-1"></i> Envoyer</button></div>
        </form>
      </div>
    </div>
  </div>
  <div class="border-top border-secondary-subtle mt-4">
    <div class="container d-flex flex-wrap justify-content-between py-3 small text-secondary">
      <div>© <?= date('Y') ?> EventPro — Tous droits réservés</div>
      <div>Made with ❤️ in Tunisia</div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ---------- Script minimal : remplir la modale Participer ---------- */
const participerModal = document.getElementById('participerModal');
if (participerModal){
  participerModal.addEventListener('show.bs.modal', function (ev) {
    const btn = ev.relatedTarget;
    document.getElementById('pmEventId').value   = btn.getAttribute('data-event-id') || '';
    document.getElementById('pmEventName').textContent = btn.getAttribute('data-event-name') || '';
    document.getElementById('pmQty').value = 1;
  });
}
</script>
</body>
</html>
