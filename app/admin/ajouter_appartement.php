<?php
// app/admin/ajouter_appartement.php

require_once __DIR__ . '/../templates/header.php';

// Vérification des droits d'accès Administrateur
if (!isset($_SESSION['user_id']) || $_SESSION['user_le_role'] !== 'admin') {
    header('Location: ../../public/connexion.php');
    exit;
}

$error_message = '';
$success_message = '';
$appartement_id = null; // Pour stocker l'ID du nouvel appartement si créé

// --- Initialisation des variables du formulaire pour l'affichage (s'assure qu'elles sont toujours définies) ---
$titre = '';
$description_courte = '';
$description_longue = '';
$adresse = '';
$ville = '';
$secteur = '';
//$pays = '';
$prix_par_nuit = 0.00;
$nombre_chambres = 0;
$nombre_lits = 0;
$capacite_personnes = 0;
$disponible = 1; // Par défaut, un nouvel appartement est disponible
$image_principale_url_preview = ''; // Pour afficher une image si elle a été précédemment uploadée lors d'une erreur
// --- FIN Initialisation des variables ---

// --- Traitement du formulaire d'ajout d'appartement (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération et nettoyage des données du formulaire
    $titre = trim($_POST['titre'] ?? '');
    $description_courte = trim($_POST['description_courte'] ?? '');
    $description_longue = trim($_POST['description_longue'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $secteur = trim($_POST['secteur'] ?? '');
    //$pays = trim($_POST['pays'] ?? '');
    $prix_par_nuit = floatval($_POST['prix_par_nuit'] ?? 0);
    $nombre_chambres = intval($_POST['nombre_chambres'] ?? 0);
    $nombre_lits = intval($_POST['nombre_lits'] ?? 0);
    $capacite_personnes = intval($_POST['capacite_personnes'] ?? 0);
    $disponible = isset($_POST['disponible']) ? 1 : 0; // Checkbox

    $image_principale_url = ''; // Initialiser pour l'upload

    // --- Gestion de l'upload de l'image principale ---
    /*if (isset($_FILES['image_principale']) && $_FILES['image_principale']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../public/uploads/'; // Chemin absolu vers public/uploads/
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5 Mo

        $file_name = $_FILES['image_principale']['name'];
        $file_tmp_name = $_FILES['image_principale']['tmp_name'];
        $file_size = $_FILES['image_principale']['size'];
        $file_type = $_FILES['image_principale']['type'];

        // Validation du fichier
        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Seuls les fichiers JPG, PNG et GIF sont autorisés.";
        } elseif ($file_size > $max_size) {
            $error_message = "La taille de l'image ne doit pas dépasser 5 Mo.";
        } else {
            // Générer un nom de fichier unique pour éviter les conflits
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_file_name = uniqid('img_', true) . '.' . $file_extension;
            $destination_path = $upload_dir . $new_file_name;

            // Déplacer le fichier uploadé
            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                // Chemin relatif pour la base de données
                $image_principale_url = '/Sharis_Residences/public/uploads/' . $new_file_name;
            } else {
                $error_message = "Erreur lors de l'upload de l'image.";
            }
        }
    } else {
        $error_message = "Veuillez sélectionner une image principale.";
    } */


    // --- Gestion de l'upload de l'image principale ---
    if (isset($_FILES['image_principale']) && $_FILES['image_principale']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../public/uploads/';

        // 1. Création automatique du dossier (pour la portabilité)
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // 2. Sécurité : On définit les types autorisés (NE SURTOUT PAS ENLEVER)
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5 Mo

        $file_name = $_FILES['image_principale']['name'];
        $file_tmp_name = $_FILES['image_principale']['tmp_name'];
        $file_size = $_FILES['image_principale']['size'];
        $file_type = $_FILES['image_principale']['type'];

        // 3. Validation stricte
        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Seuls les fichiers JPG, PNG et GIF sont autorisés.";
        } elseif ($file_size > $max_size) {
            $error_message = "La taille de l'image ne doit pas dépasser 5 Mo.";
        } else {
            // 4. Génération du nom unique et déplacement
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_file_name = uniqid('img_', true) . '.' . $file_extension;
            $destination_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                $image_principale_url = '/Sharis_Residences/public/uploads/' . $new_file_name;
            } else {
                $error_message = "Erreur lors du déplacement du fichier.";
            }
        }
    }


    // 1. Validation des données (y compris l'URL de l'image maintenant)
    if (empty($titre) || empty($description_courte) || empty($description_longue) || empty($adresse) || empty($ville)) {
        $error_message = "Veuillez remplir tous les champs obligatoires (nom de l'appartement, descriptions, adresse, ville).";
    } elseif ($prix_par_nuit <= 0) {
        $error_message = "Le prix par nuit doit être un nombre positif.";
    } elseif ($nombre_chambres <= 0 || $nombre_lits <= 0 || $capacite_personnes <= 0) {
        $error_message = "Le nombre de chambres, de lits et la capacité doivent être supérieurs à zéro.";
    } elseif (empty($image_principale_url)) { // Nouvelle vérification pour l'URL de l'image
        // L'erreur est déjà définie plus haut si l'upload a échoué.
        // Si elle n'est pas définie, c'est qu'il n'y a pas eu de fichier sélectionné
        if (empty($error_message)) {
            $error_message = "L'URL de l'image principale est obligatoire (via l'upload).";
        }
    }

    // Si pas d'erreur, procéder à l'insertion
    if (empty($error_message)) {
        try {
            // Insertion du nouvel appartement dans la base de données
            $sql_insert_appartement = "INSERT INTO appartements (titre, description_courte, description_longue, adresse, ville, secteur, prix_par_nuit, nombre_chambres, nombre_lits, capacite_personnes, image_principale_url, disponible)
                                       VALUES (:titre, :description_courte, :description_longue, :adresse, :ville, :secteur, :prix_par_nuit, :nombre_chambres, :nombre_lits, :capacite_personnes, :image_principale_url, :disponible)";
            $stmt_insert_appartement = $pdo->prepare($sql_insert_appartement);
            $stmt_insert_appartement->execute([
                ':titre' => $titre,
                ':description_courte' => $description_courte,
                ':description_longue' => $description_longue,
                ':adresse' => $adresse,
                ':ville' => $ville,
                ':secteur' => $secteur,
                //':pays' => $pays,
                ':prix_par_nuit' => $prix_par_nuit,
                ':nombre_chambres' => $nombre_chambres,
                ':nombre_lits' => $nombre_lits,
                ':capacite_personnes' => $capacite_personnes,
                ':image_principale_url' => $image_principale_url, // Utilisez l'URL du fichier uploadé
                ':disponible' => $disponible,
            ]);

            $appartement_id = $pdo->lastInsertId();
            $success_message = "L'appartement '<strong>" . htmlspecialchars($titre) . "</strong>' a été ajouté avec succès ! ID: " . $appartement_id;

            // Réinitialiser les champs du formulaire après succès
            $_POST = []; // Effacer les données du POST pour vider le formulaire
            // Important : Pour les champs qui ne sont pas dans $_POST comme l'image, il faudra aussi les réinitialiser
            $titre = $description_courte = $description_longue = $adresse = $ville = $secteur = '';
            // ca devait être $titre = $description_courte = $description_longue = $adresse = $ville = $secteur = $pays = ''; 
            $prix_par_nuit = $nombre_chambres = $nombre_lits = $capacite_personnes = 0;
            $disponible = 1; // Par défaut coché
            $image_principale_url = '';
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'ajout de l'appartement : " . $e->getMessage();
        }
    }
}
?>

<section class="admin-content">
    <h2>Ajouter un nouvel Appartement</h2>

    <?php if ($error_message): ?>
        <p class="message error"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <p class="message success"><?php echo $success_message; ?></p>
        <p>
            <a href="gerer_appartements.php" class="btn-secondary">Retour à la gestion des appartements</a>
        </p>
    <?php endif; ?>

    <form action="ajouter_appartement.php" method="POST" class="admin-form" enctype="multipart/form-data">
        <div class="form-group">
            <label for="titre">Nom de l'appartement :</label>
            <input type="text" id="titre" name="titre" value="<?php echo htmlspecialchars($_POST['titre'] ?? $titre); ?>" required>
        </div>

        <div class="form-group">
            <label for="description_courte">Description Courte :</label>
            <textarea id="description_courte" name="description_courte" rows="3" required><?php echo htmlspecialchars($_POST['description_courte'] ?? $description_courte); ?></textarea>
        </div>

        <div class="form-group">
            <label for="description_longue">Description Longue :</label>
            <textarea id="description_longue" name="description_longue" rows="6" required><?php echo htmlspecialchars($_POST['description_longue'] ?? $description_longue); ?></textarea>
        </div>

        <div class="form-group">
            <label for="adresse">Adresse :</label>
            <input type="text" id="adresse" name="adresse" value="<?php echo htmlspecialchars($_POST['adresse'] ?? $adresse); ?>" required>
        </div>

        <div class="form-group">
            <label for="ville">Ville :</label>
            <input type="text" id="ville" name="ville" value="<?php echo htmlspecialchars($_POST['ville'] ?? $ville); ?>" required>
        </div>

        <div class="form-group">
            <label for="secteur">Secteur :</label>
            <input type="text" id="secteur" name="secteur" value="<?php echo htmlspecialchars($_POST['secteur'] ?? $secteur); ?>">
        </div>

        <!--    <div class="form-group">
            <label for="pays">Pays :</label>
            <input type="text" id="pays" name="pays" value=" <// ?php echo htmlspecialchars($_POST['pays'] ?? $pays); ?>" required>
        </div>'''
        -->
        <div class="form-group">
            <label for="prix_par_nuit">Prix par nuit (FCFA) :</label>
            <input type="number" id="prix_par_nuit" name="prix_par_nuit" step="0.01" min="0.01" value="<?php echo htmlspecialchars($_POST['prix_par_nuit'] ?? $prix_par_nuit); ?>" required>
        </div>

        <div class="form-group">
            <label for="nombre_chambres">Nombre de chambres :</label>
            <input type="number" id="nombre_chambres" name="nombre_chambres" min="1" value="<?php echo htmlspecialchars($_POST['nombre_chambres'] ?? $nombre_chambres); ?>" required>
        </div>

        <div class="form-group">
            <label for="nombre_lits">Nombre de lits :</label>
            <input type="number" id="nombre_lits" name="nombre_lits" min="1" value="<?php echo htmlspecialchars($_POST['nombre_lits'] ?? $nombre_lits); ?>" required>
        </div>

        <div class="form-group">
            <label for="capacite_personnes">Capacité maximale :</label>
            <input type="number" id="capacite_personnes" name="capacite_personnes" min="1" value="<?php echo htmlspecialchars($_POST['capacite_personnes'] ?? $capacite_personnes); ?>" required>
        </div>

        <div class="form-group">
            <label for="image_principale">Image Principale :</label>
            <input type="file" id="image_principale" name="image_principale" accept="image/jpeg, image/png, image/gif" required>
            <small>Fichiers JPG, PNG ou GIF. Taille max: 5 Mo.</small>
            <?php if (!empty($image_principale_url_preview)): ?>
                <p>Image actuelle: <img src="<?php echo htmlspecialchars($image_principale_url_preview); ?>" style="max-width: 100px; height: auto;"></p>
            <?php endif; ?>
        </div>

        <div class="form-group checkbox-group" style="display: flex; align-items: center; gap: 10px; margin-top: 25px; margin-bottom: 25px;">
            <input type="checkbox" id="disponible" name="disponible" value="1" checked style="width: 20px; height: 20px; cursor: pointer; margin: 0;">
            <label for="disponible" style="margin: 0; cursor: pointer;">Appartement disponible à la réservation</label>
        </div>

        <button type="submit" class="btn-primary">Ajouter l'appartement</button>
        <a href="gerer_appartements.php" class="btn-secondary">Annuler et Retour</a>
    </form>
</section>

<div class="admin-actions-bottom">
    <a href="dashboard.php" class="btn-secondary">Retour au Tableau de Bord</a>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>