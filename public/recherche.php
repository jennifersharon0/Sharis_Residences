<?php
// public/recherche.php

require_once __DIR__ . '/../app/templates/header.php';

// Initialisation des variables
$appartements_trouves = [];
$error_message = '';

// Récupération et nettoyage des données du formulaire
$search_ville = trim($_GET['ville'] ?? '');
$search_capacite = (int)($_GET['capacite'] ?? 0);
$search_prix_max = (float)($_GET['prix_max'] ?? 0);
$search_date_arrivee = trim($_GET['date_arrivee'] ?? '');
$search_date_depart = trim($_GET['date_depart'] ?? '');

// Validation basique des dates
if (!empty($search_date_arrivee) && !empty($search_date_depart)) {
    if (strtotime($search_date_arrivee) >= strtotime($search_date_depart)) {
        $error_message = "La date de départ doit être postérieure à la date d'arrivée.";
    }
}

// Si aucune erreur de date, on lance la recherche
if (empty($error_message)) {
    // Requête de base : on cherche les appartements disponibles (disponible = 1)
    $sql = "SELECT id, titre, description_courte, ville, prix_par_nuit, capacite_personnes, image_principale_url 
            FROM appartements 
            WHERE disponible = 1
            AND est_supprime = 0";
    $params = [];

    // 1. Filtre par ville
    if (!empty($search_ville)) {
        $sql .= " AND ville LIKE :ville";
        $params[':ville'] = '%' . $search_ville . '%';
    }

    // 2. Filtre par capacité (doit pouvoir accueillir au moins le nombre demandé)
    if ($search_capacite > 0) {
        $sql .= " AND capacite_personnes >= :capacite";
        $params[':capacite'] = $search_capacite;
    }

    // 3. Filtre par prix maximum (doit être inférieur ou égal au budget max)
    if ($search_prix_max > 0) {
        $sql .= " AND prix_par_nuit <= :prix_max";
        $params[':prix_max'] = $search_prix_max;
    }

    // 4. Filtre par disponibilité des dates
    if (!empty($search_date_arrivee) && !empty($search_date_depart)) {
        // On exclut les appartements qui ont déjà une réservation validée ou en attente chevauchant ces dates
        $sql .= " AND id NOT IN (
                    SELECT appartement_id FROM reservations 
                    WHERE (statut = 'confirmée' OR statut = 'en_attente')
                    AND date_arrivee < :search_date_depart
                    AND date_depart > :search_date_arrivee
                  )";
        $params[':search_date_arrivee'] = $search_date_arrivee;
        $params[':search_date_depart'] = $search_date_depart;
    }

    // On trie les résultats du plus récent au plus ancien
    $sql .= " ORDER BY id DESC";

    // Exécution de la requête
    try {
        // On utilise la connexion PDO (qui doit être initialisée dans config/db.php et incluse via header.php)
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $appartements_trouves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la recherche : " . $e->getMessage();
    }
}
?>

<div class="search-page-layout">
    <aside class="search-filters">
        <div class="filter-box">
            <h3>Filtres de recherche</h3>
            
            <?php if (!empty($error_message)): ?>
                <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form action="recherche.php" method="GET" class="advanced-search-form">
                
                <div class="form-group">
                    <label for="ville">Destination</label>
                    <input type="text" id="ville" name="ville" placeholder="Ex: Ouagadougou, Kaya" value="<?php echo htmlspecialchars($search_ville); ?>">
                </div>

                <div class="form-group date-inputs">
                    <div class="date-field">
                        <label>Date d'arrivée</label>
                        <input type="date" name="date_arrivee" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($search_date_arrivee); ?>">
                    </div>
                    <div class="date-field">
                        <label>Date de retour</label>
                        <input type="date" name="date_depart" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" value="<?php echo htmlspecialchars($search_date_depart); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="capacite">Nombre de voyageurs</label>
                    <input type="number" id="capacite" name="capacite" min="1" placeholder="Ex: 2" value="<?php echo htmlspecialchars($search_capacite > 0 ? $search_capacite : ''); ?>">
                </div>

                <div class="form-group">
                    <label for="prix_max">Budget max / nuit (FCFA)</label>
                    <input type="number" id="prix_max" name="prix_max" min="0" step="500" placeholder="Ex: 25000" value="<?php echo htmlspecialchars($search_prix_max > 0 ? $search_prix_max : ''); ?>">
                </div>

                <button type="submit" class="btn-primary" style="width: 100%;">Appliquer le filtre </button>
            </form>
        </div>
    </aside>

    <main class="search-results-area">
        <div class="results-header">
            <h2>Résultats de la recherche</h2>
            <p><?php echo count($appartements_trouves); ?> logement(s) trouvé(s) correspondant à vos critères.</p>
        </div>

        <?php if (empty($appartements_trouves) && empty($error_message)): ?>
            <p class="message info">Aucun appartement ne correspond à votre recherche ou n'est disponible pour le moment. Essayez d'élargir vos critères !</p>
        <?php elseif (!empty($appartements_trouves)): ?>
            <div class="appartements-grid">
                <?php foreach ($appartements_trouves as $appartement): ?>
                    <div class="appartement-card result-card">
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
                                <a href="details_appartement.php?id=<?php echo htmlspecialchars($appartement['id']); ?>" class="btn-secondary"> Voir détails</a>
                                <a href="reservation.php?id=<?php echo htmlspecialchars($appartement['id']); ?>" class="btn-primary">Réserver</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php
require_once __DIR__ . '/../app/templates/footer.php';
?>