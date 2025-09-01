<?php
// /voyage/src/controllers/ParticipationsController.php
require_once __DIR__ . '/../../config/config.php';

class ParticipationController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Config::getConnexion();
    }

    /** Créer une participation */
    public function create(int $userId, int $eventId, int $nb = 1, string $status = 'en_attente'): bool {
        $sql = "INSERT INTO participations (user_id, evenement_id, nombre_participants, status)
                VALUES (:uid, :eid, :nb, :st)";
        $st = $this->pdo->prepare($sql);
        return $st->execute([
            ':uid' => $userId,
            ':eid' => $eventId,
            ':nb'  => max(0, $nb),
            ':st'  => $status
        ]);
    }

    /** Vérifie si l’utilisateur participe déjà (facultatif) */
    public function existsForUserEvent(int $userId, int $eventId): bool {
        $st = $this->pdo->prepare("SELECT 1 FROM participations WHERE user_id=:u AND evenement_id=:e LIMIT 1");
        $st->execute([':u'=>$userId, ':e'=>$eventId]);
        return (bool)$st->fetchColumn();
    }

    /** Liste des participations d’un utilisateur (avec infos événement) */
    // public function getByUser(int $userId): array {
    //     $sql = "SELECT p.*, e.nom AS event_nom, e.date_debut, e.date_fin, e.image_url
    //             FROM participations p
    //             JOIN evenements e ON e.id = p.evenement_id
    //             WHERE p.user_id = :uid
    //             ORDER BY p.created_at DESC";
    //     $st = $this->pdo->prepare($sql);
    //     $st->execute([':uid' => $userId]);
    //     return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    // }

/** Annuler seulement si en_attente + remettre le nombre à 0 */
public function cancel(int $participationId, int $userId): bool {
    $sql = "UPDATE participations
            SET status = 'annule',
                nombre_participants = 0,
                updated_at = NOW()
            WHERE id = :id AND user_id = :uid AND status = 'en_attente'";
    $st = $this->pdo->prepare($sql);
    $st->execute([':id'=>$participationId, ':uid'=>$userId]);
    return $st->rowCount() > 0;
}



    public function getByUser(int $userId): array {
    $sql = "SELECT 
                p.*, 
                e.nom AS event_nom, 
                e.date_debut, 
                e.date_fin, 
                e.image_url,
                e.prix,
                p.created_at AS date_participation
            FROM participations p
            JOIN evenements e ON e.id = p.evenement_id
            WHERE p.user_id = :uid
            ORDER BY p.created_at DESC";
    $st = $this->pdo->prepare($sql);
    $st->execute([':uid' => $userId]);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/** Total participations */
public function countAll(): int {
    $st = $this->pdo->query("SELECT COUNT(*) FROM participations");
    return (int)$st->fetchColumn();
}

/** Compter par statut, avec normalisation des clés manquantes */


/*
status     | c
-----------+---
en_attente | 5
accepte    | 2

*/
public function countByStatus(): array {
    $sql = "SELECT status, COUNT(*) c FROM participations GROUP BY status";
    $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

    // Normaliser pour toujours avoir les 3 clés
    $out = [
        'en_attente' => 0,
        'accepte'    => 0,
        'annule'     => 0,
    ];
    foreach ($rows as $st => $c) {
        $st = (string)$st;
        if (isset($out[$st])) $out[$st] = (int)$c;
    }
    return $out;
}

/** Dernières participations (pour un tableau si tu veux) */
public function latest(int $limit = 10): array {
    $sql = "SELECT p.*, u.nom, u.prenom, e.nom AS event_nom
            FROM participations p
            JOIN users u ON u.id = p.user_id
            JOIN evenements e ON e.id = p.evenement_id
            ORDER BY p.created_at DESC
            LIMIT :lim";
    $st = $this->pdo->prepare($sql);
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}


}
