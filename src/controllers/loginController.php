<?php
session_start();
require_once __DIR__ . '/../../config/config.php';

class LoginController {
    public function login() {
        try {
            $db = new config();
            $pdo = $db->getConnexion();

            if (!isset($_POST['email'], $_POST['password'])) {
                header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Email ou mot de passe manquant."));
                exit();
            }

            $email = trim($_POST['email']);
            $password = $_POST['password'];

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Format d'email invalide."));
                exit();
            }

            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->bindValue(':email', $email, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

       if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user'] = [
        'id'     => $user['id'],
        'nom'    => $user['nom'],
        'prenom' => $user['prenom'],
        'email'  => $user['email'],
        'role'   => $user['role']
    ];
    session_regenerate_id(true);

    // ✅ Redirection selon rôle
    if (strtolower($user['role']) === 'admin' ) {
        header("Location: /voyage/src/views/back/dashboard/index.php");
        exit();
    } else if (strtolower($user['role']) === 'organisateur' ) 
    {
        header("Location: /voyage/src/views/back/organisateur/organisateur.php");
        exit();
    }
    else {
        header("Location: /voyage/src/views/front/home/index.php");
        exit();
    }
} else {
    header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Identifiants invalides."));
    exit();
}

        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            header("Location: /voyage/src/views/front/login/index.php?error=" . urlencode("Erreur système. Réessayez."));
            exit();
        }
    }
}

// Entry point
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    (new LoginController())->login();
} else {
    header("Location: /voyage/src/views/front/login/index.php");
    exit();
}
