<?php
// settings.php
require_once '../../../../config/config.php';
require_once '../../../controllers/userController.php';
session_start();

// Simule un admin connecté (à remplacer par ta vraie session)
$adminNom   = $_SESSION['admin_nom']  ?? 'Admin';
$adminEmail = $_SESSION['admin_email'] ?? 'admin@example.com';
$timezone   = $_SESSION['admin_tz']   ?? 'Africa/Tunis';
$theme      = $_SESSION['admin_theme']?? 'light';
$lang       = $_SESSION['admin_lang'] ?? 'fr';

// Mini flash UI (sans persistance)
$flash = ['type'=>null,'msg'=>null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // TODO: valider champs, CSRF, sanitation
  // Exemples de récup:
  $postedName  = trim($_POST['name'] ?? $adminNom);
  $postedEmail = trim($_POST['email'] ?? $adminEmail);
  $postedTZ    = trim($_POST['timezone'] ?? $timezone);
  $postedTheme = trim($_POST['theme'] ?? $theme);
  $postedLang  = trim($_POST['lang'] ?? $lang);

  // TODO: upload avatar dans /uploads, contrôle mime/ext, max size…
  // if (!empty($_FILES['avatar']['name'])) { ... }

  // TODO: changement de mot de passe si old_password + new_password valides
  // if (!empty($_POST['new_password'])) { password_hash(...); }

  // TODO: sauvegarder en DB via UsersController

  // Simule succès UI:
  $adminNom  = $postedName;
  $adminEmail= $postedEmail;
  $timezone  = $postedTZ;
  $theme     = $postedTheme;
  $lang      = $postedLang;
  $flash = ['type'=>'success', 'msg'=>'Paramètres enregistrés avec succès.'];
}

// Active tab (pour la sidebar)
$active = 'parametres';

// Helper sécurisé
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="fr" class="<?php echo $theme==='dark'?'dark':''; ?>">
<head>
  <meta charset="utf-8">
  <title>Paramètres — Administration</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class'
    }
  </script>
  <style>
    @keyframes slide { 0% { transform: translateX(100%); } 100% { transform: translateX(-100%); } }
    .animate-slide { animation: slide 8s linear infinite; }
       .navbar {
 
  background: linear-gradient(90deg, #7c3aed, #ff4d88);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);

}
    
  </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-100 text-gray-800 dark:from-slate-900 dark:via-slate-900 dark:to-slate-950 dark:text-slate-100">

<div class="min-h-screen flex">

  <!-- SIDEBAR -->
  <aside id="sidebar"
         class="w-64 shrink-0 bg-white/80 backdrop-blur border-r border-white shadow-sm
                hidden md:block sticky top-0 h-screen overflow-y-auto dark:bg-slate-900/60 dark:border-slate-800">
    <div class="px-4 py-5">
      <div class="flex items-center gap-3 mb-6">
        <div class="h-10 w-10 rounded-xl bg-indigo-600 text-white grid place-items-center font-bold">⚙️</div>
        <div>
          <div class="text-xs text-gray-500 dark:text-slate-400">Panneau</div>
          <div class="text-base font-semibold">Administration</div>
        </div>
      </div>

      <nav class="space-y-1">
        <a href="index.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800">
          <svg class="h-5 w-5 text-gray-400 group-hover:text-gray-600 dark:text-slate-400 dark:group-hover:text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0h6"/>
          </svg>
          <span class="text-sm font-medium">Dashboard</span>
        </a>

        <a href="../evenements/index.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800">
          <svg class="h-5 w-5 text-gray-400 group-hover:text-gray-600 dark:text-slate-400 dark:group-hover:text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v11a2 2 0 002 2z"/>
          </svg>
          <span class="text-sm font-medium">Événements</span>
        </a>

        <a href="../users/indexUsers.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg text-gray-700 hover:bg-gray-50 dark:text-slate-300 dark:hover:bg-slate-800">
          <svg class="h-5 w-5 text-gray-400 group-hover:text-gray-600 dark:text-slate-400 dark:group-hover:text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M17 20h5v-2a4 4 0 00-4-4h-1M9 20H4v-2a4 4 0 014-4h1m0-6a4 4 0 110-8 4 4 0 010 8zm8 0a4 4 0 110-8 4 4 0 010 8z"/>
          </svg>
          <span class="text-sm font-medium">Utilisateurs</span>
        </a>

        <a href="../../../controllers/logoutController.php"
           class="group flex items-center gap-3 px-3 py-2 rounded-lg bg-indigo-50 text-indigo-700 dark:bg-slate-800 dark:text-indigo-300">
          <svg class="h-5 w-5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 8c-1.657 0-3 1.343-3 3 0 1.306.835 2.418 2 2.83V18h2v-4.17c1.165-.412 2-1.524 2-2.83 0-1.657-1.343-3-3-3z"/>
          </svg>
          <span class="text-sm font-medium">Paramètres</span>
        </a>

        <form action="logout.php" method="POST" class="mt-2">
          <button type="submit"
                  class="w-full group flex items-center gap-3 px-3 py-2 rounded-lg text-red-600 hover:bg-red-50 dark:hover:bg-slate-800">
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
    <header class="sticky top-0 z-30 navbar text-white shadow">
      <div class="max-w-7xl mx-auto px-4 md:px-6 py-4 flex items-center justify-between">
        <button id="sidebarToggle" class="md:hidden inline-flex items-center gap-2 bg-white/20 hover:bg-white/30 px-3 py-2 rounded-lg">
          <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
          <span>Menu</span>
        </button>

        <div class="flex items-center gap-3">
          <div class="h-10 w-10 rounded-xl bg-white/20 grid place-items-center font-bold">🛠️</div>
          <div>
            <h1 class="text-lg md:text-xl font-semibold">Paramètres</h1>
            <p class="text-[11px] md:text-xs text-white/90">
              Aujourd'hui :
              <?php echo (new DateTime('now', new DateTimeZone('Africa/Tunis')))->format('d/m/Y H:i'); ?>
            </p>
          </div>
        </div>

        <div class="h-10 px-3 rounded-full bg-white/20 grid place-items-center">
          <span class="text-sm font-medium truncate max-w-[160px]"><?php echo e($adminNom); ?></span>
        </div>
      </div>
    </header>

    <!-- Main -->
    <main class="max-w-7xl mx-auto px-4 md:px-6 py-8 space-y-8">

      <!-- FLASH -->
      <?php if ($flash['type']==='success'): ?>
        <div class="rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
          ✅ <?php echo e($flash['msg']); ?>
        </div>
      <?php elseif ($flash['type']==='error'): ?>
        <div class="rounded-lg bg-red-50 text-red-700 px-4 py-3 border border-red-200">
          ⚠️ <?php echo e($flash['msg']); ?>
        </div>
      <?php endif; ?>

      <!-- GRID -->
      <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Col gauche: Profil & Sécurité -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Profil -->
          <form method="POST" enctype="multipart/form-data" class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white dark:bg-slate-900/60 dark:border-slate-800">
            <h2 class="font-semibold mb-4">Profil</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Nom complet</label>
                <input type="text" name="name" value="<?php echo e($adminNom); ?>"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
              </div>
              <div>
                <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Email</label>
                <input type="email" name="email" value="<?php echo e($adminEmail); ?>"
                       class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
              </div>
              <div class="sm:col-span-2">
                <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Avatar</label>
                <div class="flex items-center gap-4">
                  <img id="avatarPreview" src="https://api.dicebear.com/7.x/initials/svg?seed=<?php echo urlencode($adminNom); ?>" alt="avatar" class="h-14 w-14 rounded-full ring-2 ring-white/60 shadow">
                  <input type="file" name="avatar" accept="image/*"
                         class="block w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm
                                file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100
                                dark:file:bg-slate-800 dark:file:text-slate-200">
                </div>
              </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
              <!-- <input type="hidden" name="csrf_token" value="<?php // echo e($_SESSION['csrf'] ?? ''); ?>"> -->
              <button type="reset" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 dark:border-slate-700 dark:hover:bg-slate-800">Annuler</button>
              <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Enregistrer</button>
            </div>
          </form>

          <!-- Sécurité -->
          <form method="POST" class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white dark:bg-slate-900/60 dark:border-slate-800">
            <h2 class="font-semibold mb-4">Sécurité</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Mot de passe actuel</label>
                <input type="password" name="old_password" class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
              </div>
              <div>
                <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Nouveau mot de passe</label>
                <input type="password" name="new_password" class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
              </div>
              <div>
                <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Confirmer</label>
                <input type="password" name="confirm_password" class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
              </div>
            </div>

            <div class="mt-4 flex items-center gap-3">
              <input id="twofa" name="twofa" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
              <label for="twofa" class="text-sm">Activer l’authentification à deux facteurs (2FA)</label>
            </div>

            <div class="mt-6 flex justify-end gap-3">
              <!-- <input type="hidden" name="csrf_token" value="<?php // echo e($_SESSION['csrf'] ?? ''); ?>"> -->
              <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Mettre à jour la sécurité</button>
            </div>
          </form>
        </div>

        <!-- Col droite: Préférences & Notifications & Danger -->
        <div class="space-y-6">
          <!-- Préférences -->
          <form method="POST" class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white dark:bg-slate-900/60 dark:border-slate-800">
            <h2 class="font-semibold mb-4">Préférences</h2>
            <div class="grid grid-cols-1 gap-4">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Thème</label>
                  <select name="theme" class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
                    <option value="light" <?php echo $theme==='light'?'selected':''; ?>>Clair</option>
                    <option value="dark"  <?php echo $theme==='dark'?'selected':''; ?>>Sombre</option>
                  </select>
                </div>
                <div>
                  <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Langue</label>
                  <select name="lang" class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
                    <option value="fr" <?php echo $lang==='fr'?'selected':''; ?>>Français</option>
                    <option value="en" <?php echo $lang==='en'?'selected':''; ?>>English</option>
                    <option value="ar" <?php echo $lang==='ar'?'selected':''; ?>>العربية</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="block text-sm text-gray-600 dark:text-slate-300 mb-1">Fuseau horaire</label>
                <select name="timezone" class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 dark:bg-slate-800 dark:border-slate-700">
                  <option value="Africa/Tunis" <?php echo $timezone==='Africa/Tunis'?'selected':''; ?>>Africa/Tunis (GMT+1)</option>
                  <option value="Europe/Paris">Europe/Paris (GMT+1/+2)</option>
                  <option value="UTC">UTC</option>
                </select>
              </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
              <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Enregistrer les préférences</button>
            </div>
          </form>

          <!-- Notifications -->
          <form method="POST" class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white dark:bg-slate-900/60 dark:border-slate-800">
            <h2 class="font-semibold mb-4">Notifications</h2>
            <div class="space-y-3">
              <label class="flex items-center justify-between">
                <span>Recevoir les alertes d’événements</span>
                <input type="checkbox" name="notif_events" class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600" checked>
              </label>
              <label class="flex items-center justify-between">
                <span>Notifications des nouveaux utilisateurs</span>
                <input type="checkbox" name="notif_users" class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
              </label>
              <label class="flex items-center justify-between">
                <span>Résumé hebdomadaire par email</span>
                <input type="checkbox" name="notif_weekly" class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
              </label>
            </div>

            <div class="mt-6 flex justify-end gap-3">
              <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">Mettre à jour</button>
            </div>
          </form>

          <!-- Danger zone -->
          <div class="rounded-2xl bg-white/80 backdrop-blur p-6 shadow border border-white dark:bg-slate-900/60 dark:border-slate-800">
            <h2 class="font-semibold mb-2 text-red-600">Zone sensible</h2>
            <p class="text-sm text-gray-600 dark:text-slate-300">Actions irréversibles. Procédez avec prudence.</p>
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <form method="POST" onsubmit="return confirm('Désactiver temporairement le compte admin ?');">
                <button name="deactivate" class="w-full px-4 py-2 rounded-lg border border-amber-300 text-amber-800 bg-amber-50 hover:bg-amber-100">
                  Désactiver le compte
                </button>
              </form>
              <form method="POST" onsubmit="return confirm('Supprimer définitivement le compte ? Cette action est irréversible.');">
                <button name="delete" class="w-full px-4 py-2 rounded-lg border border-red-300 text-red-700 bg-red-50 hover:bg-red-100">
                  Supprimer le compte
                </button>
              </form>
            </div>
          </div>
        </div>
      </section>

    </main>

    <footer class="border-t bg-white/60 mt-8 dark:bg-slate-900/60 dark:border-slate-800">
      <div class="max-w-7xl mx-auto px-4 md:px-6 py-6 text-sm text-gray-600 dark:text-slate-400 flex justify-between items-center">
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

  // Thème live toggle si select change (améliore UX visuelle)
  const themeSelects = document.querySelectorAll('select[name="theme"]');
  themeSelects.forEach(sel => {
    sel.addEventListener('change', (e) => {
      if (e.target.value === 'dark') {
        document.documentElement.classList.add('dark');
      } else {
        document.documentElement.classList.remove('dark');
      }
    });
  });

  // Preview avatar
  const input = document.querySelector('input[name="avatar"]');
  const preview = document.getElementById('avatarPreview');
  if (input && preview) {
    input.addEventListener('change', (e) => {
      const file = e.target.files?.[0];
      if (!file) return;
      const url = URL.createObjectURL(file);
      preview.src = url;
    });
  }
})();
</script>
</body>
</html>
