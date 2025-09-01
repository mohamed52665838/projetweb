<?php
// /voyage/src/models/Participation.php

/**
 * Modèle Participation correspondant à la table `participations`
 * Colonnes :
 *  - id (INT UNSIGNED, PK, AI)
 *  - user_id (INT)                    → FK vers users(id)
 *  - evenement_id (INT UNSIGNED)      → FK vers evenements(id)
 *  - nombre_participants (INT UNSIGNED, default 0)
 *  - created_at (TIMESTAMP)
 *  - updated_at (TIMESTAMP)
 */
class Participation
{
    private $id = null;
    private $user_id = null;
    private $evenement_id = null;
    private $nombre_participants = 0;
   private string $status = 'en_attente';


    
    public function __construct($user_id = null, $evenement_id = null, $nombre_participants = 0, $status = 'en_attente')
    {
        $this->user_id = $user_id;
        $this->evenement_id = $evenement_id;
        $this->nombre_participants = (int)$nombre_participants;
        $this->status = $status;
    }

    // -------- Getters --------
    public function getId() { return $this->id; }
    public function getUserId() { return $this->user_id; }
    public function getEvenementId() { return $this->evenement_id; }
    public function getNombreParticipants() { return $this->nombre_participants; }
    public function getStatus() { return $this->status; }

    // -------- Setters --------
    public function setId($id) { $this->id = $id; }
    public function setUserId($user_id) { $this->user_id = $user_id; }
    public function setEvenementId($evenement_id) { $this->evenement_id = $evenement_id; }
    public function setNombreParticipants($n) { $this->nombre_participants = (int)$n; }
    public function setStatus($status) {
        $this->status = $status;
    }


   
}