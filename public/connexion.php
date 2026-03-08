<?php
// public/connexion.php

// Inclure le fichier d'en-tête (connexion DB et session)
require_once __DIR__ . '/../app/templates/header.php';

$error_message = '';

// Si l'utilisateur est déjà connecté, le rediriger
if (isset($_SESSION['user_id'])) {
    // Rediriger vers la page d'administration si c'est un admin
    if ($_SESSION['user_le_role'] === 'admin') {
        header('Location: ../app/admin/dashboard.php');
        exit;
    } else {
        // Sinon, rediriger vers la page d'accueil client
        header('Location: index.php');
        exit;
    }
}

// --- Traitement du formulaire de connexion (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    // Validation de base des champs
    if (empty($email) || empty($mot_de_passe)) {
        $error_message = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format d'email invalide.";
    } else {
        try {
            // Récupérer l'utilisateur par son email
            $sql_get_user = "SELECT id, nom, email, mot_de_passe, le_role FROM utilisateurs WHERE email = :email";
            $stmt_get_user = $pdo->prepare($sql_get_user);
            $stmt_get_user->execute([':email' => $email]);
            $user = $stmt_get_user->fetch(PDO::FETCH_ASSOC);

            // Vérifier si l'utilisateur existe et si le mot de passe est correct
            if ($user && password_verify($mot_de_passe, $user['mot_de_passe'])) {
                // Mot de passe correct, démarrer la session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_le_role'] = $user['le_role']; // Stocke le rôle de l'utilisateur

                // Mettre à jour la date de dernière connexion (optionnel)
                $sql_update_last_login = "UPDATE utilisateurs SET derniere_connexion = CURRENT_TIMESTAMP WHERE id = :id";
                $stmt_update_last_login = $pdo->prepare($sql_update_last_login);
                $stmt_update_last_login->execute([':id' => $user['id']]);

                // Redirection après connexion réussie
                if ($user['le_role'] === 'admin') {
                    header('Location: ../app/admin/dashboard.php'); // Redirige vers le tableau de bord admin
                } else {
                    header('Location: index.php'); // Redirige vers la page d'accueil client
                }
                exit;

            } else {
                $error_message = "Email ou mot de passe incorrect.";
            }

        } catch (PDOException $e) {
            $error_message = "Une erreur est survenue lors de la connexion : " . $e->getMessage();
            // En production, loguer l'erreur au lieu de l'afficher
        }
    }
}
?>

<div class="auth-page-layout">
    <div class="auth-form-container filter-box">
        <h2>Connexion</h2>
        
        <?php if (!empty($error_message)): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form action="connexion.php" method="POST" class="advanced-search-form">
            <div class="form-group">
                <label for="email">Adresse Email</label>
                <input type="email" id="email" name="email" required placeholder="votre@email.com">
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="mot_de_passe" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; margin-top: 10px;">Se connecter</button>
        </form>

        <p class="auth-link">Pas encore de compte ? <a href="inscription.php">S'inscrire ici.</a></p>
    </div>
</div>



<?php
// Inclure le fichier de pied de page
require_once __DIR__ . '/../app/templates/footer.php';
?>