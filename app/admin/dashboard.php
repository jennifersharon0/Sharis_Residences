<?php
// app/admin/dashboard.php

// Inclure le fichier d'en-tête (connexion DB et session)
require_once __DIR__ . '/../templates/header.php'; // Remonter de deux niveaux pour atteindre app/templates/header.php

// --- Vérification des droits d'accès Administrateur ---
if (!isset($_SESSION['user_id']) || $_SESSION['user_le_role'] !== 'admin') {
    // Si l'utilisateur n'est pas connecté ou n'est pas administrateur, rediriger
    header('Location: ../../public/connexion.php'); // Redirige vers la page de connexion publique
    exit;
}

// Logique pour récupérer des statistiques si vous le souhaitez (optionnel pour l'instant)
// Ex: Nombre total d'appartements, de réservations, d'utilisateurs.
$total_appartements = 0;
$total_reservations = 0;
$total_clients = 0;

try {
    $stmt_appartements = $pdo->query("SELECT COUNT(*) FROM appartements");
    $total_appartements = $stmt_appartements->fetchColumn();

    $stmt_reservations = $pdo->query("SELECT COUNT(*) FROM reservations");
    $total_reservations = $stmt_reservations->fetchColumn();

    $stmt_clients = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE le_role = 'client'");
    $total_clients = $stmt_clients->fetchColumn();

} catch (PDOException $e) {
    // Gérer l'erreur, ne pas afficher en production
    // echo "Erreur de chargement des statistiques : " . $e->getMessage();
}

?>

<section class="admin-dashboard">
    <h2> Tableau de Bord </h2>
    <!-- <p>Bienvenue, <#?php echo htmlspecialchars($_SESSION['user_nom']); ?> (Administrateur).</p> -->


    <div class="dashboard-stats">
        <div class="stat-card">
            <h3>Appartements</h3>
            <p class="stat-value"><?php echo $total_appartements; ?></p>
            <a href="gerer_appartements.php" class="btn-stat">Gérer les appartements</a>
        </div>
        <div class="stat-card">
            <h3>Réservations</h3>
            <p class="stat-value"><?php echo $total_reservations; ?></p>
            <a href="gerer_reservations.php" class="btn-stat">Gérer les réservations</a>
        </div>
        <div class="stat-card">
            <h3>Clients</h3>
            <p class="stat-value"><?php echo $total_clients; ?></p>
            <a href="gerer_utilisateurs.php" class="btn-stat">Gérer les clients</a>
        </div>
    </div>


    <div class="admin-actions" style="margin-top: 40px;">
        <h3 style="color: var(--primary-blue); border-bottom: 2px solid var(--gold-accent); padding-bottom: 10px; margin-bottom: 20px;">
            Actions Rapides
        </h3>
        
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <a href="ajouter_appartement.php" class="btn-primary" style="padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">
                Ajouter un nouvel appartement
            </a>
            
            <a href="gerer_reservations.php?statut=en_attente" class="btn-secondary" style="padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">
                Voir les réservations en attente
            </a>
        </div>
    </div>


</section>

<?php
// Inclure le fichier de pied de page
require_once __DIR__ . '/../templates/footer.php'; // Remonter de deux niveaux pour atteindre app/templates/footer.php
?>