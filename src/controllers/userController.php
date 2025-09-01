<?php
// Ajuste le chemin si besoin :
require_once __DIR__ . '/../../config/config.php';
// require_once '../../config/config.php'; // <- si ton arborescence est différente

class UsersController {
    private $pdo;

    public function __construct() {
        $this->pdo = Config::getConnexion();
    }

    /* ================= LECTURE ================= */

    /** Tous les utilisateurs */
    // public function getUsers() {
    //     try {
    //         return $this->pdo->query("SELECT * FROM users ORDER BY id DESC");
    //     } catch (Exception $e) {
    //         die('Error: ' . $e->getMessage());
    //     }
    // }

    /** Tri simple par nom (asc|desc) */
    public function getUsersTri($sort = null) {
        try {
            if ($sort === 'asc') {
                $sql = "SELECT * FROM users ORDER BY nom ASC";
            } elseif ($sort === 'desc') {
                $sql = "SELECT * FROM users ORDER BY nom DESC";
            } else {
                $sql = "SELECT * FROM users ORDER BY id DESC";
            }
            return $this->pdo->query($sql);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /** Chercher par id (sécurisé) */
    /*
    [nom]=>"ahmed"
     [age]=>"salih"
    */
    public function find($id) {
        try {
            $st = $this->pdo->prepare("SELECT * FROM users WHERE id = :id");
            $st->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $st->execute();
            return $st->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /** Recherche par nom/prénom (LIKE) */
    public function searchByName($nomOuPrenom) {
        try {
            $sql = "SELECT * FROM users 
                    WHERE nom LIKE :q OR prenom LIKE :q OR CONCAT(nom,' ',prenom) LIKE :q
                    ORDER BY nom ASC";
            $st = $this->pdo->prepare($sql);
            $st->execute([':q' => "%$nomOuPrenom%"]);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    /* ================= ÉCRITURE ================= */

    /** Ajouter (password hashé) */
    public function add($user) {
        try {
            $st = $this->pdo->prepare("
                INSERT INTO users (nom, prenom, email, role, password)
                VALUES (:nom, :prenom, :email, :role, :password)
            ");
            $st->bindValue(':nom',      $user->getNom());
            $st->bindValue(':prenom',   $user->getPrenom());
            $st->bindValue(':email',    $user->getEmail());
            $st->bindValue(':role',     $user->getRole());
            $st->bindValue(':password', password_hash($user->getPassword(), PASSWORD_DEFAULT));
            $st->execute();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    /** Mettre à jour (si mot de passe vide → on ne le change pas) */
    public function update($user, $id) {
        try {
            if (empty($user->getPassword())) {
                $sql = "UPDATE users SET nom=:nom, prenom=:prenom, email=:email, role=:role WHERE id=:id";
                $st  = $this->pdo->prepare($sql);
                $st->execute([
                    ':nom'    => $user->getNom(),
                    ':prenom' => $user->getPrenom(),
                    ':email'  => $user->getEmail(),
                    ':role'   => $user->getRole(),
                    ':id'     => (int)$id
                ]);
            } else {
                $sql = "UPDATE users SET nom=:nom, prenom=:prenom, email=:email, role=:role, password=:password WHERE id=:id";
                $st  = $this->pdo->prepare($sql);
                $st->execute([
                    ':nom'      => $user->getNom(),
                    ':prenom'   => $user->getPrenom(),
                    ':email'    => $user->getEmail(),
                    ':role'     => $user->getRole(),
                    ':password' => password_hash($user->getPassword(), PASSWORD_DEFAULT),
                    ':id'       => (int)$id
                ]);
            }
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    /** Supprimer */
    public function delete($id) {
        try {
            $st = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
            $st->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $st->execute();
        } catch (Exception $e) {
            die('Error: ' . $e->getMessage());
        }
    }

    // À ajouter dans la classe UsersController

/** Nombre total d'utilisateurs */
public function countAll(): int {
    try {
        $st = $this->pdo->query("SELECT COUNT(*) AS c FROM users");
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return (int)$row['c'];
    } catch (Exception $e) {
        throw $e;
    }
}

/** Nombre d'utilisateurs groupés par rôle */
public function countByRole(): array {
    try {
        $st = $this->pdo->query("SELECT role, COUNT(*) AS c FROM users GROUP BY role");
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        // Normaliser le tableau de sortie: ['admin    '=>X, 'organisateur'=>Y, 'participant'=>Z]
        $out = ['admin'=>0, 'organisateur'=>0, 'participant'=>0];
        foreach ($rows as $r) {
            $role = strtolower(trim($r['role']));
            if (isset($out[$role])) {
                $out[$role] = (int)$r['c'];
            } else {
                // Si d'autres rôles existent, tu peux choisir de les inclure :
                $out[$role] = (int)$r['c'];
            }
        }
        return $out;
    } catch (Exception $e) {
        throw $e;
    }
}

}
