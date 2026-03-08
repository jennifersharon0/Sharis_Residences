<?php
// public/reservation.php

// Inclure le fichier d'en-tête (connexion DB et session)
require_once __DIR__ . '/../app/templates/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$appartement_id = $_GET['id'];
$appartement = null;
$error_message = '';
$success_message = '';
$disabled_dates_json = "[]"; // Variable pour stocker nos dates bloquées pour le JS

try {
    $sql_appartement = "SELECT id, titre, description_courte, prix_par_nuit, capacite_personnes, image_principale_url FROM appartements WHERE id = :id AND disponible = 1 AND est_supprime = 0";
    $stmt_appartement = $pdo->prepare($sql_appartement);
    $stmt_appartement->execute([':id' => $appartement_id]);
    $appartement = $stmt_appartement->fetch(PDO::FETCH_ASSOC);

    if (!$appartement) {
        $error_message = "Appartement introuvable ou actuellement indisponible.";
    } else {
        // --- NOUVEAUTÉ : Récupération des dates indisponibles ---
        $sql_dates = "SELECT date_arrivee, date_depart FROM reservations 
                      WHERE appartement_id = :id 
                      AND statut IN ('en_attente', 'confirmée')";
        $stmt_dates = $pdo->prepare($sql_dates);
        $stmt_dates->execute([':id' => $appartement_id]);
        $reservations_existantes = $stmt_dates->fetchAll(PDO::FETCH_ASSOC);

        // On formate les dates pour le JavaScript (Flatpickr attend "from" et "to")
        $dates_bloquees = [];
        foreach ($reservations_existantes as $resa) {
            $dates_bloquees[] = [
                "from" => $resa['date_arrivee'],
                "to" => $resa['date_depart']
            ];
        }
        $disabled_dates_json = json_encode($dates_bloquees);
    }
} catch (PDOException $e) {
    $error_message = "Erreur de base de données : " . $e->getMessage();
}

// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $appartement) {

    // VÉRIFICATION DE SÉCURITÉ (CSRF)
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = "Erreur de sécurité. Veuillez rafraîchir la page et réessayer.";
    } else {
        $nom_client = trim($_POST['nom_client'] ?? '');
        $email_client = trim($_POST['email_client'] ?? '');
        $date_arrivee = trim($_POST['date_arrivee'] ?? '');
        $date_depart = trim($_POST['date_depart'] ?? '');
        $nombre_personnes = (int)($_POST['nombre_personnes'] ?? 0);

        // Validation
        if (empty($nom_client)) {
            $error_message = "Le nom est obligatoire.";
        } elseif (empty($email_client) || !filter_var($email_client, FILTER_VALIDATE_EMAIL)) {
            $error_message = "L'adresse email est obligatoire et doit être valide.";
        } elseif (empty($date_arrivee) || empty($date_depart)) {
            $error_message = "Les dates d'arrivée et de départ sont obligatoires.";
        } elseif ($date_arrivee < date('Y-m-d')) {
            $error_message = "La date d'arrivée ne peut pas être dans le passé.";
        } elseif ($date_depart <= $date_arrivee) {
            $error_message = "La date de départ doit être postérieure à la date d'arrivée.";
        } elseif ($nombre_personnes <= 0 || $nombre_personnes > $appartement['capacite_personnes']) {
            $error_message = "Le nombre de personnes doit être compris entre 1 et {$appartement['capacite_personnes']}.";
        } else {
            // Vérification des dates (Disponibilité)
            try {
                $sql_disponibilite = "SELECT COUNT(*) FROM reservations 
                                      WHERE appartement_id = :appartement_id 
                                      AND statut IN ('en_attente', 'confirmée')
                                      AND (date_arrivee < :date_depart AND date_depart > :date_arrivee)";
                $stmt_disponibilite = $pdo->prepare($sql_disponibilite);
                $stmt_disponibilite->execute([
                    ':appartement_id' => $appartement_id,
                    ':date_arrivee' => $date_arrivee,
                    ':date_depart' => $date_depart
                ]);

                if ($stmt_disponibilite->fetchColumn() > 0) {
                    $error_message = "Désolé, l'appartement est déjà réservé à ces dates.";
                } else {
                    // Enregistrement
                    $utilisateur_id = $_SESSION['user_id'] ?? null;

                    if ($utilisateur_id === null) {
                        $sql_get_user_id = "SELECT id FROM utilisateurs WHERE email = :email";
                        $stmt_get_user_id = $pdo->prepare($sql_get_user_id);
                        $stmt_get_user_id->execute([':email' => $email_client]);
                        $user = $stmt_get_user_id->fetch(PDO::FETCH_ASSOC);
                        if ($user) $utilisateur_id = $user['id'];
                    }

                    $sql_insert = "INSERT INTO reservations (utilisateur_id, appartement_id, date_arrivee, date_depart, nombre_personnes, nom_client, email_client, statut)
                                   VALUES (:utilisateur_id, :appartement_id, :date_arrivee, :date_depart, :nombre_personnes, :nom_client, :email_client, 'en_attente')";
                    $pdo->prepare($sql_insert)->execute([
                        ':utilisateur_id' => $utilisateur_id,
                        ':appartement_id' => $appartement_id,
                        ':date_arrivee' => $date_arrivee,
                        ':date_depart' => $date_depart,
                        ':nombre_personnes' => $nombre_personnes,
                        ':nom_client' => $nom_client,
                        ':email_client' => $email_client,
                    ]);

                    $success_message = "Votre demande de réservation a bien été envoyée ! Nous vous contacterons très vite.";
                }
            } catch (PDOException $e) {
                $error_message = "Erreur lors de l'enregistrement : " . $e->getMessage();
            }
        }
    }
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" type="text/css" href="https://npmcdn.com/flatpickr/dist/themes/airbnb.css">

<div class="reservation-page-layout">
    <?php if ($appartement): ?>

        <div class="reservation-summary">
            <h2> Finalisez votre réservation </h2>
            <div class="appartement-card">
                <div class="apartment-image-container">
                    <img src="<?php echo htmlspecialchars($appartement['image_principale_url']); ?>" alt="Image de <?php echo htmlspecialchars($appartement['titre']); ?>" class="apartment-thumbnail-image">
                </div>
                <div class="apartment-details">
                    <h3><?php echo htmlspecialchars($appartement['titre']); ?></h3>
                    <p class="description"><?php echo htmlspecialchars($appartement['description_courte']); ?></p>
                    <div class="pricing-info">
                        <span class="current-price"><?php echo htmlspecialchars($appartement['prix_par_nuit']); ?> FCFA / nuit</span>
                        <span>Jusqu'à <?php echo htmlspecialchars($appartement['capacite_personnes']); ?> personnes</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="reservation-form-container filter-box">
            <?php if ($error_message): ?>
                <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
                <div class="apartment-actions" style="margin-top: 20px;">
                    <a href="mes_reservations.php" class="btn-primary">Mes réservations</a>
                    <a href="index.php" class="btn-secondary"> Retour à l'accueil</a>
                </div>
            <?php else: ?>
                <form action="reservation.php?id=<?php echo htmlspecialchars($appartement_id); ?>" method="POST" class="advanced-search-form">

                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="form-group">
                        <label for="nom_client">Nom complet</label>
                        <input type="text" id="nom_client" name="nom_client" value="<?php echo htmlspecialchars($_POST['nom_client'] ?? ($_SESSION['user_nom'] ?? '')); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email_client">Adresse Email</label>
                        <input type="email" id="email_client" name="email_client" value="<?php echo htmlspecialchars($_POST['email_client'] ?? ($_SESSION['user_email'] ?? '')); ?>" required>
                    </div>

                    <div class="form-group date-inputs">
                        <div class="date-field">
                            <label for="date_arrivee">Date d'arrivée</label>
                            <input type="text" id="date_arrivee" name="date_arrivee" placeholder="Sélectionnez la date" value="<?php echo htmlspecialchars($_POST['date_arrivee'] ?? ''); ?>" required>
                        </div>
                        <div class="date-field">
                            <label for="date_depart">Date de départ</label>
                            <input type="text" id="date_depart" name="date_depart" placeholder="Sélectionnez la date" value="<?php echo htmlspecialchars($_POST['date_depart'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nombre_personnes">Nombre de voyageurs</label>
                        <input type="number" id="nombre_personnes" name="nombre_personnes" min="1" max="<?php echo htmlspecialchars($appartement['capacite_personnes']); ?>" value="<?php echo htmlspecialchars($_POST['nombre_personnes'] ?? '1'); ?>" required>
                    </div>

                    <div class="form-actions" style="margin-top: 30px; display: flex; gap: 10px;">
                        <button type="submit" class="btn-primary" style="flex: 2;">Confirmer la réservation</button>
                        <a href="details_appartement.php?id=<?php echo htmlspecialchars($appartement_id); ?>" class="btn-secondary" style="flex: 1; text-align: center;">Annuler</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="message error" style="width: 100%; text-align: center;">
            <?php echo htmlspecialchars($error_message); ?><br><br>
            <a href="index.php" class="btn-secondary">Retour à l'accueil</a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/fr.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // On récupère les dates bloquées injectées par PHP
    const disabledDates = <?php echo $disabled_dates_json; ?>;

    // Configuration pour la date de départ
    const departPicker = flatpickr("#date_depart", {
        locale: "fr",
        dateFormat: "Y-m-d",
        minDate: new Date().fp_incr(1), // Demain au minimum
        disable: disabledDates
    });

    // Configuration pour la date d'arrivée
    flatpickr("#date_arrivee", {
        locale: "fr",
        dateFormat: "Y-m-d",
        minDate: "today", // Aujourd'hui au minimum
        disable: disabledDates,
        onChange: function(selectedDates, dateStr, instance) {
            // Petite magie UX : Quand on choisit l'arrivée, la date de départ 
            // doit au minimum être le lendemain de l'arrivée !
            if (selectedDates.length > 0) {
                let minDepartDate = new Date(selectedDates[0]);
                minDepartDate.setDate(minDepartDate.getDate() + 1);
                departPicker.set('minDate', minDepartDate);
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../app/templates/footer.php'; ?>