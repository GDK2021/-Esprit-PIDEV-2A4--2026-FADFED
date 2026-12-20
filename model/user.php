<?php 

class user{
    private int $id_user;
    private string $nom; 
    private string $prenom;
    private int $age;
    private string $genre;
    private string $email;
    private string $login;
    private string $mdp;
    private string $num_telephone;
    private string $pseudo;
    private string $bloodtype;
    private string $role;
    private string $date_inscription;
    
    
    
    public function __construct( 
                                    int $id_user ,
                                    string $nom  ,
                                    string $prenom ,
                                    int $age ,
                                    string $genre ,
                                    string $bloodtype ,
                                    string $role ,
                                    string $email ,
                                    string $pseudo ,
                                    string $login ,
                                    string $mdp ,
                                    string $num_telephone ,
                                    string $date_inscription 
                                    )
    {
        $this->id_user = $id_user;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->age = $age;
        $this->genre = $genre;
        $this->email = $email;
        $this->pseudo = $pseudo;
        $this->bloodtype = $bloodtype;
        $this->role = $role;
        $this->login = $login;
        $this->mdp = $mdp;
        $this->num_telephone = $num_telephone;
        $this->date_inscription = $date_inscription;

        
    }
    public function __get($prop){
        return $this->$prop; 
    }

    public function __set($prop , $value){
        $this->$prop = $value; 
    }



}


class admin extends user{
     private int $id_admin;
     private string  $niveau_acces;

     public function __construct( 
                                    int $id_user ,
                                    string $nom  ,
                                    string $prenom ,
                                    int $age ,
                                    string $genre ,
                                    string $bloodtype ,
                                    string $role ,
                                    string $email ,
                                    string $pseudo ,
                                    string $login ,
                                    string $mdp ,
                                    string $num_telephone ,
                                    string $date_inscription ,
                                    int $id_admin ,
                                    string  $niveau_acces
)
    {

        parent::__construct($id_user, $nom, $prenom, $age, $genre, $bloodtype, $role, $email, $pseudo, $login, $mdp, $num_telephone, $date_inscription);
        $this->niveau_acces = $niveau_acces;
        $this->id_admin = $id_admin;
    }

}

class Pharmacien extends user
{
    private int $id_pharmacie;
    private string $statut_pharmacie;

    public function __construct(
        user $utilisateur,
        int $id_pharmacie,
        string $statut_pharmacie
    ) {
        parent::__construct(
            $utilisateur->id_user,
            $utilisateur->nom,
            $utilisateur->prenom,
            $utilisateur->age,
            $utilisateur->genre,
            $utilisateur->bloodtype,
            $utilisateur->role,
            $utilisateur->email,
            $utilisateur->pseudo,
            $utilisateur->login,
            $utilisateur->mdp,
            $utilisateur->num_telephone,
            $utilisateur->date_inscription
        );
        $this->id_pharmacie = $id_pharmacie;
        $this->statut_pharmacie = $statut_pharmacie;
    }

    public function getIdPharmacie(): int
    {
        return $this->id_pharmacie;
    }

    public function getStatutPharmacie(): string
    {
        return $this->statut_pharmacie;
    }
}

