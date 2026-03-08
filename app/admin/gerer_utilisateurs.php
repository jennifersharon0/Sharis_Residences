<?php
// app/admin/gerer_utilisateurs.php

require_once __DIR__ . '/../templates/header.php';

// Vérification des droits d'accès Administrateur
if (!isset($_SESSION['user_id']) || $_SESSION['user_le_role'] !== 'admin') {
    header('Location: ../../public/connexion.php');
    exit;
}

$utilisateurs = [];
$message = '';
$current_admin_id = $_SESSION['user_id']; // ID de l'administrateur connecté

// --- Traitement de la mise à jour du rôle ou suppression d'un utilisateur (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_role' && isset($_POST['user_id'], $_POST['new_role'])) {
        $user_id_to_update = (int)$_POST['user_id'];
        $new_role = trim($_POST['new_role']);

        // Liste des rôles autorisés pour la validation
        $allowed_roles = ['client', 'admin'];

        if (!in_array($new_role, $allowed_roles)) {
            $message = "<p class='message error'>Rôle utilisateur invalide.</p>";
        } elseif ($user_id_to_update === $current_admin_id && $new_role !== 'admin') {
            // Empêcher l'administrateur de se retirer ses propres droits d'admin
            $message = "<p class='message error'>Vous ne pouvez pas retirer vos propres droits d'administrateur.</p>";
        } else {
            try {
                $sql_update_role = "UPDATE utilisateurs SET le_role = :new_role WHERE id = :id";
                $stmt_update_role = $pdo->prepare($sql_update_role);
                $stmt_update_role->execute([
                    ':new_role' => $new_role,
                    ':id' => $user_id_to_update
                ]);
                $message = "<p class='message success'>Rôle de l'utilisateur #" . htmlspecialchars($user_id_to_update) . " mis à jour à '" . htmlspecialchars(ucfirst($new_role)) . "'.</p>";
            } catch (PDOException $e) {
                $message = "<p class='message error'>Erreur lors de la mise à jour du rôle : " . $e->getMessage() . "</p>";
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_user' && isset($_POST['delete_user_id'])) {
        $user_id_to_delete = (int)$_POST['delete_user_id'];

        if ($user_id_to_delete === $current_admin_id) {
            // Empêcher l'administrateur de se supprimer lui-même
            $message = "<p class='message error'>Vous ne pouvez pas supprimer votre propre compte administrateur.</p>";
        } else {
            try {
                // D'abord, vérifier s'il y a des réservations pour cet utilisateur
                $sql_check_reservations = "SELECT COUNT(*) FROM reservations WHERE utilisateur_id = :id";
                $stmt_check_reservations = $pdo->prepare($sql_check_reservations);
                $stmt_check_reservations->execute([':id' => $user_id_to_delete]);
                $user_reservations_count = $stmt_check_reservations->fetchColumn();

                if ($user_reservations_count > 0) {
                    $message = "<p class='message error'>Impossible de supprimer cet utilisateur : il a des réservations actives ou passées. Veuillez les gérer ou les supprimer d'abord.</p>";
                    // Alternative: Mettre à jour les réservations à utilisateur_id = NULL
                    // $pdo->prepare("UPDATE reservations SET utilisateur_id = NULL WHERE utilisateur_id = :id")->execute([':id' => $user_id_to_delete]);
                } else {
                    // Suppression de l'utilisateur
                    $sql_delete_user = "DELETE FROM utilisateurs WHERE id = :id";
                    $stmt_delete_user = $pdo->prepare($sql_delete_user);
                    $stmt_delete_user->execute([':id' => $user_id_to_delete]);
                    $message = "<p class='message success'>L'utilisateur a été supprimé avec succès.</p>";
                }
            } catch (PDOException $e) {
                $message = "<p class='message error'>Erreur lors de la suppression de l'utilisateur : " . $e->getMessage() . "</p>";
            }
        }
    }
}

// --- Récupération de tous les utilisateurs ---
try {
    $sql = "SELECT id, nom, email, le_role, date_inscription, derniere_connexion FROM utilisateurs ORDER BY date_inscription DESC";
    $stmt = $pdo->query($sql);
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "<p class='message error'>Erreur lors de la récupération des utilisateurs : " . $e->getMessage() . "</p>";
}

?>

<section class="admin-content">
    <h2>Gérer les Utilisateurs</h2>

    <?php echo $message; // Affiche les messages (succès/erreur) ?>

    <?php if (empty($utilisateurs)): ?>
        <p>Aucun utilisateur enregistré pour le moment.</p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Date Inscription</th>
                    <th>Dernière Connexion</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                        <td><?php echo htmlspecialchars($user['nom']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <form action="gerer_utilisateurs.php" method="POST" style="display:inline-block;">
                                <input type="hidden" name="action" value="update_role">
                                <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['id']); ?>">
                                <select name="new_role" onchange="this.form.submit()" <?php echo ($user['id'] === $current_admin_id) ? 'disabled' : ''; ?>>
                                    <option value="client" <?php echo ($user['le_role'] === 'client') ? 'selected' : ''; ?>>Client</option>
                                    <option value="admin" <?php echo ($user['le_role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </form>
                        </td>
                        <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($user['date_inscription']))); ?></td>
                        <td><?php echo $user['derniere_connexion'] ? htmlspecialchars(date('d/m/Y H:i', strtotime($user['derniere_connexion']))) : 'Jamais'; ?></td>
                        <td>
                            <form action="gerer_utilisateurs.php" method="POST" style="display:inline-block;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="delete_user_id" value="<?php echo htmlspecialchars($user['id']); ?>">
                                <button type="submit" class="btn-delete" <?php echo ($user['id'] === $current_admin_id) ? 'disabled' : ''; ?>>Supprimer</button>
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


<?php
require_once __DIR__ . '/../templates/footer.php';
?>