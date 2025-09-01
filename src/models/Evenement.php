<?php
// /voyage/src/models/Evenement.php
class Evenement
{
    private $id;
    private $nom;
    private $description;
    private $prix;
    private $image_url;
    private $date_debut;
    private $date_fin;

    public function __construct($nom, $description, $prix, $image_url, $date_debut, $date_fin)
    {
        $this->nom         = $nom;
        $this->description = $description;
        $this->prix        = $prix;
        $this->image_url   = $image_url;
        $this->date_debut  = $date_debut;
        $this->date_fin    = $date_fin;
    }

    // Getters
    public function getId()          { return $this->id; }
    public function getNom()         { return $this->nom; }
    public function getDescription() { return $this->description; }
    public function getPrix()        { return $this->prix; }
    public function getImageUrl()    { return $this->image_url; }
    public function getDateDebut()   { return $this->date_debut; }
    public function getDateFin()     { return $this->date_fin; }

    // Setters
    public function setNom($v)         { $this->nom = $v; }
    public function setDescription($v) { $this->description = $v; }
    public function setPrix($v)        { $this->prix = $v; }
    public function setImageUrl($v)    { $this->image_url = $v; }
    public function setDateDebut($v)   { $this->date_debut = $v; }
    public function setDateFin($v)     { $this->date_fin = $v; }
}
