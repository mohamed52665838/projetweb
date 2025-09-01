<?php
// ... en haut du fichier
require_once __DIR__ . '/../../config/config.php';

class OrganisateurController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Config::getConnexion();
    }

    /* -------------------------------------------------------
     * Déjà chez toi : create(), existsForUserEvent(), getByUser(), cancel()
     * ------------------------------------------------------- */

    /** Trouver une participation par id */
    public function find(int $id): ?array {
        $st = $this->pdo->prepare("SELECT * FROM participations WHERE id=:id");
        $st->execute([':id'=>$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Liste globale (admin) avec filtres simples */
public function getAll(?string $status = null, ?int $eventId = null, ?int $userId = null): array
{
    // 🔧 Normaliser les "fausses" valeurs vides
    if ($status === '')  $status  = null;
    if (empty($eventId)) $eventId = null; // 0 -> null
    if (empty($userId))  $userId  = null;

    $sql = "
        SELECT p.*,
               u.nom, u.prenom, u.email,
               e.nom AS event_nom, e.prix, e.date_debut, e.date_fin
        FROM participations p
        JOIN users u      ON u.id = p.user_id
        JOIN evenements e ON e.id = p.evenement_id
        WHERE (:st  IS NULL OR p.status       = :st)
          AND (:eid IS NULL OR p.evenement_id = :eid)
          AND (:uid IS NULL OR p.user_id      = :uid)
        ORDER BY p.created_at DESC
    ";

    $st = $this->pdo->prepare($sql);
    $st->bindValue(':st',  $status,  $status  === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $st->bindValue(':eid', $eventId, $eventId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $st->bindValue(':uid', $userId,  $userId  === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}


    /**
     * Admin: mettre à jour le statut
     * - autorisé : en_attente -> accepte | annule
     * - autorisé : accepte -> annule
     * - si annule -> remet nombre_participants = 0
     */
    public function updateStatus(int $id, string $newStatus, bool $adminMode = true): bool {
        $allowed = ['en_attente','accepte','annule'];
        if (!in_array($newStatus, $allowed, true)) return false;

        $row = $this->find($id);
        if (!$row) return false;

        $current = (string)$row['status'];
        if ($newStatus === $current) return true;

        if (!$adminMode) return false; // le participant ne passe pas par ici

        $ok = false;
        if ($current === 'en_attente' && in_array($newStatus, ['accepte','annule'], true)) $ok = true;
        if ($current === 'accepte'    && $newStatus === 'annule') $ok = true;

        if (!$ok) return false;

        if ($newStatus === 'annule') {
            $sql = "UPDATE participations
                    SET status='annule', nombre_participants=0, updated_at=NOW()
                    WHERE id=:id";
        } else {
            $sql = "UPDATE participations
                    SET status='accepte', updated_at=NOW()
                    WHERE id=:id";
        }

        $st = $this->pdo->prepare($sql);
        $st->execute([':id'=>$id]);
        return $st->rowCount() > 0;
    }

    /* -------------------------------------------------------
     * (Déjà donnés pour le dashboard, au cas où) :
     *  - countAll()
     *  - countByStatus()
     *  - latest($limit)
     * ------------------------------------------------------- */
}
