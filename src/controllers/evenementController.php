<?php
// /voyage/src/controllers/evenementController.php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../models/Evenement.php';

class EvenementController
{
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Config::getConnexion();
    }

    /* -------------------- CRUD -------------------- */

    public function add(Evenement $e): bool {
        $sql = "INSERT INTO evenements (nom, description, prix, image_url, date_debut, date_fin)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $e->getNom(),
            $e->getDescription(),
            $e->getPrix(),
            $e->getImageUrl(),   // ⚠️ l’image est déjà gérée dans la vue (upload)
            $e->getDateDebut(),
            $e->getDateFin()
        ]);
    }

    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM evenements ORDER BY date_debut DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM evenements WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function update(Evenement $e, int $id): bool {
        $sql = "UPDATE evenements
                   SET nom = ?, description = ?, prix = ?, image_url = ?, date_debut = ?, date_fin = ?
                 WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            $e->getNom(),
            $e->getDescription(),
            $e->getPrix(),
            $e->getImageUrl(),   // ⚠️ idem : image déjà gérée dans la vue
            $e->getDateDebut(),
            $e->getDateFin(),
            $id
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM evenements WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /* -------------------- Stats / Sélections -------------------- */

    public function countAll(): int {
        $st = $this->pdo->query("SELECT COUNT(*) AS c FROM evenements");
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return (int)$row['c'];
    }

    public function getUpcoming(int $limit = 10): array {
        $sql = "SELECT * 
                FROM evenements
                WHERE date_debut >= CURDATE()
                ORDER BY date_debut ASC
                LIMIT :lim";
        $st = $this->pdo->prepare($sql);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
