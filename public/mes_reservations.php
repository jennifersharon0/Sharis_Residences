<?php
// public/mes_reservations.php

// Inclure le fichier d'en-tête (connexion DB et session)
require_once __DIR__ . '/../app/templates/header.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    // Rediriger vers la page de connexion si non connecté
    header('Location: connexion.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$reservations = [];
$error_message = '';
$success_message = '';

// --- Traitement de l'annulation de réservation (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_reservation_id'])) {
    $reservation_to_cancel_id = (int)$_POST['cancel_reservation_id'];

    try {
        // Vérifier que la réservation appartient bien à l'utilisateur connecté
        // et qu'elle est dans un statut annulable (par exemple, 'confirmée' ou 'en_attente')
        $sql_check_reservation = "SELECT date_arrivee, statut FROM reservations WHERE id = :id AND utilisateur_id = :user_id";
        $stmt_check_reservation = $pdo->prepare($sql_check_reservation);
        $stmt_check_reservation->execute([
            ':id' => $reservation_to_cancel_id,
            ':user_id' => $user_id
        ]);
        $reservation_info = $stmt_check_reservation->fetch(PDO::FETCH_ASSOC);

        if (!$reservation_info) {
            $error_message = "Réservation introuvable ou vous n'êtes pas autorisé à l'annuler.";
        } elseif ($reservation_info['statut'] === 'annulée' || $reservation_info['statut'] === 'terminée') {
            $error_message = "Cette réservation ne peut pas être annulée car elle est déjà " . $reservation_info['statut'] . ".";
        } elseif (strtotime($reservation_info['date_arrivee']) <= strtotime(date('Y-m-d'))) {
            // Optionnel : Empêcher l'annulation si la date d'arrivée est passée ou aujourd'hui
            $error_message = "Impossible d'annuler une réservation dont la date d'arrivée est passée ou est aujourd'hui.";
        } else {
            // Mettre à jour le statut de la réservation à 'annulée'
            $sql_cancel = "UPDATE reservations SET statut = 'annulée' WHERE id = :id AND utilisateur_id = :user_id";
            $stmt_cancel = $pdo->prepare($sql_cancel);
            $stmt_cancel->execute([
                ':id' => $reservation_to_cancel_id,
                ':user_id' => $user_id
            ]);
            $success_message = "Votre réservation a été annulée avec succès.";
        }
    } catch (PDOException $e) {
        $error_message = "Erreur lors de l'annulation de la réservation : " . $e->getMessage();
    }
}

// --- Traitement de la suppression de réservation (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_reservation_id'])) {
    $reservation_to_delete_id = (int)$_POST['delete_reservation_id'];

    try {
        // Vérifier que la réservation appartient bien à l'utilisateur connecté
        // et qu'elle est dans le statut 'annulée'
        $sql_check_reservation = "SELECT statut FROM reservations WHERE id = :id AND utilisateur_id = :user_id";
        $stmt_check_reservation = $pdo->prepare($sql_check_reservation);
        $stmt_check_reservation->execute([
            ':id' => $reservation_to_delete_id,
            ':user_id' => $user_id
        ]);
        $reservation_info = $stmt_check_reservation->fetch(PDO::FETCH_ASSOC);

        if (!$reservation_info) {
            $error_message = "Réservation introuvable ou vous n'êtes pas autorisé à la supprimer.";
        } elseif ($reservation_info['statut'] !== 'annulée') {
            $error_message = "Vous ne pouvez supprimer que les réservations annulées.";
        } else {
            // Supprimer la réservation
            $sql_delete = "DELETE FROM reservations WHERE id = :id AND utilisateur_id = :user_id";
            $stmt_delete = $pdo->prepare($sql_delete);
            $stmt_delete->execute([
                ':id' => $reservation_to_delete_id,
                ':user_id' => $user_id
            ]);
            $success_message = "Votre réservation a été supprimée avec succès.";
        }
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la suppression de la réservation : " . $e->getMessage();
    }
}


// --- Récupération des réservations de l'utilisateur ---
try {
    $sql_reservations = "
        SELECT 
            r.id, r.date_arrivee, r.date_depart, r.nombre_personnes, r.statut, r.date_reservation,
            a.titre AS appartement_titre, a.ville AS appartement_ville, a.prix_par_nuit, a.image_principale_url
        FROM 
            reservations r
        JOIN 
            appartements a ON r.appartement_id = a.id
        WHERE 
            r.utilisateur_id = :user_id
        ORDER BY 
            r.date_arrivee DESC, r.date_reservation DESC
    ";
    $stmt_reservations = $pdo->prepare($sql_reservations);
    $stmt_reservations->execute([':user_id' => $user_id]);
    $reservations = $stmt_reservations->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération de vos réservations : " . $e->getMessage();
    // En production, logger l'erreur
}
?>

<section class="my-reservations-section">
    <h2>Mes Réservations</h2>

    <?php if ($error_message): ?>
        <p class="message error"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <p class="message success"><?php echo htmlspecialchars($success_message); ?></p>
    <?php endif; ?>

    <?php if (empty($reservations)): ?>
        <p>Vous n'avez pas encore de réservations.</p>
        <p><a href="recherche.php" class="btn-primary">Rechercher un appartement</a></p>
    <?php else: ?>
        <div class="reservations-list">
            <?php foreach ($reservations as $reservation): ?>
                <div class="reservation-card <?php echo htmlspecialchars($reservation['statut']); ?>">
                    <div class="reservation-image">
                        <img src="<?php echo htmlspecialchars($reservation['image_principale_url']); ?>" alt="Image de <?php echo htmlspecialchars($reservation['appartement_titre']); ?>">
                    </div>
                    <div class="reservation-details">
                        <h3><?php echo htmlspecialchars($reservation['appartement_titre']); ?></h3>
                        <p><strong>Lieu :</strong> <?php echo htmlspecialchars($reservation['appartement_ville']); ?></p>
                        <p><strong>Arrivée :</strong> <?php echo htmlspecialchars(date('d/m/Y', strtotime($reservation['date_arrivee']))); ?></p>
                        <p><strong>Départ :</strong> <?php echo htmlspecialchars(date('d/m/Y', strtotime($reservation['date_depart']))); ?></p>
                        <p><strong>Personnes :</strong> <?php echo htmlspecialchars($reservation['nombre_personnes']); ?></p>
                        <p><strong>Statut :</strong> <span class="status-<?php echo htmlspecialchars($reservation['statut']); ?>"><?php echo htmlspecialchars(ucfirst($reservation['statut'])); ?></span></p>
                        <p class="date-booked">Réservé le : <?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($reservation['date_reservation']))); ?></p>

                        <?php
                        // Condition pour afficher le bouton Annuler
                        $can_cancel = false;
                        if ($reservation['statut'] === 'en_attente' || $reservation['statut'] === 'confirmée') {
                            // Optionnel : Ajouter une règle pour ne pas annuler si trop proche de la date d'arrivée
                            $jours_restants = (strtotime($reservation['date_arrivee']) - time()) / (60 * 60 * 24);
                            if ($jours_restants > 1) { // Par exemple, si l'annulation est possible au moins 1 jour avant l'arrivée
                                $can_cancel = true;
                            }
                        }
                        ?>

                        <?php if ($can_cancel): ?>
                            <form action="mes_reservations.php" method="POST" class="cancel-form" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ?');">
                                <input type="hidden" name="cancel_reservation_id" value="<?php echo htmlspecialchars($reservation['id']); ?>">
                                <button type="submit" class="btn-cancel">Annuler la réservation</button>
                            </form>
                        <?php endif; ?>

                        <?php 
                        // Condition pour afficher le bouton Supprimer
                        if ($reservation['statut'] === 'annulée'): ?>
                            <form action="mes_reservations.php" method="POST" class="delete-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer définitivement cette réservation ? Cette action est irréversible.');">
                                <input type="hidden" name="delete_reservation_id" value="<?php echo htmlspecialchars($reservation['id']); ?>">
                                <button type="submit" class="btn-delete">Supprimer la réservation</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
// Inclure le fichier de pied de page
require_once __DIR__ . '/../app/templates/footer.php';
?>