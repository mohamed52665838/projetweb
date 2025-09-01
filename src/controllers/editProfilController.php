<?php
// /voyage/src/controllers/editProfilController.php
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Veuillez vous connecter."));
  exit();
}

require_once  '../../config/config.php';
require_once  '../models/User.php';
require_once  'userController.php'; // UsersController

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: /voyage/src/views/front/login/edit.php");
        exit();
    }



    $currentUser = $_SESSION['user'];
    $id   = (int)($currentUser['id'] ?? 0);
    $role = $currentUser['role'] ?? 'participant';
    if ($id <= 0) {
        header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Session invalide."));
        exit();
    }

    // Champs
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pwd    = (string)($_POST['password'] ?? '');
    $pwd2   = (string)($_POST['confirm_password'] ?? '');

    // Validation
    $errors = [];
    if (mb_strlen($nom)    < 2) $errors[] = "Le nom doit contenir au moins 2 caractères.";
    if (mb_strlen($prenom) < 2) $errors[] = "Le prénom doit contenir au moins 2 caractères.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide.";
    if ($pwd !== '') {
        if (mb_strlen($pwd) < 8) $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
        if ($pwd !== $pwd2) $errors[] = "La confirmation du mot de passe ne correspond pas.";
    }
    if (!empty($errors)) {
        header("Location: /voyage/src/views/front/login/edit.php?error=" . urlencode(implode(' ', $errors)));
        exit();
    }

    // Update
    $userObj = new User($nom, $prenom, $pwd, $role, $email);
    $ctl = new UsersController();
    $ctl->update($userObj, $id);

    // Session
    $_SESSION['user']['nom']    = $nom;
    $_SESSION['user']['prenom'] = $prenom;
    $_SESSION['user']['email']  = $email;

    header("Location: /voyage/src/views/front/login/edit.php?success=" . urlencode("Profil mis à jour avec succès."));
    exit();

} catch (PDOException $e) {
    if ((string)$e->getCode() === '23000') {
        header("Location: /voyage/src/views/front/login/edit.php?error=" . urlencode("Cet email est déjà utilisé."));
        exit();
    }
    error_log("Profile update error: " . $e->getMessage());
    header("Location: /voyage/src/views/front/login/edit.php?error=" . urlencode("Erreur système. Réessayez."));
    exit();
} catch (Throwable $e) {
    error_log("Profile update fatal: " . $e->getMessage());
    header("Location: /voyage/src/views/front/login/edit.php?error=" . urlencode("Erreur inattendue."));
    exit();
}
