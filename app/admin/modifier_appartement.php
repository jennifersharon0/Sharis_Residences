<?php
// app/admin/modifier_appartement.php

require_once __DIR__ . '/../templates/header.php';

// Vérification des droits d'accès Administrateur
if (!isset($_SESSION['user_id']) || $_SESSION['user_le_role'] !== 'admin') {
    header('Location: ../../public/connexion.php');
    exit;
}

$appartement = null;
$error_message = '';
$success_message = '';

// Vérifier si un ID d'appartement est passé dans l'URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: gerer_appartements.php'); // Redirige si l'ID est manquant ou invalide
    exit;
}

$appartement_id = (int)$_GET['id'];

// --- Récupération des données de l'appartement existant ---
try {
    $sql_fetch_appartement = "SELECT * FROM appartements WHERE id = :id";
    $stmt_fetch_appartement = $pdo->prepare($sql_fetch_appartement);
    $stmt_fetch_appartement->execute([':id' => $appartement_id]);
    $appartement = $stmt_fetch_appartement->fetch(PDO::FETCH_ASSOC);

    if (!$appartement) {
        $error_message = "Appartement introuvable.";
        // Optionnel: rediriger si non trouvé
        // header('Location: gerer_appartements.php'); exit;
    }
} catch (PDOException $e) {
    $error_message = "Erreur lors du chargement de l'appartement : " . $e->getMessage();
}

// --- Traitement du formulaire de modification (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $appartement) {
    // Récupération et nettoyage des données du formulaire
    $titre = trim($_POST['titre'] ?? '');
    $description_courte = trim($_POST['description_courte'] ?? '');
    $description_longue = trim($_POST['description_longue'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $secteur = trim($_POST['secteur'] ?? '');
    #$pays = trim($_POST['pays'] ?? '');
    $prix_par_nuit = floatval($_POST['prix_par_nuit'] ?? 0);
    $nombre_chambres = intval($_POST['nombre_chambres'] ?? 0);
    $nombre_lits = intval($_POST['nombre_lits'] ?? 0);
    $capacite_personnes = intval($_POST['capacite_personnes'] ?? 0);
    $disponible = isset($_POST['disponible']) ? 1 : 0;

    $image_principale_url = $appartement['image_principale_url']; // Par défaut, garder l'ancienne URL

    // --- Gestion de l'upload de l'image principale (si une nouvelle image est sélectionnée) ---
    if (isset($_FILES['image_principale']) && $_FILES['image_principale']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../public/uploads/'; // Chemin absolu vers public/uploads/
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5 Mo

        $file_name = $_FILES['image_principale']['name'];
        $file_tmp_name = $_FILES['image_principale']['tmp_name'];
        $file_size = $_FILES['image_principale']['size'];
        $file_type = $_FILES['image_principale']['type'];

        // Validation du fichier
        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Seuls les fichiers JPG, PNG et GIF sont autorisés pour l'image principale.";
        } elseif ($file_size > $max_size) {
            $error_message = "La taille de l'image principale ne doit pas dépasser 5 Mo.";
        } else {
            // Générer un nom de fichier unique
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_file_name = uniqid('img_', true) . '.' . $file_extension;
            $destination_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                // Succès de l'upload, mettre à jour l'URL
                $image_principale_url = '/Sharis_Residences/public/uploads/' . $new_file_name;

                // Optionnel : Supprimer l'ancienne image si elle existe et est bien dans le dossier uploads
                // Cela nécessite une logique plus fine pour s'assurer que l'ancienne image est bien celle uploadée par le système
                // et non une image externe, et que personne d'autre ne l'utilise.
                // Pour l'instant, nous ne le ferons pas pour éviter des suppressions accidentelles.
            } else {
                $error_message = "Erreur lors de l'upload de la nouvelle image principale.";
            }
        }
    }


    // 1. Validation des données
    if (empty($titre) || empty($description_courte) || empty($description_longue) || empty($adresse) || empty($ville)) {
        $error_message = "Veuillez remplir tous les champs obligatoires (titre, descriptions, adresse, ville, pays).";
    } elseif ($prix_par_nuit <= 0) {
        $error_message = "Le prix par nuit doit être un nombre positif.";
    } elseif ($nombre_chambres <= 0 || $nombre_lits <= 0 || $capacite_personnes <= 0) {
        $error_message = "Le nombre de chambres, de lits et la capacité doivent être supérieurs à zéro.";
    } elseif (empty($image_principale_url)) { // Vérifier que nous avons une URL d'image (nouvelle ou ancienne)
        if (empty($error_message)) { // Si pas d'erreur d'upload, mais l'image_principale_url est vide
            $error_message = "L'appartement doit avoir une image principale.";
        }
    }

    // Si pas d'erreur, procéder à la mise à jour
    if (empty($error_message)) {
        try {
            // Mise à jour de l'appartement dans la base de données
            $sql_update_appartement = "UPDATE appartements SET
                                       titre = :titre,
                                       description_courte = :description_courte,
                                       description_longue = :description_longue,
                                       adresse = :adresse,
                                       ville = :ville,
                                       secteur = :secteur,
                                       prix_par_nuit = :prix_par_nuit,
                                       nombre_chambres = :nombre_chambres,
                                       nombre_lits = :nombre_lits,
                                       capacite_personnes = :capacite_personnes,
                                       image_principale_url = :image_principale_url,
                                       disponible = :disponible
                                       WHERE id = :id";
            $stmt_update_appartement = $pdo->prepare($sql_update_appartement);
            $stmt_update_appartement->execute([
                ':titre' => $titre,
                ':description_courte' => $description_courte,
                ':description_longue' => $description_longue,
                ':adresse' => $adresse,
                ':ville' => $ville,
                ':secteur' => $secteur,
                ':prix_par_nuit' => $prix_par_nuit,
                ':nombre_chambres' => $nombre_chambres,
                ':nombre_lits' => $nombre_lits,
                ':capacite_personnes' => $capacite_personnes,
                ':image_principale_url' => $image_principale_url, // Utilisez l'URL (nouvelle ou ancienne)
                ':disponible' => $disponible,
                ':id' => $appartement_id,
            ]);

            $success_message = "L'appartement '<strong>" . htmlspecialchars($titre) . "</strong>' a été mis à jour avec succès !";
            // Recharger les données de l'appartement après la mise à jour pour refléter les changements
            $stmt_fetch_appartement = $pdo->prepare($sql_fetch_appartement); // Re-préparer au cas où
            $stmt_fetch_appartement->execute([':id' => $appartement_id]);
            $appartement = $stmt_fetch_appartement->fetch(PDO::FETCH_ASSOC); // Re-charger les données

        } catch (PDOException $e) {
            $error_message = "Erreur lors de la mise à jour de l'appartement : " . $e->getMessage();
        }
    }
}

?>

<section class="admin-content">
    <h2>Modifier l'Appartement</h2>

    <?php if ($error_message): ?>
        <p class="message error"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <p class="message success"><?php echo $success_message; ?></p>
    <?php endif; ?>

    <?php if ($appartement): // Afficher le formulaire seulement si l'appartement a été trouvé 
    ?>
        <form action="modifier_appartement.php?id=<?php echo htmlspecialchars($appartement['id']); ?>" method="POST" class="admin-form" enctype="multipart/form-data">
            <div class="form-group">
                <label for="titre">Nom de l'appartement :</label>
                <input type="text" id="titre" name="titre" value="<?php echo htmlspecialchars($_POST['titre'] ?? $appartement['titre']); ?>" required>
            </div>

            <div class="form-group">
                <label for="description_courte">Description Courte :</label>
                <textarea id="description_courte" name="description_courte" rows="3" required><?php echo htmlspecialchars($_POST['description_courte'] ?? $appartement['description_courte']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="description_longue">Description Longue :</label>
                <textarea id="description_longue" name="description_longue" rows="6" required><?php echo htmlspecialchars($_POST['description_longue'] ?? $appartement['description_longue']); ?></textarea>
            </div>

            <div class="form-group">
                <label for="adresse">Adresse :</label>
                <input type="text" id="adresse" name="adresse" value="<?php echo htmlspecialchars($_POST['adresse'] ?? $appartement['adresse']); ?>" required>
            </div>

            <div class="form-group">
                <label for="ville">Ville :</label>
                <input type="text" id="ville" name="ville" value="<?php echo htmlspecialchars($_POST['ville'] ?? $appartement['ville']); ?>" required>
            </div>

            <div class="form-group">
                <label for="code_postal">Secteur :</label>
                <input type="text" id="code_postal" name="secteur" value="<?php echo htmlspecialchars($_POST['secteur'] ?? $appartement['secteur']); ?>">
            </div>

            <!--<div class="form-group">
                <label for="pays">Pays :</label>
                <input type="text" id="pays" name="pays" value="<?php echo htmlspecialchars($_POST['pays'] ?? $appartement['pays']); ?>" required>
            </div> -->

            <div class="form-group">
                <label for="prix_par_nuit">Prix par nuit (FCFA) :</label>
                <input type="number" id="prix_par_nuit" name="prix_par_nuit" step="0.01" min="0.01" value="<?php echo htmlspecialchars($_POST['prix_par_nuit'] ?? $appartement['prix_par_nuit']); ?>" required>
            </div>

            <div class="form-group">
                <label for="nombre_chambres">Nombre de chambres :</label>
                <input type="number" id="nombre_chambres" name="nombre_chambres" min="1" value="<?php echo htmlspecialchars($_POST['nombre_chambres'] ?? $appartement['nombre_chambres']); ?>" required>
            </div>

            <div class="form-group">
                <label for="nombre_lits">Nombre de lits :</label>
                <input type="number" id="nombre_lits" name="nombre_lits" min="1" value="<?php echo htmlspecialchars($_POST['nombre_lits'] ?? $appartement['nombre_lits']); ?>" required>
            </div>

            <div class="form-group">
                <label for="capacite_personnes">Nombre de personnes :</label>
                <input type="number" id="capacite_personnes" name="capacite_personnes" min="1" value="<?php echo htmlspecialchars($_POST['capacite_personnes'] ?? $appartement['capacite_personnes']); ?>" required>
            </div>

            <div class="form-group">
                <label for="image_principale">Image Principale Actuelle :</label>
                <img src="<?php echo htmlspecialchars($appartement['image_principale_url']); ?>" alt="Image principale de l'appartement" style="max-width: 200px; height: auto; display: block; margin-bottom: 10px;">
                <input type="file" id="image_principale" name="image_principale" accept="image/jpeg, image/png, image/gif">
                <small>Sélectionnez un fichier pour changer l'image (JPG, PNG ou GIF. Taille max: 5 Mo). Si aucun fichier n'est sélectionné, l'image actuelle sera conservée.</small>
            </div>

            <div class="form-group">
                <a href="gerer_images_appartement.php?id=<?php echo htmlspecialchars($appartement['id']); ?>" class="btn-secondary">Gérer la Galerie d'images</a>
            </div>

            <div class="form-group checkbox-group">
                <input type="checkbox" id="disponible" name="disponible" value="1" <?php echo (isset($_POST['disponible']) || ($appartement['disponible'] ?? 0)) ? 'checked' : ''; ?>>
                <label for="disponible">Appartement disponible à la réservation</label>
            </div>

            <button type="submit" class="btn-primary">Modifier l'appartement</button>
            <a href="gerer_appartements.php" class="btn-secondary">Annuler et Retour</a>
        </form>
    <?php else: ?>
        <p class="message error">Appartement introuvable pour la modification.</p>
        <p><a href="gerer_appartements.php" class="btn-secondary">Retour à la gestion des appartements</a></p>
    <?php endif; ?>
</section>

<div class="admin-actions-bottom">
    <a href="dashboard.php" class="btn-secondary">Retour au Tableau de Bord</a>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>