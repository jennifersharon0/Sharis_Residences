<?php
// db.php - Fichier de connexion à la base de données

// Paramètres de connexion
$db_host = 'localhost'; // L'hôte de votre base de données (généralement localhost)
$db_name = 'beautiful_'; // Le nom de la base de données que nous avons définie
$db_user = 'root'; // Votre nom d'utilisateur MySQL (souvent 'root' par défaut)
$db_pass = ''; // Votre mot de passe MySQL (souvent vide par défaut)

try {
    // Création de l'instance PDO
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
} catch (PDOException $e) {
    // En cas d'erreur de connexion, affiche un message et arrête le script
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>