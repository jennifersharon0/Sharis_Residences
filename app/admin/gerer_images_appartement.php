<?php
// app/admin/gerer_images_appartement.php

require_once __DIR__ . '/../templates/header.php';

// Vérification des droits d'accès Administrateur
if (!isset($_SESSION['user_id']) || $_SESSION['user_le_role'] !== 'admin') {
    header('Location: ../../public/connexion.php');
    exit;
}

$appartement_id = null;
$appartement_titre = '';
$images = []; // Renommé de $gallery_images à $images pour être cohérent avec votre code
$error_message = '';
$success_message = '';

// Vérifier si un ID d'appartement est passé dans l'URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $appartement_id = (int)$_GET['id'];

    // Récupérer le titre de l'appartement pour l'affichage
    try {
        $stmt = $pdo->prepare("SELECT titre FROM appartements WHERE id = :id");
        $stmt->execute([':id' => $appartement_id]);
        $app_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($app_data) {
            $appartement_titre = $app_data['titre'];
        } else {
            $error_message = "Appartement introuvable.";
            $appartement_id = null; // Invalide l'ID si l'appartement n'existe pas
        }
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération du titre de l'appartement : " . $e->getMessage();
        $appartement_id = null;
    }
} else {
    $error_message = "ID d'appartement manquant ou invalide.";
}

// --- Traitement de l'ajout d'image (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_image' && $appartement_id) {
    $description_alt = trim($_POST['description_alt'] ?? ''); // Utilisez description_alt pour l'input, mais stockez dans 'description'

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../public/uploads/galerie/'; // Chemin absolu vers public/uploads/galerie/
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5 Mo

        $file_name = $_FILES['image_file']['name'];
        $file_tmp_name = $_FILES['image_file']['tmp_name'];
        $file_size = $_FILES['image_file']['size'];
        $file_type = $_FILES['image_file']['type'];

        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Seuls les fichiers JPG, PNG et GIF sont autorisés.";
        } elseif ($file_size > $max_size) {
            $error_message = "La taille de l'image ne doit pas dépasser 5 Mo.";
        } else {
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_file_name = uniqid('gallery_', true) . '.' . $file_extension;
            $destination_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($file_tmp_name, $destination_path)) {
                // IMPORTANT : Utiliser 'url_image' et 'description' pour la BDD
                $url_image_db = '/Sharis_Residences/public/uploads/galerie/' . $new_file_name;

                try {
                    $sql_insert = "INSERT INTO images_appartement (appartement_id, url_image, description) VALUES (:appartement_id, :url_image, :description)";
                    $stmt_insert = $pdo->prepare($sql_insert);
                    $stmt_insert->execute([
                        ':appartement_id' => $appartement_id,
                        ':url_image' => $url_image_db,
                        ':description' => $description_alt // Stocker la description alternative ici
                    ]);
                    $success_message = "L'image a été ajoutée avec succès !";
                    $_POST['description_alt'] = ''; 
                } catch (PDOException $e) {
                    $error_message = "Erreur lors de l'enregistrement de l'image en base de données : " . $e->getMessage();
                    if (file_exists($destination_path)) {
                        unlink($destination_path);
                    }
                }
            } else {
                $error_message = "Erreur lors de l'upload de l'image sur le serveur.";
            }
        }
    } else if (empty($error_message)) {
        $error_message = "Veuillez sélectionner un fichier image à ajouter.";
    }
}

// --- Traitement de la suppression d'image (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_image' && $appartement_id) {
    $image_id_to_delete = (int)$_POST['image_id'];
    $image_path_to_delete = trim($_POST['image_path']); // Chemin relatif stocké en BDD

    if ($image_id_to_delete) {
        try {
            // Supprimer l'entrée de la base de données
            // IMPORTANT : Utiliser 'images_appartement'
            $sql_delete = "DELETE FROM images_appartement WHERE id = :id AND appartement_id = :appartement_id";
            $stmt_delete = $pdo->prepare($sql_delete);
            $stmt_delete->execute([
                ':id' => $image_id_to_delete,
                ':appartement_id' => $appartement_id
            ]);

            if ($stmt_delete->rowCount() > 0) {
                $success_message = "L'image a été supprimée avec succès de la base de données.";
                
                // Tenter de supprimer le fichier physique
                $absolute_path = __DIR__ . '/../..' . $image_path_to_delete;
                if (file_exists($absolute_path)) {
                    if (unlink($absolute_path)) {
                        $success_message .= " Le fichier a également été supprimé du serveur.";
                    } else {
                        $error_message = "Impossible de supprimer le fichier image du serveur : " . htmlspecialchars($absolute_path);
                    }
                } else {
                    $error_message = "Le fichier image n'existe plus sur le serveur à l'emplacement : " . htmlspecialchars($absolute_path);
                }
            } else {
                $error_message = "Image non trouvée ou ne correspond pas à cet appartement.";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la suppression de l'image : " . $e->getMessage();
        }
    }
}

// --- Récupération de toutes les images pour l'appartement ---
if ($appartement_id) {
    try {
        // IMPORTANT : Utiliser 'images_appartement', 'url_image' et 'description'
        $stmt = $pdo->prepare("SELECT id, url_image, description FROM images_appartement WHERE appartement_id = :appartement_id ORDER BY id");
        $stmt->execute([':appartement_id' => $appartement_id]);
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la récupération des images de l'appartement : " . $e->getMessage();
    }
}

?>

<section class="admin-content">
    <?php if ($appartement_id): ?>
        <h2>Gérer les Images pour "<?php echo htmlspecialchars($appartement_titre); ?>"</h2>
        <p><a href="modifier_appartement.php?id=<?php echo htmlspecialchars($appartement_id); ?>" class="btn-secondary">Retour à la modification de l'appartement</a></p>

        <?php if ($error_message): ?>
            <p class="message error"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <p class="message success"><?php echo htmlspecialchars($success_message); ?></p>
        <?php endif; ?>

        <h3>Ajouter une nouvelle image</h3>
        <form action="gerer_images_appartement.php?id=<?php echo htmlspecialchars($appartement_id); ?>" method="POST" class="admin-form" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_image">
            <div class="form-group">
                <label for="image_file">Fichier Image :</label>
                <input type="file" id="image_file" name="image_file" accept="image/jpeg, image/png, image/gif" required>
                <small>Fichiers JPG, PNG ou GIF. Taille max: 5 Mo.</small>
            </div>
            <div class="form-group">
                <label for="description_alt">Titre de l'image :</label>
                <input type="text" id="description_alt" name="description_alt" value="<?php echo htmlspecialchars($_POST['description_alt'] ?? ''); ?>" placeholder="Description de l'image pour l'accessibilité">
            </div>
            <button type="submit" class="btn-primary">Ajouter cette image</button>
        </form>

        <hr>

        <h3>Images existantes</h3>
        <?php if (empty($images)): ?>
            <p>Aucune image supplémentaire pour cet appartement pour le moment.</p>
        <?php else: ?>
            <div class="gallery-admin-grid">
                <?php foreach ($images as $image): ?>
                    <div class="gallery-admin-item">
                        <img src="<?php echo htmlspecialchars($image['url_image']); ?>" alt="<?php echo htmlspecialchars($image['description'] ?? 'Image de l\'appartement'); ?>">
                        <p class="alt-text"><?php echo htmlspecialchars($image['description'] ?: 'Pas de description'); ?></p>
                        <form action="gerer_images_appartement.php?id=<?php echo htmlspecialchars($appartement_id); ?>" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette image ?');">
                            <input type="hidden" name="action" value="delete_image">
                            <input type="hidden" name="image_id" value="<?php echo htmlspecialchars($image['id']); ?>">
                            <input type="hidden" name="image_path" value="<?php echo htmlspecialchars($image['url_image']); ?>">
                            <button type="submit" class="btn-delete">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <p class="message error">Veuillez sélectionner un appartement pour gérer ses images.</p>
        <p><a href="gerer_appartements.php" class="btn-secondary">Retour à la gestion des appartements</a></p>
    <?php endif; ?>
</section>

<div class="admin-actions-bottom">
    <a href="dashboard.php" class="btn-secondary">Retour au Tableau de Bord</a>
</div>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>