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

        $this->niveau_acces = $niveau_acces;
        $this->id_admin = $id_admin;
        parent::__construct($id_user , $nom  , $prenom , $age , $genre , $bloodtype , $role , $email , $pseudo );
    }

}


