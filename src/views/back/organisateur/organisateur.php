<?php
// /voyage/src/views/back/participations/index.php
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}
$role = strtolower($_SESSION['user']['role'] ?? '');
if ($role !== 'organisateur') {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Accès refusé."));
  exit();
}

require_once  '../../../../config/config.php';
require_once  '../../../controllers/organisateurController.php';

$pc = new OrganisateurController();

/* ---------- Filters ---------- */
$filterStatus = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$allowed = ['','en_attente','accepte','annule'];
if (!in_array($filterStatus, $allowed, true)) $filterStatus = '';

$rows    = $pc->getAll($filterStatus); // filtered dataset (table) par status 
$rowsAll = $pc->getAll('');            // full dataset (KPIs) all

/* ---------- KPIs ---------- */
$stats = ['en_attente'=>0, 'accepte'=>0, 'annule'=>0];
$revAccepted = 0.0;
$revPending  = 0.0;
foreach ($rowsAll as $r) {
  $s = (string)($r['status'] ?? '');
  $nb = (int)($r['nombre_participants'] ?? 0);
  $px = (float)($r['prix'] ?? 0);
  $amt = $nb * $px;
  if (isset($stats[$s])) $stats[$s]++;
  if ($s === 'accepte')     $revAccepted += $amt;
  elseif ($s === 'en_attente') $revPending  += $amt;
}
$totalParts = array_sum($stats);

/* ---------- Helpers ---------- */
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fdate($s){
  if(!$s) return '-';
  try { return (new DateTime($s, new DateTimeZone('Africa/Tunis')))->format('d/m/Y H:i'); }
  catch(Throwable $e){ return e($s); }
}
function badgeClass($st){
  return $st==='accepte' ? 'text-emerald-700 bg-emerald-100'
       : ($st==='en_attente' ? 'text-amber-700 bg-amber-100' : 'text-gray-700 bg-gray-100');
}

function initials($p,$n){
  $i1 = $p!=='' ? mb_substr($p,0,1,'UTF-8') : '';
  $i2 = $n!=='' ? mb_substr($n,0,1,'UTF-8') : '';
  return strtoupper($i1.$i2) ?: 'U';
}

$prenom = trim($_SESSION['user']['prenom'] ?? '');
$nom    = trim($_SESSION['user']['nom'] ?? '');
$full   = trim($prenom.' '.$nom);

?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Espace Organisateur — Participations</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Tailwind -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <!-- Charts -->
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
  <style>
    .thin-scroll::-webkit-scrollbar { height: 8px; width: 8px; }
    .thin-scroll::-webkit-scrollbar-thumb { background: #c7c9d1; border-radius: 999px; }
    .thin-scroll::-webkit-scrollbar-track { background: transparent; }
    .shadow-soft { box-shadow: 0 10px 30px rgba(31,41,55,.08); }
    .navbar {
 
  background: linear-gradient(90deg, #7c3aed, #ff4d88);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);

}
  </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-indigo-50 to-purple-100 text-gray-800">

<!-- TOPBAR -->
<header class="navbar text-white shadow-lg sticky top-0 z-30">
  <div class="max-w-7xl mx-auto px-4 md:px-6 py-4 flex items-center justify-between">
    <!-- Brand + Actions -->
    <div class="flex items-center gap-2 sm:gap-3">
      <div class="h-10 w-10 rounded-xl bg-white/20 grid place-items-center text-xl">🎟️</div>
      <div>
        <div class="text-sm tracking-wide text-white/80">Espace Organisateur</div>
        <h1 class="text-lg md:text-xl font-semibold -mt-0.5">Gestion des participations</h1>
      </div>
      <div class="hidden sm:flex items-center gap-2 sm:ms-4">
        <a href="/voyage/src/views/back/evenements/addEvent.php"
           class="inline-flex items-center gap-2 bg-white/15 hover:bg-white/25 px-3 py-2 rounded-lg font-medium transition">
          <i class="bi bi-plus-circle"></i> Créer un événement
        </a>
        <a href="/voyage/src/views/back/evenements/index.php"
           class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 px-3 py-2 rounded-lg font-medium transition">
          <i class="bi bi-calendar-event"></i> Mes événements
        </a>
      </div>
    </div>

    <!-- Account palette -->
     
    <div class="relative">
      <button id="btnAvatar"
              class="group flex items-center gap-3 bg-white/10 hover:bg-white/20 px-3 py-2 rounded-xl transition"
              aria-haspopup="true" aria-expanded="false">
        <img class="h-9 w-9 rounded-full"
             src="https://api.dicebear.com/7.x/initials/svg?seed=<?= urlencode($full ?: 'User') ?>"
             alt="avatar">
        <div class="text-left hidden sm:block">
          <div class="text-sm font-semibold leading-tight"><?= e($prenom ?: 'Organisateur') ?></div>
          <div class="text-[11px] text-white/80 leading-tight">Organisateur</div>
        </div>
        <i class="bi bi-caret-down-fill text-white/80 text-xs group-hover:translate-y-0.5 transition"></i>
      </button>

      <div id="menuPalette"
           class="hidden absolute right-0 mt-2 w-64 rounded-xl bg-white text-gray-800 shadow-lg ring-1 ring-black/5 overflow-hidden">
        <div class="px-4 py-3 bg-gradient-to-r from-indigo-50 to-purple-50">
          <p class="text-xs text-gray-500">Connecté en tant que</p>
          <p class="text-sm font-semibold truncate"><?= e($full ?: 'Organisateur') ?></p>
        </div>
        <nav class="py-1">
          <a href="/voyage/src/views/front/login/edit.php" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-50">
            <i class="bi bi-person-gear text-indigo-600"></i> Modifier le profil
          </a>
          <a href="/voyage/src/views/back/evenements/addEvent.php" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-50">
            <i class="bi bi-plus-circle text-green-600"></i> Créer un événement
          </a>
          <a href="/voyage/src/views/back/evenements/index.php" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-50">
            <i class="bi bi-calendar2-week text-cyan-600"></i> Mes événements
          </a>
          <div class="my-1 border-t"></div>
          <form action="/voyage/src/controllers/logoutController.php" method="POST">
            <button type="submit" class="w-full text-left flex items-center gap-2 px-4 py-2 hover:bg-red-50 text-red-600">
              <i class="bi bi-box-arrow-right"></i> Déconnexion
            </button>
          </form>
        </nav>
      </div>
    </div>
  </div>
</header>

<main class="max-w-7xl mx-auto px-4 md:px-6 py-8 space-y-6">

  <!-- Messages -->
  <?php if (!empty($_GET['msg'])): ?>
    <div class="rounded-xl bg-emerald-50 text-emerald-700 px-4 py-3 ring-1 ring-emerald-100 shadow-soft"><?= e($_GET['msg']); ?></div>
  <?php endif; ?>
  <?php if (!empty($_GET['error'])): ?>
    <div class="rounded-xl bg-red-50 text-red-700 px-4 py-3 ring-1 ring-red-100 shadow-soft"><?= e($_GET['error']); ?></div>
  <?php endif; ?>

  <!-- KPI strip -->
  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
      <div class="text-sm text-gray-500 flex items-center gap-2"><i class="bi bi-people"></i> Participations (total)</div>
      <div class="mt-2 text-3xl font-semibold"><?= (int)$totalParts; ?></div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
      <div class="text-sm text-gray-500 flex items-center gap-2"><i class="bi bi-hourglass-split"></i> En attente</div>
      <div class="mt-2 text-3xl font-semibold text-amber-600"><?= (int)$stats['en_attente']; ?></div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
      <div class="text-sm text-gray-500 flex items-center gap-2"><i class="bi bi-check2-circle"></i> Acceptées</div>
      <div class="mt-2 text-3xl font-semibold text-emerald-600"><?= (int)$stats['accepte']; ?></div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
      <div class="text-sm text-gray-500 flex items-center gap-2"><i class="bi bi-x-circle"></i> Annulées</div>
      <div class="mt-2 text-3xl font-semibold text-gray-600"><?= (int)$stats['annule']; ?></div>
    </div>
  </section>

  <!-- Revenue -->
  <section class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <div class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
      <div class="text-sm text-gray-500 flex items-center gap-2"><i class="bi bi-cash-coin"></i> CA attendu (acceptées)</div>
      <div class="mt-2 text-3xl font-semibold"><?= number_format($revAccepted,2,',',' ') ?> DT</div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
      <div class="text-sm text-gray-500 flex items-center gap-2"><i class="bi bi-clipboard-data"></i> Potentiel (en attente)</div>
      <div class="mt-2 text-3xl font-semibold"><?= number_format($revPending,2,',',' ') ?> DT</div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
      <div class="flex items-center justify-between">
        <div>
          <div class="text-sm text-gray-500 flex items-center gap-2"><i class="bi bi-pie-chart"></i> Répartition</div>
          <div class="mt-2 text-xl font-semibold">Statuts des participations</div>
        </div>
      </div>
      <div id="chartParts" class="mt-3"></div>
    </div>
  </section>

  <!-- Filters -->
  <section class="rounded-2xl bg-white p-5 shadow-soft border border-slate-100">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
      <form method="get" class="flex items-center gap-2 flex-wrap">
        <div class="text-sm text-gray-500">Statut :</div>
        <div class="inline-flex rounded-lg ring-1 ring-slate-200 overflow-hidden">
          <?php
          // segmented control (links)
          $segs = [
            ''           => 'Tous',
            'en_attente' => 'En attente',
            'accepte'    => 'Accepté',
            'annule'     => 'Annulé'
          ];
          foreach ($segs as $val => $label):
            $active = ($filterStatus===$val);
          ?>
            <a href="?status=<?= e($val) ?>"
               class="px-3 py-2 text-sm <?= $active ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-slate-50' ?>">
              <?= e($label) ?>
            </a>
          <?php endforeach; ?>
        </div>
        <?php if ($filterStatus!==''): ?>
          <a href="index.php" class="ms-1 px-3 py-2 text-sm rounded-lg bg-slate-100 hover:bg-slate-200">
            <i class="bi bi-arrow-repeat me-1"></i> Réinitialiser
          </a>
        <?php endif; ?>
      </form>

      <div class="flex items-center gap-2">
        <i class="bi bi-search text-gray-400"></i>
        <input id="search" type="search" placeholder="Rechercher (participant / événement) — appuyez sur /"
               class="px-3 py-2 text-sm border rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-indigo-200">
        <button id="btnClear" class="px-3 py-2 text-sm rounded-lg bg-slate-100 hover:bg-slate-200" type="button">
          Effacer
        </button>
      </div>
    </div>
  </section>

  <!-- Table -->
  <section class="rounded-2xl bg-white p-0 shadow-soft border border-slate-100">
    <div class="overflow-auto thin-scroll rounded-2xl">
      <table class="min-w-full text-sm" id="tblParts">
        <thead class="sticky top-0 z-10 bg-indigo-50/90 backdrop-blur text-gray-700 uppercase tracking-wide text-xs">
          <tr>
            <th class="px-4 py-3 text-left">
              <button class="flex items-center gap-2 sort" data-key="participant">
                Participant <i class="bi bi-arrow-down-up opacity-70"></i>
              </button>
            </th>
            <th class="px-4 py-3 text-left">
              <button class="flex items-center gap-2 sort" data-key="event">
                Événement <i class="bi bi-arrow-down-up opacity-70"></i>
              </button>
            </th>
            <th class="px-4 py-3 text-left">
              <button class="flex items-center gap-2 sort" data-key="date">
                Dates <i class="bi bi-arrow-down-up opacity-70"></i>
              </button>
            </th>
            <th class="px-4 py-3 text-left">
              <button class="flex items-center gap-2 sort" data-key="qty">
                Qté <i class="bi bi-arrow-down-up opacity-70"></i>
              </button>
            </th>
            <th class="px-4 py-3 text-left">
              <button class="flex items-center gap-2 sort" data-key="status">
                Statut <i class="bi bi-arrow-down-up opacity-70"></i>
              </button>
            </th>
            <th class="px-4 py-3 text-left">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y bg-white" id="tbody">
        <?php if (!$rows): ?>
          <tr><td class="px-4 py-6 text-gray-500" colspan="6">Aucune participation.</td></tr>
        <?php else: foreach ($rows as $r):
          $st   = (string)($r['status'] ?? '');
          $name = trim(($r['prenom'] ?? '').' '.($r['nom'] ?? ''));
          $ev   = (string)($r['event_nom'] ?? '');
          $badge = badgeClass($st);
          $ini  = initials($r['prenom'] ?? '', $r['nom'] ?? '');
          $nb   = (int)($r['nombre_participants'] ?? 0);
          $px   = (float)($r['prix'] ?? 0);
          $total = $nb * $px;
        ?>
          <tr class="hover:bg-indigo-50/40 transition"
              data-row="part"
              data-name="<?= strtolower(e($name)); ?>"
              data-event="<?= strtolower(e($ev)); ?>"
              data-status="<?= e($st) ?>">
            <td class="px-4 py-3">
              <div class="flex items-center gap-3">
                <div class="h-8 w-8 rounded-full bg-indigo-100 text-indigo-700 grid place-items-center text-xs font-semibold ring-1 ring-indigo-200">
                  <?= e($ini); ?>
                </div>
                <div>
                  <div class="font-medium"><?= e($name ?: '—'); ?></div>
                  <div class="text-xs text-gray-500"><?= e($r['email'] ?? ''); ?></div>
                </div>
              </div>
            </td>
            <td class="px-4 py-3">
              <div class="font-medium"><?= e($ev ?: '—'); ?></div>
              <div class="text-xs text-gray-500">
                <?= number_format($px, 2, ',', ' '); ?> DT
                <span class="text-slate-300">•</span>
                Total: <span class="font-medium"><?= number_format($total,2,',',' ') ?> DT</span>
              </div>
            </td>
            <td class="px-4 py-3">
              <div><?= fdate($r['date_debut'] ?? ''); ?></div>
              <div class="text-xs text-gray-500">→ <?= fdate($r['date_fin'] ?? ''); ?></div>
            </td>
            <td class="px-4 py-3"><?= (int)$nb; ?></td>
            <td class="px-4 py-3">
              <span class="px-2 py-1 rounded-full <?= $badge; ?>">
                <?= str_replace('_',' ', e($st)); ?>
              </span>
            </td>
            <td class="px-4 py-3">
              <div class="flex items-center gap-2">
                <form action="/voyage/src/controllers/participationStatusUpdate.php" method="post" class="inline" title="Accepter">
                  <input type="hidden" name="id" value="<?= (int)$r['id']; ?>">
                  <input type="hidden" name="action" value="accept">
                  <button type="submit"
                          class="px-3 py-1.5 rounded-lg text-sm text-white bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40"
                          <?= $st!=='en_attente' ? 'disabled' : ''; ?>>
                    <i class="bi bi-check2-circle"></i> <span class="hidden sm:inline">Accepter</span>
                  </button>
                </form>
                <form action="/voyage/src/controllers/participationStatusUpdate.php" method="post" class="inline" title="Annuler">
                  <input type="hidden" name="id" value="<?= (int)$r['id']; ?>">
                  <input type="hidden" name="action" value="cancel">
                  <button type="submit"
                          class="px-3 py-1.5 rounded-lg text-sm text-red-700 bg-red-50 ring-1 ring-red-200 hover:bg-red-100 disabled:opacity-40"
                          <?= $st==='annule' ? 'disabled' : ''; ?>>
                    <i class="bi bi-x-circle"></i> <span class="hidden sm:inline">Annuler</span>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Footer toolbar (client tools) -->
    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t bg-slate-50 rounded-b-2xl">
      <div class="text-xs text-gray-500">Astuce : appuyez sur <span class="font-semibold">/</span> pour rechercher. <span class="ms-2">Esc</span> efface la recherche.</div>
      <div class="flex items-center gap-2">
        <button id="btnExport" class="px-3 py-2 text-sm rounded-lg bg-white ring-1 ring-slate-200 hover:bg-slate-100">
          <i class="bi bi-download me-1"></i> Export CSV (visible)
        </button>
        <button onclick="window.print()" class="px-3 py-2 text-sm rounded-lg bg-white ring-1 ring-slate-200 hover:bg-slate-100">
          <i class="bi bi-printer me-1"></i> Imprimer
        </button>
      </div>
    </div>
  </section>
</main>

<script>
// ---------- Palette (menu) avatar ----------
(function(){
  const btn = document.getElementById('btnAvatar');
  const menu = document.getElementById('menuPalette');
  if (!btn || !menu) return;

  const closeOutside = (e) => {
    if (!menu.contains(e.target) && !btn.contains(e.target)) {
      menu.classList.add('hidden');
      document.removeEventListener('click', closeOutside);
    }
  };

  btn.addEventListener('click', (e) => {
   // e.stopPropagation();
    menu.classList.toggle('hidden');
    if (!menu.classList.contains('hidden')) {
      setTimeout(() => document.addEventListener('click', closeOutside), 0);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !menu.classList.contains('hidden')) {
      menu.classList.add('hidden');
    }
  });
})();

// ---------- Search ----------

// ---------- Sorting ----------



// ---------- Prevent double submission on row buttons ----------


// ---------- Export CSV (client-side of visible rows) ----------


// ---------- ApexCharts: donut ----------
(function(){
  const el = document.querySelector('#chartParts');
  if (!el || typeof ApexCharts === 'undefined') return;
  const series = [<?= (int)$stats['accepte']; ?>, <?= (int)$stats['en_attente']; ?>, <?= (int)$stats['annule']; ?>];
  const labels = ['Accepté','En attente','Annulé'];
  const colors = ['#22c55e','#f59e0b','#6b7280'];
  const chart = new ApexCharts(el, {
    series, labels, colors,
    chart: { type: 'donut', height: 200, toolbar: { show:false }, sparkline: { enabled:true } },
    legend: { position: 'bottom' },
    dataLabels: { enabled: true, formatter: v => Math.round(v) + '%' },
    plotOptions: { pie: { donut: { size: '50%', labels: { show: true, total: { show: true, label: 'Total' } } } } }
  });
  chart.render();
})();
</script>
</body>
</html>
