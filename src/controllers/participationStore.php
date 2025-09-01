<?php
// /voyage/src/controllers/participationsStore.php
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}
$user = $_SESSION['user'];
if (strtolower($user['role'] ?? '') !== 'participant') {
  header("Location: /voyage/src/views/front/home/index.php?error=" . urlencode("Accès réservé aux participants."));
  exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: /voyage/src/views/front/home/index.php");
  exit();
}

$eventId = (int)($_POST['event_id'] ?? 0);
$nb      = (int)($_POST['nb'] ?? 1);
if ($eventId <= 0) {
  header("Location: /voyage/src/views/front/home/index.php?error=" . urlencode("Événement invalide."));
  exit();
}

// IMPORTANT : chemin correct vers le contrôleur
require_once  'participationController.php';
$pc = new ParticipationController();

// Empêcher le doublon simple : un user ne s'inscrit qu'une fois à un event
if ($pc->existsForUserEvent((int)$user['id'], $eventId)) {
  header("Location: /voyage/src/views/front/participations/index.php?msg=" . urlencode("Vous participez déjà à cet événement."));
  exit();
}

$ok = $pc->create((int)$user['id'], $eventId, max(1, $nb), 'en_attente');
if ($ok) {
  header("Location: /voyage/src/views/front/participations/index.php?msg=" . urlencode("Participation enregistrée."));
  exit();
}

header("Location: /voyage/src/views/front/home/index.php?error=" . urlencode("Erreur lors de l'inscription."));
exit();
