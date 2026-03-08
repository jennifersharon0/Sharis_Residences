<?php
// app/admin/gerer_appartements.php

require_once __DIR__ . '/../templates/header.php';

// Vérification des droits d'accès Administrateur
if (!isset($_SESSION['user_id']) || $_SESSION['user_le_role'] !== 'admin') {
    header('Location: ../../public/connexion.php');
    exit;
}

$appartements = [];
$message = ''; // Pour les messages de succès ou d'erreur suite à une action (ex: suppression)

// --- Traitement de la suppression d'un appartement (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_appartement_id'])) {
    $appartement_to_delete_id = (int)$_POST['delete_appartement_id'];

    try {
        // D'abord, vérifier s'il y a des réservations actives pour cet appartement
        $sql_check_reservations = "SELECT COUNT(*) FROM reservations 
                                   WHERE appartement_id = :id 
                                   AND statut IN ('en_attente', 'confirmée', 'terminée') 
                                   AND date_depart >= CURDATE()"; // Réservations futures ou en cours
        $stmt_check_reservations = $pdo->prepare($sql_check_reservations);
        $stmt_check_reservations->execute([':id' => $appartement_to_delete_id]);
        $active_reservations_count = $stmt_check_reservations->fetchColumn();

        if ($active_reservations_count > 0) {
            $message = "<p class='message error'>Impossible de supprimer cet appartement : il a des réservations futures ou en cours.</p>";
        } else {
            // Suppression de l'appartement
            // Suppression logique de l'appartement (on le marque comme supprimé)
            $sql_delete_appartement = "UPDATE appartements SET est_supprime = 1 WHERE id = :id";
            $stmt_delete_appartement = $pdo->prepare($sql_delete_appartement);
            $stmt_delete_appartement->execute([':id' => $appartement_to_delete_id]);

            // Puisque la table images_appartement a ON DELETE CASCADE, les images seront supprimées automatiquement.
            $message = "<p class='message success'>L'appartement a été supprimé avec succès.</p>";
        }
    } catch (PDOException $e) {
        $message = "<p class='message error'>Erreur lors de la suppression de l'appartement : " . $e->getMessage() . "</p>";
    }
}

// --- Récupération de tous les appartements ---
try {
    $sql = "SELECT id, titre, ville, prix_par_nuit, capacite_personnes, disponible, image_principale_url FROM appartements WHERE est_supprime = 0 ORDER BY id DESC";
    $stmt = $pdo->query($sql);
    $appartements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "<p class='message error'>Erreur lors de la récupération des appartements : " . $e->getMessage() . "</p>";
}

?>

<section class="admin-content">
    <h2>Gérer les Appartements</h2>

    <?php echo $message; // Affiche les messages (succès/erreur) 
    ?>

    <p><a href="ajouter_appartement.php" class="btn-primary">Ajouter un nouvel appartement</a></p>

    <?php if (empty($appartements)): ?>
        <p>Aucun appartement n'est enregistré pour le moment.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Titre</th>
                    <th>Ville</th>
                    <th>Prix/Nuit</th>
                    <th>Capacité</th>
                    <th>Disponible</th>
                    <th>Image</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appartements as $appartement): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($appartement['id']); ?></td>
                        <td><?php echo htmlspecialchars($appartement['titre']); ?></td>
                        <td><?php echo htmlspecialchars($appartement['ville']); ?></td>
                        <td><?php echo htmlspecialchars($appartement['prix_par_nuit']); ?> FCFA</td>
                        <td><?php echo htmlspecialchars($appartement['capacite_personnes']); ?></td>
                        <td><?php echo $appartement['disponible'] ? 'Oui' : 'Non'; ?></td>
                        <td>
                            <?php if (!empty($appartement['image_principale_url'])): ?>
                                <img src="<?php echo htmlspecialchars($appartement['image_principale_url']); ?>" alt="Image" style="width: 50px; height: 50px; object-fit: cover;">
                            <?php else: ?>
                                Pas d'image
                            <?php endif; ?>
                        </td>               
                        <td>
                            <!-- Bouton Modifier -->
                            <form action="modifier_appartement.php" method="GET" style="display:inline-block;">
                                <input type="hidden" name="id" value="<?php echo htmlspecialchars($appartement['id']); ?>">
                                <button type="submit" class="btn-edit">Modifier</button>
                            </form>
                            <!-- bouton supprimer -->
                            <form action="gerer_appartements.php" method="POST" style="display:inline-block;">
                                <input type="hidden" name="delete_appartement_id" value="<?php echo htmlspecialchars($appartement['id']); ?>">
                                <button type="submit" class="btn-delete">Supprimer</button>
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

<!--script java de confirmation de suppression-->

<script>
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll(".btn-delete").forEach(button => {
        // 1. On ajoute 'event' dans la fonction
        button.addEventListener("click", function(event) { 
            
            // 2. LA LIGNE MAGIQUE : on empêche le formulaire de s'envoyer tout de suite
            event.preventDefault(); 

            let form = this.closest("form");

            Swal.fire({
                title: "Supprimer cet appartement ?",
                text: "Cette action est irréversible.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#e74c3c", // Rouge pour l'action de suppression
                cancelButtonColor: "#6c757d", // Gris pour l'annulation
                confirmButtonText: "Oui, supprimer",
                cancelButtonText: "Annuler",
                reverseButtons: true
            }).then((result) => {
                // 3. Si l'utilisateur clique sur "Oui"
                if (result.isConfirmed) {
                    Swal.fire(
                        "Supprimé !",
                        "L'appartement va être supprimé.",
                        "success"
                    ).then(() => {
                        // 4. C'est seulement MAINTENANT qu'on autorise l'envoi du formulaire
                        form.submit(); 
                    });
                }
            });
        });
    });
});
</script>

<?php
require_once __DIR__ . '/../templates/footer.php';
?>