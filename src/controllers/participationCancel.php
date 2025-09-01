<?php
// /voyage/src/controllers/participationCancel.php
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/participationController.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: /voyage/src/views/front/participations/index.php?error=" . urlencode("Requête invalide."));
        exit();
    }

    $userId = (int)($_SESSION['user']['id'] ?? 0);
    $id     = (int)($_POST['id'] ?? 0);

    if ($userId <= 0 || $id <= 0) {
        header("Location: /voyage/src/views/front/participations/index.php?error=" . urlencode("Paramètres manquants."));
        exit();
    }

    $pc = new ParticipationController();
    $ok = $pc->cancel($id, $userId); // annule seulement si en_attente + remet nb=0

    if ($ok) {
        header("Location: /voyage/src/views/front/participations/index.php?msg=" . urlencode("Participation annulée."));
        exit();
    } else {
        header("Location: /voyage/src/views/front/participations/index.php?error=" . urlencode("Annulation impossible (déjà traitée ou non en attente)."));
        exit();
    }

} catch (Throwable $e) {
    error_log("[participationCancel] " . $e->getMessage());
    header("Location: /voyage/src/views/front/participations/index.php?error=" . urlencode("Erreur système."));
    exit();
}
