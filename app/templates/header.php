<?php
// app/templates/header.php

// 1. En-têtes de sécurité HTTP (À placer avant tout affichage HTML)
header('X-Frame-Options: DENY'); // Empêche le site d'être affiché dans un iframe (Clickjacking)
header('X-XSS-Protection: 1; mode=block'); // Force la protection XSS du navigateur
header('X-Content-Type-Options: nosniff'); // Empêche le navigateur de deviner le type de fichier

// 2. Configuration sécurisée de la session
if (session_status() === PHP_SESSION_NONE) {
    // Paramètres de sécurité pour les cookies de session
    ini_set('session.cookie_httponly', 1); // Empêche l'accès au cookie via JavaScript
    ini_set('session.cookie_samesite', 'Strict'); // Empêche l'envoi du cookie depuis d'autres sites (Protection CSRF)
    // ini_set('session.cookie_secure', 1); // Décommente cette ligne quand ton site sera en ligne avec HTTPS
    
    session_start();
}

// 3. Génération d'un jeton CSRF (Cross-Site Request Forgery) pour les formulaires
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Inclure le fichier de connexion à la base de données
require_once __DIR__ . '/../config/db.php'; 

// Variables pour l'état de connexion avec protection XSS renforcée
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? htmlspecialchars($_SESSION['user_nom'], ENT_QUOTES, 'UTF-8') : '';
$user_role = $is_logged_in ? htmlspecialchars($_SESSION['user_le_role'], ENT_QUOTES, 'UTF-8') : '';

// Définition de l'URL de base
$base_url = "/Sharis_Residences"; 

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SHARIS RESIDENCES</title>
    <link rel="stylesheet" href="<?php echo $base_url; ?>/public/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    
    <?php if ($user_role === 'admin'): ?>
        <link rel="stylesheet" href="<?php echo $base_url; ?>/public/css/admin.css">
    <?php endif; ?>
</head>
<body>
    <header class="main-header">
        <div class="container">
            <div class="logo">
                <a href="<?php echo $base_url; ?>/public/index.php">
                    <img src="<?php echo $base_url; ?>/public/images/logo-sharis.png" alt="Logo SR">
                    <span class="nom-marque">SHARIS RESIDENCES</span>
                </a>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="<?php echo $base_url; ?>/public/index.php">Accueil</a></li>
                    <li><a href="<?php echo $base_url; ?>/public/recherche.php">Rechercher</a></li>
                    
                    <?php if ($is_logged_in): ?>
                        
                        <?php if ($user_role === 'admin'): ?>
                            <li><a href="<?php echo $base_url; ?>/app/admin/dashboard.php">Administration</a></li>
                        <?php endif; ?>
                        
                        <li><a href="<?php echo $base_url; ?>/public/mes_reservations.php">Mes réservations</a></li>
                        <li class="user-info">Bonjour, <?php echo $user_name; ?> </li>
                        <li><a href="<?php echo $base_url; ?>/public/mon_profil.php">Mon Profil</a></li>
                        <li><a href="<?php echo $base_url; ?>/public/deconnexion.php" class="btn-logout">Déconnexion</a></li>
                        
                    <?php else: ?>
                        <li><a href="<?php echo $base_url; ?>/public/connexion.php">Connexion</a></li>
                        <li><a href="<?php echo $base_url; ?>/public/inscription.php">Inscription</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>
    
    <main class="container content-main">