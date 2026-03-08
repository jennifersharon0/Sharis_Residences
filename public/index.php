<?php
// public/index.php

require_once __DIR__ . '/../app/templates/header.php';

$appartements = [];
$search_query = '';
$search_ville = trim($_GET['ville'] ?? '');
$search_capacite = (int)($_GET['capacite'] ?? 0);
$search_date_arrivee = trim($_GET['date_arrivee'] ?? '');
$search_date_depart = trim($_GET['date_depart'] ?? '');

$error_message = '';

// Validation des dates
if (!empty($search_date_arrivee) && !empty($search_date_depart)) {
    $date_arrivee_ts = strtotime($search_date_arrivee);
    $date_depart_ts = strtotime($search_date_depart);

    if ($date_arrivee_ts === false || $date_depart_ts === false) {
        $error_message = "Format de date invalide.";
    } elseif ($date_arrivee_ts >= $date_depart_ts) {
        $error_message = "La date de départ doit être postérieure à la date d'arrivée.";
    } elseif ($date_arrivee_ts < strtotime(date('Y-m-d'))) {
        $error_message = "La date d'arrivée ne peut pas être dans le passé.";
    }
} elseif (!empty($search_date_arrivee) || !empty($search_date_depart)) {
    $error_message = "Veuillez spécifier à la fois la date d'arrivée et la date de départ pour la recherche par dates.";
}

// Construction de la requête SQL
$sql = "
    SELECT 
        a.id, a.titre, a.description_courte, a.ville, a.prix_par_nuit, a.capacite_personnes, a.image_principale_url
    FROM 
        appartements a
    WHERE 
        a.disponible = 1 
    AND est_supprime = 0
";
$params = [];

// Ajouter les filtres de recherche
if (!empty($search_ville)) {
    $sql .= " AND a.ville LIKE :ville";
    $params[':ville'] = '%' . $search_ville . '%';
}

if ($search_capacite > 0) {
    $sql .= " AND a.capacite_personnes >= :capacite";
    $params[':capacite'] = $search_capacite;
}

if (!empty($search_date_arrivee) && !empty($search_date_depart) && empty($error_message)) {
    // Logique pour vérifier la disponibilité des dates
    // Nous recherchons des appartements où AUCUNE réservation ne chevauche les dates demandées.
    // Une réservation chevauche si :
    // (start1 <= end2 AND end1 >= start2)
    // Ici, (r.date_arrivee <= search_date_depart AND r.date_depart >= search_date_arrivee)
    $sql .= " AND a.id NOT IN (
                SELECT r.appartement_id FROM reservations r
                WHERE (r.statut = 'confirmée' OR r.statut = 'en_attente')
                AND r.date_arrivee <= :search_date_depart
                AND r.date_depart >= :search_date_arrivee
            )";
    $params[':search_date_arrivee'] = $search_date_arrivee;
    $params[':search_date_depart'] = $search_date_depart;
}

$sql .= " ORDER BY a.id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appartements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des appartements : " . $e->getMessage();
}

?>

<section class="hero-section">
    <img src="images/background.jpeg" alt="Fond d'accueil" class="hero-bg-image"> 
    
    <div class="hero-overlay-light"></div>
    
    <div class="hero-content">
        <h1>SHARIS RESIDENCES</h1>
        <p>Des appartements haut de gamme à votre convenance pour un séjour inoubliable.</p>
        <a href="recherche.php" class="btn-primary hero-btn">Découvrir nos résidences</a>
    </div>
</section>

<section class="appartements-list-section">
    <h2>Appartements disponibles</h2>

    <?php if (empty($appartements)): ?>
        <p>Aucun appartement n'est disponible pour le moment.</p>
    <?php else: ?>
        <div class="sharis-appartements-grid">
            <?php 
            $compteur = 0; // On initialise un compteur
            foreach ($appartements as $appartement): 
                // Si le compteur est supérieur ou égal à 3, on ajoute la classe "d-none" (caché)
                $classe_cache = ($compteur >= 3) ? 'd-none' : ''; 
            ?>
                <div class="appartement-card js-appart <?php echo $classe_cache; ?>">
                    <div class="apartment-image-container">
                        <img src="<?php echo htmlspecialchars($appartement['image_principale_url']); ?>" alt="<?php echo htmlspecialchars($appartement['titre']); ?>" class="apartment-thumbnail-image">
                    </div>
                    
                    <div class="apartment-details">
                        <h3><?php echo htmlspecialchars($appartement['titre']); ?></h3>
                        <p class="ville"><?php echo htmlspecialchars($appartement['ville']); ?></p>
                        <p class="description"><?php echo htmlspecialchars($appartement['description_courte']); ?></p>
                        
                        <div class="pricing-info">
                            <span class="current-price"><?php echo htmlspecialchars($appartement['prix_par_nuit']); ?> FCFA / nuit</span>
                        </div>
                        
                        <div class="apartment-actions">
                            <a href="details_appartement.php?id=<?php echo htmlspecialchars($appartement['id']); ?>" class="btn-secondary">Voir détails</a>
                            <a href="reservation.php?id=<?php echo htmlspecialchars($appartement['id']); ?>" class="btn-primary">Réserver</a>
                        </div>
                    </div>
                </div>
                
            <?php 
                $compteur++; 
            endforeach; 
            ?>
        </div>

        <?php if (count($appartements) > 3): ?>
            <div style="text-align: center; margin-top: 50px;">
                <button id="btn-voir-plus" class="btn-primary" style="padding: 15px 40px; font-size: 1.1em; cursor: pointer;">
                    Voir plus d'appartements
                </button>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnVoirPlus = document.getElementById('btn-voir-plus');
    
    if (btnVoirPlus) {
        btnVoirPlus.addEventListener('click', function() {
            // On cherche tous les appartements qui sont encore cachés
            const appartementsCaches = document.querySelectorAll('.js-appart.d-none');
            
            // On révèle les 3 prochains
            for (let i = 0; i < 3 && i < appartementsCaches.length; i++) {
                appartementsCaches[i].classList.remove('d-none');
                // Petite animation d'apparition toute douce
                appartementsCaches[i].style.animation = 'fadeInUp 0.6s ease forwards';
            }
            
            // Si on a tout affiché (il n'y a plus d'appartements cachés), on fait disparaître le bouton
            const restants = document.querySelectorAll('.js-appart.d-none');
            if (restants.length === 0) {
                btnVoirPlus.style.display = 'none';
            }
        });
    }
});
</script>

<?php
require_once __DIR__ . '/../app/templates/footer.php';
?>

