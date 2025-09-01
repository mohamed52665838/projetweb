<?php
// /voyage/src/controllers/participationStatusUpdate.php
session_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/organisateurController.php';

// Sécurité minimale: admin ou organisateur
if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}
$role = strtolower($_SESSION['user']['role'] ?? '');
if (!in_array($role, ['organisateur'], true)) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Accès refusé."));
  exit();
}

$id     = (int)($_POST['id'] ?? 0);
$action = trim((string)($_POST['action'] ?? ''));   // "accept" | "cancel"

/*
if ($action === 'accept') {
    $status = 'accepte';
} elseif ($action === 'cancel') {
    $status = 'annule';
} else {
    $status = '';
}


*/
$status = $action === 'accept' ? 'accepte' : ($action === 'cancel' ? 'annule' : '');

if ($id <= 0 || $status === '') {
  header("Location: /voyage/src/views/home/login/index.php?error=" . urlencode("Requête invalide."));
  exit();
}

try {
  $pc = new OrganisateurController();
  $ok = $pc->updateStatus($id, $status, true);

  if ($ok) {
    $msg = $status === 'accepte' ? "Participation acceptée." : "Participation annulée.";
    header("Location: /voyage/src/views/back/organisateur/organisateur.php?msg=" . urlencode($msg));
  } else {
    header("Location: /voyage/src/views/back/organisateur/organisateur.php?error=" . urlencode("Changement refusé (statut actuel incompatible)."));
  }
  exit();

} catch (Throwable $e) {
  error_log("participationStatusUpdate error: " . $e->getMessage());
  header("Location: /voyage/src/views/back/organisateur/organisateur.php?error=" . urlencode("Erreur système."));
  exit();
}
