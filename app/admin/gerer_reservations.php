<?php
// app/admin/gerer_reservations.php

require_once __DIR__ . '/../templates/header.php';

// Vérification des droits d'accès Administrateur
if (!isset($_SESSION['user_id']) || $_SESSION['user_le_role'] !== 'admin') {
    header('Location: ../../public/connexion.php');
    exit;
}

$reservations = [];
$message = '';
$current_filter_statut = $_GET['statut'] ?? 'all'; // Récupère le statut de filtre de l'URL, par défaut 'all'

// --- Traitement de la mise à jour du statut d'une réservation (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_id'], $_POST['new_statut'])) {
    $reservation_id_to_update = (int)$_POST['reservation_id'];
    $new_statut = trim($_POST['new_statut']);

    // Liste des statuts autorisés pour la validation
    $allowed_statuses = ['en_attente', 'confirmée', 'annulée', 'terminée'];

    if (!in_array($new_statut, $allowed_statuses)) {
        $message = "<p class='message error'>Statut de réservation invalide.</p>";
    } else {
        try {
            $sql_update_statut = "UPDATE reservations SET statut = :new_statut WHERE id = :id";
            $stmt_update_statut = $pdo->prepare($sql_update_statut);
            $stmt_update_statut->execute([
                ':new_statut' => $new_statut,
                ':id' => $reservation_id_to_update
            ]);
            $message = "<p class='message success'>Statut de la réservation #" . htmlspecialchars($reservation_id_to_update) . " mis à jour à '" . htmlspecialchars(ucfirst($new_statut)) . "'.</p>";
        } catch (PDOException $e) {
            $message = "<p class='message error'>Erreur lors de la mise à jour du statut : " . $e->getMessage() . "</p>";
        }
    }
}

// --- Récupération des réservations avec filtres ---
try {
    $sql = "
        SELECT 
            r.id, r.date_arrivee, r.date_depart, r.nombre_personnes, r.statut, r.date_reservation,
            a.titre AS appartement_titre, a.ville AS appartement_ville,
            u.nom AS client_nom, u.email AS client_email
        FROM 
            reservations r
        JOIN 
            appartements a ON r.appartement_id = a.id
        LEFT JOIN 
            utilisateurs u ON r.utilisateur_id = u.id
    ";

    $params = [];
    if ($current_filter_statut !== 'all') {
        $sql .= " WHERE r.statut = :statut";
        $params[':statut'] = $current_filter_statut;
    }

    $sql .= " ORDER BY r.date_reservation DESC"; // Tri par date de réservation la plus récente en premier

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $message = "<p class='message error'>Erreur lors de la récupération des réservations : " . $e->getMessage() . "</p>";
}

?>

<section class="admin-content">
    <h2>Gérer les Réservations</h2>

    <?php echo $message; // Affiche les messages (succès/erreur) ?>

    <div class="filter-options">
        <label for="filter_statut">Filtrer par statut :</label>
        <select id="filter_statut" onchange="window.location.href = 'gerer_reservations.php?statut=' + this.value;">
            <option value="all" <?php echo ($current_filter_statut === 'all') ? 'selected' : ''; ?>>Toutes</option>
            <option value="en_attente" <?php echo ($current_filter_statut === 'en_attente') ? 'selected' : ''; ?>>En attente</option>
            <option value="confirmée" <?php echo ($current_filter_statut === 'confirmée') ? 'selected' : ''; ?>>Confirmée</option>
            <option value="annulée" <?php echo ($current_filter_statut === 'annulée') ? 'selected' : ''; ?>>Annulée</option>
            <option value="terminée" <?php echo ($current_filter_statut === 'terminée') ? 'selected' : ''; ?>>Terminée</option>
        </select>
    </div>

    <?php if (empty($reservations)): ?>
        <div class="empty-state">
            Aucune réservation trouvée pour les critères actuels.
        </div>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID Résa</th>
                    <th>Appartement</th>
                    <th>Client (Email)</th>
                    <th>Arrivée</th>
                    <th>Départ</th>
                    <th>Nb Pers.</th>
                    <th>Statut</th>
                    <th>Date Résa</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($reservation['id']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($reservation['appartement_titre']); ?><br>
                            <small><?php echo htmlspecialchars($reservation['appartement_ville']); ?></small>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($reservation['client_nom'] ?? 'N/A'); ?><br>
                            <small><?php echo htmlspecialchars($reservation['client_email'] ?? 'N/A'); ?></small>
                        </td>
                        <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($reservation['date_arrivee']))); ?></td>
                        <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($reservation['date_depart']))); ?></td>
                        <td><?php echo htmlspecialchars($reservation['nombre_personnes']); ?></td>
                        <td><span class="status-<?php echo htmlspecialchars($reservation['statut']); ?>"><?php echo htmlspecialchars(ucfirst($reservation['statut'])); ?></span></td>
                        <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($reservation['date_reservation']))); ?></td>
                        <td>
                            <form action="gerer_reservations.php?statut=<?php echo htmlspecialchars($current_filter_statut); ?>" method="POST" style="display:inline-block;">
                                <input type="hidden" name="reservation_id" value="<?php echo htmlspecialchars($reservation['id']); ?>">
                                <select name="new_statut" onchange="this.form.submit()">
                                    <option value="en_attente" <?php echo ($reservation['statut'] === 'en_attente') ? 'selected' : ''; ?>>En attente</option>
                                    <option value="confirmée" <?php echo ($reservation['statut'] === 'confirmée') ? 'selected' : ''; ?>>Confirmée</option>
                                    <option value="annulée" <?php echo ($reservation['statut'] === 'annulée') ? 'selected' : ''; ?>>Annulée</option>
                                    <option value="terminée" <?php echo ($reservation['statut'] === 'terminée') ? 'selected' : ''; ?>>Terminée</option>
                                </select>
                            </form>
                            </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<div class="admin-actions-bottom">
    <a href="dashboard.php" class="btn-secondary">Retour au Tableau de Bord</a>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>