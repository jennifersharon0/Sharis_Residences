<?php
// public/mon_profil.php

require_once __DIR__ . '/../app/templates/header.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_nom = $_SESSION['user_nom'];
$user_email = $_SESSION['user_email'];

$error_message = '';
$success_message = '';

// --- Traitement de la modification des informations de profil (Nom/Email) ---
if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $new_nom = trim($_POST['new_nom'] ?? '');
    $new_email = trim($_POST['new_email'] ?? '');

    // Validation
    if (empty($new_nom)) {
        $error_message = "Le nom ne peut pas être vide.";
    } elseif (empty($new_email) || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "L'adresse email est obligatoire et doit être valide.";
    } else {
        try {
            // Vérifier si le nouvel email est déjà utilisé par un autre utilisateur
            $sql_check_email = "SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id != :id";
            $stmt_check_email = $pdo->prepare($sql_check_email);
            $stmt_check_email->execute([':email' => $new_email, ':id' => $user_id]);
            $email_exists = $stmt_check_email->fetchColumn();

            if ($email_exists > 0) {
                $error_message = "Cette adresse email est déjà utilisée par un autre compte.";
            } else {
                // Mettre à jour les informations de l'utilisateur
                $sql_update_user = "UPDATE utilisateurs SET nom = :nom, email = :email WHERE id = :id";
                $stmt_update_user = $pdo->prepare($sql_update_user);
                $stmt_update_user->execute([
                    ':nom' => $new_nom,
                    ':email' => $new_email,
                    ':id' => $user_id
                ]);

                // Mettre à jour la session avec les nouvelles informations
                $_SESSION['user_nom'] = $new_nom;
                $_SESSION['user_email'] = $new_email;
                $user_nom = $new_nom; // Mettre à jour la variable pour l'affichage immédiat
                $user_email = $new_email;

                $success_message = "Votre profil a été mis à jour avec succès.";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la mise à jour du profil : " . $e->getMessage();
        }
    }
}

// --- Traitement de la modification du mot de passe ---
if (isset($_POST['action']) && $_POST['action'] === 'update_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    // Récupérer le mot de passe haché actuel de l'utilisateur
    try {
        $sql_get_password = "SELECT mot_de_passe FROM utilisateurs WHERE id = :id";
        $stmt_get_password = $pdo->prepare($sql_get_password);
        $stmt_get_password->execute([':id' => $user_id]);
        $user_data = $stmt_get_password->fetch(PDO::FETCH_ASSOC);
        $hashed_current_password_db = $user_data['mot_de_passe'] ?? null;
    } catch (PDOException $e) {
        $error_message = "Erreur de base de données lors de la vérification du mot de passe.";
        $hashed_current_password_db = null; // S'assurer que le mot de passe est null en cas d'erreur
    }

    // Validation
    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        $error_message = "Veuillez remplir tous les champs pour changer le mot de passe.";
    } elseif (!password_verify($current_password, $hashed_current_password_db)) {
        $error_message = "L'ancien mot de passe est incorrect.";
    } elseif (strlen($new_password) < 8) {
        $error_message = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
    } elseif ($new_password !== $confirm_new_password) {
        $error_message = "Les nouveaux mots de passe ne correspondent pas.";
    } else {
        try {
            // Hacher le nouveau mot de passe
            $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);

            // Mettre à jour le mot de passe dans la base de données
            $sql_update_password = "UPDATE utilisateurs SET mot_de_passe = :new_password WHERE id = :id";
            $stmt_update_password = $pdo->prepare($sql_update_password);
            $stmt_update_password->execute([
                ':new_password' => $hashed_new_password,
                ':id' => $user_id
            ]);

            $success_message = "Votre mot de passe a été mis à jour avec succès.";
            // Optionnel: Déconnecter l'utilisateur pour le forcer à se reconnecter avec le nouveau mot de passe
            // header('Location: deconnexion.php'); exit;

        } catch (PDOException $e) {
            $error_message = "Erreur lors de la mise à jour du mot de passe : " . $e->getMessage();
        }
    }
}

?>

<div class="content-main">
    <div class="profile-page-container">
        <h2 class="page-title">Mon Profil</h2>

        <?php if (!empty($error_message)): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <div class="profile-forms-layout">
            <div class="profile-form-card filter-box">
                <h3>Mes Informations</h3>
                <form action="mon_profil.php" method="POST" class="advanced-search-form">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label for="new_nom">Nom complet</label>
                        <input type="text" id="new_nom" name="new_nom" value="<?php echo htmlspecialchars($_POST['new_nom'] ?? $user_nom); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_email">Adresse Email</label>
                        <input type="email" id="new_email" name="new_email" value="<?php echo htmlspecialchars($_POST['new_email'] ?? $user_email); ?>" required>
                    </div>
                    
                    <button type="submit" class="btn-primary" style="width: 100%; margin-top: 15px;">Mettre à jour mes informations</button>
                </form>
            </div>

            <div class="profile-form-card filter-box">
                <h3>Changer mon mot de passe</h3>
                <form action="mon_profil.php" method="POST" class="advanced-search-form">
                    <input type="hidden" name="action" value="update_password">
                    
                    <div class="form-group">
                        <label for="current_password">Ancien mot de passe</label>
                        <input type="password" id="current_password" name="current_password" required placeholder="••••••••">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">Nouveau mot de passe</label>
                        <input type="password" id="new_password" name="new_password" required placeholder="••••••••">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_new_password">Confirmer le nouveau mot de passe</label>
                        <input type="password" id="confirm_new_password" name="confirm_new_password" required placeholder="••••••••">
                    </div>
                    
                    <button type="submit" class="btn-primary" style="width: 100%; margin-top: 15px;">Changer le mot de passe</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../app/templates/footer.php';
?>