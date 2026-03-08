<?php
// public/inscription.php

// Inclure le fichier d'en-tête (connexion DB et session)
require_once __DIR__ . '/../app/templates/header.php';

$error_message = '';
$success_message = '';

// Si l'utilisateur est déjà connecté, il n'a pas besoin de s'inscrire
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// --- Traitement du formulaire d'inscription (si soumis) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';
    $confirmer_mot_de_passe = $_POST['confirmer_mot_de_passe'] ?? '';

    // 1. Validation des données
    if (empty($nom)) {
        $error_message = "Le nom est obligatoire.";
    } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "L'adresse email est obligatoire et doit être valide.";
    } elseif (empty($mot_de_passe)) {
        $error_message = "Le mot de passe est obligatoire.";
    } elseif (strlen($mot_de_passe) < 8) {
        $error_message = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($mot_de_passe !== $confirmer_mot_de_passe) {
        $error_message = "Les mots de passe ne correspondent pas.";
    } else {
        // Vérifier si l'email existe déjà
        try {
            $sql_check_email = "SELECT COUNT(*) FROM utilisateurs WHERE email = :email";
            $stmt_check_email = $pdo->prepare($sql_check_email);
            $stmt_check_email->execute([':email' => $email]);
            $email_exists = $stmt_check_email->fetchColumn();

            if ($email_exists > 0) {
                $error_message = "Cette adresse email est déjà utilisée. Veuillez vous connecter ou utiliser une autre adresse.";
            } else {
                // Hacher le mot de passe avant de l'enregistrer
                $mot_de_passe_hache = password_hash($mot_de_passe, PASSWORD_DEFAULT);

                // Enregistrer l'utilisateur dans la base de données
                $sql_insert_user = "INSERT INTO utilisateurs (nom, email, mot_de_passe, le_role) VALUES (:nom, :email, :mot_de_passe, 'client')";
                $stmt_insert_user = $pdo->prepare($sql_insert_user);
                $stmt_insert_user->execute([
                    ':nom' => $nom,
                    ':email' => $email,
                    ':mot_de_passe' => $mot_de_passe_hache,
                ]);

                $success_message = "Votre compte a été créé avec succès ! Vous pouvez maintenant vous connecter.";
                // Redirection après inscription réussie
                // header('Location: connexion.php?registered=true');
                // exit;
            }
        } catch (PDOException $e) {
            $error_message = "Une erreur est survenue lors de l'inscription : " . $e->getMessage();
            // En production, logger l'erreur au lieu de l'afficher
        }
    }
}
?>

<div class="auth-page-layout">
    <div class="auth-form-container filter-box">
        <h2>Créer un compte</h2>

        <?php if (!empty($error_message)): ?>
            <div class="message error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="message success"><?php echo htmlspecialchars($success_message); ?></div>
            <div style="text-align: center; margin-top: 25px;">
                <a href="connexion.php" class="btn-primary" style="display: block;">Se connecter</a>
            </div>
        <?php else: ?>
            <form action="inscription.php" method="POST" class="advanced-search-form">
                
                <?php if(isset($_SESSION['csrf_token'])): ?>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nom">Nom complet</label>
                    <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>" required placeholder="Ex : Laura Dupont">
                </div>

                <div class="form-group">
                    <label for="email">Adresse Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required placeholder="votre@email.com">
                </div>

                <div class="form-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required placeholder="••••••••">
                </div>

                <div class="form-group">
                    <label for="confirmer_mot_de_passe">Confirmer le mot de passe</label>
                    <input type="password" id="confirmer_mot_de_passe" name="confirmer_mot_de_passe" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 15px;">S'inscrire</button>
            </form>

            <p class="auth-link">Déjà un compte ? <a href="connexion.php">Se connecter ici.</a></p>
        <?php endif; ?>
    </div>
</div>

<?php
// Inclure le fichier de pied de page
require_once __DIR__ . '/../app/templates/footer.php';
?>