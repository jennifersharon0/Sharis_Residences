<?php
// confirmation_reservation.php - Page affichant les détails d'une réservation

require_once 'db.php'; // Inclusion du fichier de connexion à la base de données

$reservation = null;
$appartement = null;
$error_message = '';

if (isset($_GET['id_reservation']) && is_numeric($_GET['id_reservation'])) {
    $id_reservation = (int)$_GET['id_reservation'];

    try {
        // 1. Récupérer les détails de la réservation
        $stmt_reservation = $pdo->prepare("SELECT * FROM reservations WHERE id_reservation = :id_reservation");
        $stmt_reservation->execute(['id_reservation' => $id_reservation]);
        $reservation = $stmt_reservation->fetch(PDO::FETCH_ASSOC);

        if (!$reservation) {
            throw new Exception("Réservation non trouvée.");
        }

        // 2. Récupérer les détails de l'appartement lié à cette réservation
        $stmt_appartement = $pdo->prepare("SELECT nom, prix_nuit FROM appartements WHERE id_appartement = :id_appartement");
        $stmt_appartement->execute(['id_appartement' => $reservation['id_appartement']]);
        $appartement = $stmt_appartement->fetch(PDO::FETCH_ASSOC);

        if (!$appartement) {
            // L'appartement n'est plus dans la base de données (rare mais possible)
            $appartement = ['nom' => 'Appartement Inconnu', 'prix_nuit' => 0];
        }

    } catch (Exception $e) {
        $error_message = "Erreur : " . $e->getMessage();
    }
} else {
    $error_message = "ID de réservation manquant ou invalide.";
}

// Définir le titre de la page avant d'inclure le header
$page_title = 'Confirmation de Réservation';

// Inclusion du header
require_once 'header.php';
?>

    <main>
        <?php if ($error_message): ?>
            <p class="error-message"><?= htmlspecialchars($error_message) ?></p>
            <p style="text-align: center;"><a href="index.php" class="btn">Retour à l'accueil</a></p>
        <?php elseif ($reservation && $appartement): ?>
            <section class="confirmation-details">
                <h2 style="text-align: center; margin-bottom: 25px;">Votre réservation est confirmée !</h2>
                <p style="text-align: center; font-size: 1.1em; color: #28a745; font-weight: bold;">Merci pour votre réservation !</p>

                <div class="reservation-summary">
                    <h3>Détails de la réservation #<?= htmlspecialchars($reservation['id_reservation']) ?></h3>
                    <p><strong>Appartement :</strong> <?= htmlspecialchars($appartement['nom']) ?></p>
                    <p><strong>Nom du client :</strong> <?= htmlspecialchars($reservation['nom_client']) ?></p>
                    <p><strong>Email :</strong> <?= htmlspecialchars($reservation['email_client']) ?></p>
                    <p><strong>Date d'arrivée :</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($reservation['date_debut']))) ?></p>
                    <p><strong>Date de départ :</strong> <?= htmlspecialchars(date('d/m/Y', strtotime($reservation['date_fin']))) ?></p>
                    <?php
                        // Calcul de la durée et du prix total
                        $date1 = new DateTime($reservation['date_debut']);
                        $date2 = new DateTime($reservation['date_fin']);
                        $interval = $date1->diff($date2);
                        $nombre_nuits = $interval->days;
                        $prix_total = $nombre_nuits * $appartement['prix_nuit'];
                    ?>
                    <p><strong>Nombre de nuits :</strong> <?= htmlspecialchars($nombre_nuits) ?></p>
                    <p><strong>Prix total estimé :</strong> <?= htmlspecialchars(number_format($prix_total, 2, ',', ' ')) ?> €</p>
                    <p style="margin-top: 20px; font-style: italic;">Un email de confirmation a été envoyé à l'adresse fournie.</p>
                </div>
                <p style="text-align: center; margin-top: 30px;">
                    <a href="index.php" class="btn">Retour à l'accueil</a>
                    <a href="mes_reservations.php" class="btn" style="background-color: #6c757d; margin-left: 10px;">Voir mes réservations</a>
                </p>
            </section>
        <?php else: ?>
            <p class="error-message">Une erreur inattendue s'est produite lors de la confirmation de réservation.</p>
            <p style="text-align: center;"><a href="index.php" class="btn">Retour à l'accueil</a></p>
        <?php endif; ?>
    </main>

<?php
// Inclusion du footer
require_once 'footer.php';
?>