<?php
// admin_dashboard.php (DROP-IN REPLACEMENT)
require_once '../../../../config/config.php';
require_once '../../../controllers/userController.php';
require_once '../../../controllers/evenementController.php';
require_once '../../../controllers/participationController.php';
require_once '../../../controllers/organisateurController.php';

session_start();
$notifCount = 5;

$usersCtrl = new UsersController();
$evCtrl    = new EvenementController();
$partCtrl  = new ParticipationController();

$countsByRole = $usersCtrl->countByRole();
$totalUsers   = $usersCtrl->countAll();
$totalEvents  = $evCtrl->countAll();

$totalParts   = $partCtrl->countAll();
$byStatus     = $partCtrl->countByStatus(); // ['en_attente'=>X, 'accepte'=>Y, 'annule'=>Z]
$latestParts  = $partCtrl->latest(5);

// Événements à venir
if (!method_exists($evCtrl, 'getUpcoming')) {
  $upcoming = $evCtrl->getAll(); // peut ne PAS contenir image_web => on reconstruira l'URL via helper ci-dessous
  $today = (new DateTime('today', new DateTimeZone('Africa/Tunis')))->format('Y-m-d 00:00:00');
  $upcoming = array_values(array_filter($upcoming, fn($e) => isset($e['date_debut']) && $e['date_debut'] >= $today));
  usort($upcoming, fn($a,$b)=>strcmp($a['date_debut'],$b['date_debut']));
  $upcoming = array_slice($upcoming, 0, 8);
} else {
  $upcoming = $evCtrl->getUpcoming(8);
}

// Helpers
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fdate($s){
  if(!$s) return '-';
  try { return (new DateTime($s, new DateTimeZone('Africa/Tunis')))->format('d/m/Y H:i'); }
  catch(Throwable $e){ return e($s); }
}
function initials($prenom,$nom){
  $p = trim((string)$prenom); $n = trim((string)$nom);
  $i1 = $p!=='' ? mb_substr($p,0,1,'UTF-8') : '';
  $i2 = $n!=='' ? mb_substr($n,0,1,'UTF-8') : '';
  return strtoupper($i1.$i2);
}

// --- Image helper: reconstruit l'URL web depuis image_url + fallback ---
const EVENT_FALLBACK = 'https://via.placeholder.com/160x110?text=No+Image';
function event_img_src(?string $raw): string {
  $raw = trim((string)$raw);
  if ($raw === '') return EVENT_FALLBACK;

  // normaliser les séparateurs
  $raw = str_replace('\\','/',$raw);

  // URL absolue externe
  if (stripos($raw,'http://') === 0 || stripos($raw,'https://') === 0) {
    return $raw;
  }

  // Chemin déjà absolu depuis la racine web (ex: /voyage/public/uploads/events/xxx.jpg)
  if (isset($raw[0]) && $raw[0] === '/') {
    return $raw;
  }

  // Cas courant: valeur DB = "public/uploads/events/xxx.jpg" => préfixer /voyage/
  return '/voyage/' . ltrim($raw, '/');
}

$active = 'dashboard';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Admin — Tableau de bord</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
  <style>
    @keyframes slide { 0% { transform: translateX(100%); } 100% { transform: translateX(-100%); } }
    .animate-slide { animation: slide 8s linear infinite; }
    .thin-scroll::-webkit-scrollbar { height: 8px; width: 8px; }
    .thin-scroll::-webkit-scrollbar-thumb { background: #c7c9d1; border-radius: 999px; }
    .thin-scroll::-webkit-scrollbar-track { background: transparent; }
    .navbar {
      background: linear-gradient(90deg, #7c3aed, #ff4d88);
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
  </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-indigo-50 to-purple-100 text-gray-800">

<div class="min-h-screen flex">

  <!-- SIDEBAR -->
  <aside id="sidebar"
         class="w-72 shrink-0 bg-white/80 backdrop-blur border-r border-white shadow-sm
                hidden md:block sticky top-0 h-screen overflow-y-auto thin-scroll">
    <div class="px-5 py-6">
      <div class="flex items-center gap-3 mb-6">
        <div class="h-10 w-10 rounded-xl bg-indigo-600 text-white grid place-items-center font-bold">⚙️</div>
        <div>
          <div class="text-xs text-gray-500">Panneau</div>
          <div class="text-base font-semibold">Administration</div>
        </div>
      </div>

      <nav class="space-y-1">
        <a href="admin_dashboard.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg
                  <?php echo $active==='dashboard' ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100' : 'text-gray-700 hover:bg-gray-50'; ?>">
          <svg class="h-5 w-5 <?php echo $active==='dashboard'?'text-indigo-600':'text-gray-400 group-hover:text-gray-600'; ?>" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/>
          </svg>
          <span class="text-sm font-medium">Dashboard</span>
        </a>

        <a href="../evenements/index.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-50">
          <svg class="h-5 w-5 text-gray-400 group-hover:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v11a2 2 0 002 2z"/>
          </svg>
          <span class="text-sm font-medium">Événements</span>
        </a>

        <a href="../users/indexUsers.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-50">
          <svg class="h-5 w-5 text-gray-400 group-hover:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m0-6a4 4 0 110-8 4 4 0 010 8z"/>
          </svg>
          <span class="text-sm font-medium">Utilisateurs</span>
        </a>

        <a href="parametres.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-50">
          <svg class="h-5 w-5 text-gray-400 group-hover:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317a1 1 0 011.35-.936l.39.13a1 1 0 00.948-.316l.272-.272a1 1 0 011.414 0l.272.272a1 1 0 00.948.316l.39-.13a1 1 0 011.35.936l-.07.404a1 1 0 00.516.874l.36.207a1 1 0 010 1.738l-.36.207a1 1 0 00-.516.874l.07.404a1 1 0 01-1.35.936l-.39-.13a1 1 0 00-.948.316l-.272.272a1 1 0 01-1.414 0l-.272-.272a1 1 0 00-.948-.316l-.39.13a1 1 0 01-1.35-.936l.07-.404zM12 9a3 3 0 100 6 3 3 0 000-6z"/>
          </svg>
          <span class="text-sm font-medium">Paramètres</span>
        </a>

        <form action="../../../controllers/logoutController.php" method="POST" class="mt-2">
          <button type="submit"
                  class="w-full group flex items-center gap-3 px-3 py-2 rounded-lg text-red-600 hover:bg-red-50">
            <svg class="h-5 w-5 text-red-500 group-hover:text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H7a2 2 0 01-2-2V7a2 2 0 012-2h4a2 2 0 012 2v1"/>
            </svg>
            <span class="text-sm font-medium">Déconnexion</span>
          </button>
        </form>
      </nav>
    </div>
  </aside>

  <!-- CONTENT -->
  <div class="flex-1 min-w-0">

    <!-- Topbar -->
    <header class="navbar text-white shadow relative z-50 isolate">
      <div class="max-w-7xl mx-auto px-4 md:px-6 py-4 flex items-center justify-between">
        <button id="sidebarToggle" class="md:hidden inline-flex items-center gap-2 bg-white/20 hover:bg-white/30 px-3 py-2 rounded-lg">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          <span>Menu</span>
        </button>

        <div class="flex items-center gap-3">
          <div class="h-10 w-10 rounded-xl bg-white/20 grid place-items-center font-bold">📊</div>
          <div>
            <h1 class="text-lg md:text-xl font-semibold">Tableau de bord</h1>
            <p class="text-[11px] md:text-xs text-white/90">
              Aujourd'hui : <?php echo (new DateTime('now', new DateTimeZone('Africa/Tunis')))->format('d/m/Y H:i'); ?>
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3 relative">
          <button id="btnNotif" class="relative p-2 rounded-lg bg-white/10 hover:bg-white/20 transition" aria-label="Notifications">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            <span class="absolute -top-1 -right-1 inline-flex items-center justify-center
                         h-5 min-w-[20px] px-1 text-xs font-semibold rounded-full
                         bg-pink-400 text-white shadow"><?php echo (int)$notifCount; ?></span>
          </button>

          <button id="btnAvatar" class="h-10 w-10 rounded-full bg-white/20 grid place-items-center hover:bg-white/30 transition" aria-haspopup="true" aria-expanded="false">👤</button>

          <!-- Palette -->
          <div id="menuPalette" class="hidden absolute right-0 top-12 z-50 w-56 rounded-xl bg-white text-gray-800 shadow-lg ring-1 ring-black/5 overflow-hidden">
            <div class="px-4 py-3 bg-gradient-to-r from-indigo-50 to-purple-50">
              <p class="text-sm text-gray-500">Connecté en tant qu’administrateur</p>
              <p class="text-sm font-semibold truncate">
                <?php echo e($_SESSION['admin_nom'] ?? $_SESSION['admin_name'] ?? $_SESSION['admin_email'] ?? 'Administrateur'); ?>
              </p>
            </div>
            <nav class="py-2">
              <a href="../../front/login/edit.php" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-50">
                <svg class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 5a4 4 0 100 8 4 4 0 000-8zM6 21v-1a6 6 0 0112 0v1"/>
                </svg>
                Modifier le profil
              </a>
              <a href="../evenements/addEvent.php" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-50">
                <svg class="h-5 w-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Ajouter un événement
              </a>
              <a href="../users/addUser.php" class="flex items-center gap-2 px-4 py-2 hover:bg-gray-50">
                <svg class="h-5 w-5 text-cyan-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9a3 3 0 11-6 0 3 3 0 016 0zM3 20a6 6 0 1112 0H3zM16 11v6m3-3h-6"/>
                </svg>
                Ajouter un utilisateur
              </a>
              <div class="my-2 border-t"></div>
              <form action="../../../controllers/logoutController.php" method="POST">
                <button type="submit" class="w-full text-left flex items-center gap-2 px-4 py-2 hover:bg-red-50 text-red-600">
                  <svg class="h-5 w-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H7a2 2 0 01-2-2V7a2 2 0 012-2h4a2 2 0 012 2v1"/>
                  </svg>
                  Déconnexion
                </button>
              </form>
            </nav>
          </div>
        </div>
      </div>
    </header>

    <!-- Main -->
    <main class="max-w-7xl mx-auto px-4 md:px-6 py-8 space-y-8">

      <!-- KPIs Généraux -->
      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <?php
          $cards = [
            ['label'=>'Utilisateurs (total)','value'=>$totalUsers,'ring'=>'ring-indigo-100','icon'=>'👥'],
            ['label'=>'Événements (total)','value'=>$totalEvents,'ring'=>'ring-cyan-100','icon'=>'📅'],
            ['label'=>'Rôles couverts','value'=>count($countsByRole),'ring'=>'ring-amber-100','icon'=>'🛡️'],
            ['label'=>'Moy. utilisateurs / rôle','value'=>(count($countsByRole)?round($totalUsers/max(1,count($countsByRole)),1):0),'ring'=>'ring-emerald-100','icon'=>'📈'],
          ];
          foreach ($cards as $c):
        ?>
        <div class="rounded-2xl bg-white/80 backdrop-blur p-5 shadow border border-white ring-1 <?php echo $c['ring']; ?>">
          <div class="flex items-center justify-between">
            <p class="text-sm text-gray-500"><?php echo e($c['label']); ?></p>
            <div class="h-9 w-9 grid place-items-center rounded-lg bg-gray-50"><?php echo $c['icon']; ?></div>
          </div>
          <p class="mt-2 text-3xl font-semibold"><?php echo $c['value']; ?></p>
        </div>
        <?php endforeach; ?>
      </section>

      <!-- KPIs Participations -->
      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white/80 backdrop-blur p-5 shadow border border-white ring-1 ring-slate-100">
          <p class="text-sm text-gray-500">Participations (total)</p>
          <p class="mt-2 text-3xl font-semibold"><?php echo (int)$totalParts; ?></p>
        </div>
        <div class="rounded-2xl bg-white/80 backdrop-blur p-5 shadow border border-white ring-1 ring-amber-100">
          <p class="text-sm text-gray-500">En attente</p>
          <p class="mt-2 text-3xl font-semibold text-amber-600"><?php echo (int)($byStatus['en_attente'] ?? 0); ?></p>
        </div>
        <div class="rounded-2xl bg-white/80 backdrop-blur p-5 shadow border border-white ring-1 ring-emerald-100">
          <p class="text-sm text-gray-500">Acceptées</p>
          <p class="mt-2 text-3xl font-semibold text-emerald-600"><?php echo (int)($byStatus['accepte'] ?? 0); ?></p>
        </div>
        <div class="rounded-2xl bg-white/80 backdrop-blur p-5 shadow border border-white ring-1 ring-slate-200">
          <p class="text-sm text-gray-500">Annulées</p>
          <p class="mt-2 text-3xl font-semibold text-gray-600"><?php echo (int)($byStatus['annule'] ?? 0); ?></p>
        </div>
      </section>

      <!-- Graphiques -->
      <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white">
          <div class="flex items-center justify-between">
            <h3 class="font-semibold">Utilisateurs par rôle</h3>
          </div>
          <div id="chartRoles" class="mt-4"></div>
        </div>

        <div class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white">
          <div class="flex items-center justify-between">
            <h3 class="font-semibold">Participations par statut</h3>
          </div>
          <div id="chartParts" class="mt-4"></div>
        </div>
      </section>

      <!-- Tables -->
      <section class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <!-- Événements à venir -->
        <div class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white">
          <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold">Événements à venir</h3>
            <span class="text-xs text-gray-500">Prochaines dates</span>
          </div>
          <div class="overflow-auto thin-scroll max-h-[420px] rounded-xl ring-1 ring-slate-100">
            <table class="min-w-full text-sm">
              <thead class="sticky top-0 z-10 bg-indigo-50/90 backdrop-blur text-gray-700 uppercase tracking-wide text-xs">
                <tr>
                  <th class="px-4 py-3 text-left">Événement</th>
                  <th class="px-4 py-3 text-left">Début</th>
                  <th class="px-4 py-3 text-left">Fin</th>
                </tr>
              </thead>
              <tbody class="divide-y bg-white">
                <?php if (!$upcoming): ?>
                  <tr><td class="px-4 py-4 text-gray-500" colspan="3">Aucun événement à venir.</td></tr>
                <?php else: foreach ($upcoming as $ev): ?>
                  <tr class="hover:bg-indigo-50/40">
                    <td class="px-4 py-3">
                      <div class="flex items-center gap-3">
                        <img
                          src="<?php echo e(event_img_src($ev['image_url'] ?? '')); ?>"
                          alt=""
                          class="h-10 w-14 rounded object-cover ring-1 ring-slate-200"
                          onerror="this.onerror=null;this.src='<?php echo e(EVENT_FALLBACK); ?>';">
                        <span class="font-medium"><?php echo e($ev['nom']); ?></span>
                      </div>
                    </td>
                    <td class="px-4 py-3"><?php echo fdate($ev['date_debut']); ?></td>
                    <td class="px-4 py-3"><?php echo fdate($ev['date_fin']); ?></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Dernières participations -->
        <div class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white">
          <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold">Dernières participations</h3>
            <div class="flex items-center gap-2">
              <input id="partsSearch" type="search" placeholder="Rechercher (participant / événement)"
                     class="px-3 py-2 text-sm border rounded-lg bg-white/70 focus:outline-none focus:ring-2 focus:ring-indigo-200">
              <select id="partsFilterStatus" class="px-3 py-2 text-sm border rounded-lg bg-white/70 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <option value="">Tous statuts</option>
                <option value="accepte">Accepté</option>
                <option value="en_attente">En attente</option>
                <option value="annule">Annulé</option>
              </select>
            </div>
          </div>

          <div class="overflow-auto thin-scroll max-h-[420px] rounded-xl ring-1 ring-slate-100">
            <table class="min-w-full text-sm">
              <thead class="sticky top-0 z-10 bg-indigo-50/90 backdrop-blur text-gray-700 uppercase tracking-wide text-xs">
                <tr>
                  <th class="px-4 py-3 text-left">Participant</th>
                  <th class="px-4 py-3 text-left">Événement</th>
                  <th class="px-4 py-3 text-left">Statut</th>
                  <th class="px-4 py-3 text-left">Qté</th>
                  <th class="px-4 py-3 text-left">Date</th>
                </tr>
              </thead>
              <tbody class="divide-y bg-white" id="partsTableBody">
                <?php if (empty($latestParts)): ?>
                  <tr><td class="px-4 py-4 text-gray-500" colspan="5">Aucune participation récente.</td></tr>
                <?php else: foreach ($latestParts as $p):
                  $st = (string)($p['status'] ?? 'en_attente');
                  $badge = $st==='accepte' ? 'text-emerald-700 bg-emerald-100'
                        : ($st==='en_attente' ? 'text-amber-700 bg-amber-100' : 'text-gray-700 bg-gray-100');
                  $name = trim(($p['prenom'] ?? '').' '.($p['nom'] ?? ''));
                  $evnm = (string)($p['event_nom'] ?? '');
                  $ini  = initials($p['prenom'] ?? '', $p['nom'] ?? '');
                ?>
                <tr class="hover:bg-indigo-50/40"
                    data-row="part"
                    data-status="<?php echo e($st); ?>"
                    data-name="<?php echo strtolower(e($name)); ?>"
                    data-event="<?php echo strtolower(e($evnm)); ?>">
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                      <div class="h-8 w-8 rounded-full bg-indigo-100 text-indigo-700 grid place-items-center text-xs font-semibold ring-1 ring-indigo-200">
                        <?php echo e($ini ?: 'U'); ?>
                      </div>
                      <span class="font-medium"><?php echo e($name ?: '—'); ?></span>
                    </div>
                  </td>
                  <td class="px-4 py-3"><?php echo e($evnm ?: '—'); ?></td>
                  <td class="px-4 py-3">
                    <span class="px-2 py-1 rounded-full <?php echo $badge; ?>">
                      <?php echo str_replace('_',' ', e($st)); ?>
                    </span>
                  </td>
                  <td class="px-4 py-3"><?php echo (int)($p['nombre_participants'] ?? 0); ?></td>
                  <td class="px-4 py-3"><?php echo fdate($p['created_at'] ?? ''); ?></td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- Bandeau résumé -->
      <section class="rounded-2xl bg-gradient-to-r from-indigo-500 to-purple-600 text-white p-6 shadow ring-1 ring-white/30">
        <div class="flex flex-col items-center justify-center text-center">
          <div class="text-sm opacity-80 mb-1">Nombre d'événements</div>
          <div class="text-5xl font-bold"><?php echo $totalEvents; ?></div>
          <div class="mt-3 text-sm opacity-90">Mis à jour à l’instant</div>
        </div>
      </section>

    </main>

    <!-- Footer -->
    <footer class="border-t bg-white/60 mt-8">
      <div class="max-w-7xl mx-auto px-4 md:px-6 py-6 text-sm text-gray-600 flex justify-between items-center">
        <div>© <?php echo date('Y'); ?> Système d'Administration</div>
        <div>Africa/Tunis (GMT+1)</div>
      </div>
    </footer>

  </div>
</div>

<script>
(function () {
  // Toggle sidebar (mobile)
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarEl = document.getElementById('sidebar');
  if (sidebarToggle && sidebarEl) {
    sidebarToggle.addEventListener('click', () => sidebarEl.classList.toggle('hidden'));
  }

  // Palette avatar
  const btnAvatar = document.getElementById('btnAvatar');
  const menu = document.getElementById('menuPalette');
  if (btnAvatar && menu) {
    const closeMenuOnOutside = (e) => {
      if (!menu.contains(e.target) && !btnAvatar.contains(e.target)) {
        menu.classList.add('hidden');
        document.removeEventListener('click', closeMenuOnOutside);
      }
    };
    btnAvatar.addEventListener('click', (e) => {
      e.stopPropagation();
      menu.classList.toggle('hidden');
      if (!menu.classList.contains('hidden')) {
        setTimeout(() => document.addEventListener('click', closeMenuOnOutside), 0);
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !menu.classList.contains('hidden')) menu.classList.add('hidden');
    });
  }

  // ---------------- Charts ----------------
  // Users / roles
  const rolesLabels = [<?php
    $i=0; foreach (array_map('ucfirst', array_keys($countsByRole)) as $lb) {
      echo '"' . addslashes($lb) . '"'; if (++$i < count($countsByRole)) echo ',';
    }
  ?>];
  const rolesSeries = [<?php
    $j=0; foreach (array_values($countsByRole) as $v) {
      echo (int)$v; if (++$j < count($countsByRole)) echo ',';
    }
  ?>];
  const rolesColors = ['#4f46e5','#22c55e','#f97316','#ec4899','#14b8a6'];

  const chartEl = document.querySelector('#chartRoles');
  if (chartEl && typeof ApexCharts !== 'undefined') {
    const chart = new ApexCharts(chartEl, {
      series: rolesSeries,
      labels: rolesLabels,
      colors: rolesColors,
      chart: { type: 'donut', height: 280, toolbar: { show: false } },
      dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
      legend: { position: 'bottom' },
      plotOptions: { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Total' } } } } },
      responsive: [{ breakpoint: 640, options: { chart: { height: 240 } } }]
    });
    chart.render();
  }

  // Participations / statut
  const partLabels = ["Accepté","En attente","Annulé"];
  const partSeries = [
    <?php echo (int)($byStatus['accepte'] ?? 0); ?>,
    <?php echo (int)($byStatus['en_attente'] ?? 0); ?>,
    <?php echo (int)($byStatus['annule'] ?? 0); ?>
  ];
  const partColors = ['#22c55e','#f59e0b','#6b7280'];

  const chartPartsEl = document.querySelector('#chartParts');
  if (chartPartsEl && typeof ApexCharts !== 'undefined') {
    const chartParts = new ApexCharts(chartPartsEl, {
      series: partSeries,
      labels: partLabels,
      colors: partColors,
      chart: { type: 'donut', height: 280, toolbar: { show: false } },
      dataLabels: { enabled: true, formatter: (val) => Math.round(val) + '%' },
      legend: { position: 'bottom' },
      plotOptions: { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: 'Total' } } } } },
      responsive: [{ breakpoint: 640, options: { chart: { height: 240 } } }]
    });
    chartParts.render();
  }

  // --------- Filtre client-side "Dernières participations" ----------
  const searchEl = document.getElementById('partsSearch');
  const filterEl = document.getElementById('partsFilterStatus');
  const rows = Array.from(document.querySelectorAll('tr[data-row="part"]'));

  function applyFilter(){
    const q = (searchEl?.value || '').toLowerCase();
    const st = (filterEl?.value || '');
    rows.forEach(tr => {
      const name = tr.dataset.name || '';
      const eventName = tr.dataset.event || '';
      const status = tr.dataset.status || '';
      const okStatus = !st || status === st;
      const okText = !q || name.includes(q) || eventName.includes(q);
      tr.classList.toggle('hidden', !(okStatus && okText));
    });
  }
  if (searchEl && filterEl) {
    searchEl.addEventListener('input', applyFilter);
    filterEl.addEventListener('change', applyFilter);
  }
})();
</script>
</body>
</html>
