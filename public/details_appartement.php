<?php
// public/details_appartement.php

require_once __DIR__ . '/../app/templates/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$appartement_id = $_GET['id'];
$appartement = null;
$images_supplementaires = [];

try {
    // La requête sécurisée qui ignore les appartements supprimés
    $sql_appartement = "SELECT * FROM appartements WHERE id = :id AND disponible = 1 AND est_supprime = 0";
    $stmt_appartement = $pdo->prepare($sql_appartement);
    $stmt_appartement->execute([':id' => $appartement_id]);
    $appartement = $stmt_appartement->fetch(PDO::FETCH_ASSOC);

    if (!$appartement) {
        echo "<div class='message error' style='text-align: center; margin-top: 50px;'>Appartement introuvable ou non disponible.</div>";
        echo "<div style='text-align: center; margin-top: 20px;'><a href='index.php' class='btn-secondary'>Retour à l'accueil</a></div>";
        require_once __DIR__ . '/../app/templates/footer.php';
        exit;
    }

    $sql_images = "SELECT url_image, description FROM images_appartement WHERE appartement_id = :appartement_id";
    $stmt_images = $pdo->prepare($sql_images);
    $stmt_images->execute([':appartement_id' => $appartement_id]);
    $images_supplementaires = $stmt_images->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "<div class='message error'>Erreur lors de la récupération des détails : " . htmlspecialchars($e->getMessage()) . "</div>";
    require_once __DIR__ . '/../app/templates/footer.php';
    exit;
}
?>

<section class="apartment-details-section">
    <div class="details-header">
        <h1><?php echo htmlspecialchars($appartement['titre']); ?></h1>
        <p class="location">
            <?php echo htmlspecialchars($appartement['adresse']) . ", " . htmlspecialchars($appartement['ville']); ?>
        </p>
    </div>

    <div class="main-image-container">
        <img src="<?php echo htmlspecialchars($appartement['image_principale_url']); ?>" alt="Image principale de <?php echo htmlspecialchars($appartement['titre']); ?>">
    </div>

    <?php if (!empty($images_supplementaires)): ?>
        <div class="gallery-section">
            <h3>Galerie d'images :</h3>
            <div class="gallery-grid">
                <?php foreach ($images_supplementaires as $image): ?>
                    <div class="gallery-item">
                        <img src="<?php echo htmlspecialchars($image['url_image']); ?>" alt="<?php echo htmlspecialchars($image['description'] ?? 'Image de l\'appartement'); ?>">
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="details-content-wrapper">
        <div class="description-full">
            <h3>Description complète :</h3>
            <p><?php echo nl2br(htmlspecialchars($appartement['description_longue'])); ?></p>
        </div>

        <div class="apartment-sidebar-info">
            <h3>Informations clés</h3>
            <ul>
                <li><strong>Prix par nuit :</strong> <span class="valeur prix-valeur"><?php echo htmlspecialchars($appartement['prix_par_nuit']); ?> FCFA</span></li>
                <li><strong>Nombre de chambres :</strong> <span class="valeur"><?php echo htmlspecialchars($appartement['nombre_chambres']); ?></span></li>
                <li><strong>Nombre de lits :</strong> <span class="valeur"><?php echo htmlspecialchars($appartement['nombre_lits']); ?></span></li>
                <li><strong>Capacité maximale :</strong> <span class="valeur"><?php echo htmlspecialchars($appartement['capacite_personnes']); ?> pers.</span></li>
            </ul>

            <div class="sidebar-actions">
                <a href="reservation.php?id=<?php echo htmlspecialchars($appartement['id']); ?>" class="btn-primary">Réserver maintenant</a>
                <a href="javascript:history.back()" class="btn-secondary">Retour</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../app/templates/footer.php'; ?>