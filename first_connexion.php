
<?php session_start(); ?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Première connexion</title>
    <script src="./sweetalert/sweetalert2.all.min.js"></script>
    <style>
        body {
            font-family: Arial;
            background: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            width: 400px;
        }

        input,
        button {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border-radius: 50px;
            border: 1px solid #ddd;
        }

        button {
            background: #3b82f6;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }

        .temp {
            background: #fff3cd;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-family: monospace;
            font-size: 1.2em;
        }
    </style>
</head>

<body>
    <div class="card">
        <h1>Première connexion</h1>
        <p><strong>Vous pouvez maintenant changer votre mot de passe (recommandé)</strong></p>

        <form method="POST">
            <input type="password" name="nouveau_mdp" placeholder="Nouveau mot de passe" required>
            <input type="password" name="confirmer_mdp" placeholder="Confirmer" required>
            <?php if (isset($erreur)): ?><small style="color:red"><?= $erreur ?></small><?php endif; ?>
            <button type="submit">Changer mon mot de passe</button>
        </form>

        <hr>
        <form action="feedback.php" style="margin-top:20px">
            <button type="submit" style="background:#10b981">Continuer avec le mot de passe temporaire</button>
        </form>
    </div>
</body>

</html>

<?php

if (!isset($_SESSION['etudiant_id'])) {
    header("Location: index.php");
    exit;
}

require "./conn.php";
$etudiant_id = $_SESSION['etudiant_id'];

$info = $conn->query("SELECT * FROM etudiants WHERE id = $etudiant_id")->fetch_assoc();
$mdp_temp = $info['mot_de_passe'];
$nom = $info['nom_complet'];
$email = $info['email'];
$id_classe = $info['id_classe'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau = $_POST['nouveau_mdp'] ?? '';
    $confirmer = $_POST['confirmer_mdp'] ?? '';

    if ($nouveau !== $confirmer) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($nouveau) < 8) {
        $erreur = "Minimum 8 caractères.";
    } else {
        $hash = password_hash($nouveau, PASSWORD_DEFAULT);
        $conn->query("UPDATE etudiants SET mot_de_passe = '$hash', first_login = FALSE WHERE id = $etudiant_id");

        $ligne = "Mise a jour mot de passe : || ID: $etudiant_id | Nom: $nom | Email: $email | Classe ID: $id_classe | MDP : $nouveau | Date: " . date('d/m/Y H:i') . PHP_EOL;
        file_put_contents(__DIR__ . '/comptes_etudiants.txt', $ligne, FILE_APPEND | LOCK_EX);

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Mot de passe mis à jour !',
                html: '<strong>Nom :</strong> $nom<br><strong>Email :</strong> $email<br><strong>Nouveau Mot de passe :</strong><br><code style=\"background:#f0f0f0;padding:10px;display:inline-block;margin-top:10px;\">$nouveau</code><br><br>Copiez-le maintenant !',
                allowOutsideClick: false
            }).then(() => location.href = 'feedback.php');
        </script>";
        exit;
    }
}
?>