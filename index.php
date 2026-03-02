<?php
session_start();
require "./conn.php";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/64d58efce2.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="./sweetalert/sweetalert2.min.css">
    <script src="./sweetalert/sweetalert2.all.min.js"></script>
    <title>Connexion (Etudiant)</title>
    <link rel="stylesheet" href="./assets/css/auth.css">
</head>

<body>
    <div class="container">
        <div class="forms-container">
            <div class="signin-signup">
                <form action="index.php" class="sign-in-form" method="POST">
                    <h2 class="title">Se connecter (Etudiant)</h2>
                    <div class="input-field">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" id="email" required placeholder="Adresse Email">
                    </div>
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="pass" id="pass" required placeholder="Mot de passe">
                    </div>
                    <input type="submit" name="conne" value="Se connecter" class="btn solid">

                    <p class="social-text">Ou Connectez-vous à partir des réseaux sociaux</p>
                    <div class="social-media">
                        <a href="#" class="social-icon">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="social-icon">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="social-icon">
                            <i class="fab fa-google"></i>
                        </a>
                        <a href="#" class="social-icon">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                    </div>
                </form>


                <form action="" method="POST" class="sign-up-form">
                    <h2 class="title">Créer Un Compte (Étudiant)</h2>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="user" id="user-signup" required placeholder="Nom complet">
                    </div>
                    <div class="input-field">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" id="email-signup" required placeholder="Adresse Email">
                    </div>
                    <!-- Remplace cette partie dans ton formulaire d'inscription -->
                    <div class="input-fieldselect">
                        <i class="fas fa-graduation-cap"></i>
                        <select name="id_classe" id="classe-select" required>
                            <option value="" style="display: none;" disabled selected>Choisir votre classe</option>
                            <?php
                            $classes_query = $conn->query("SELECT id, nom_classe FROM classe ORDER BY nom_classe ASC");
                            while ($classe = $classes_query->fetch_assoc()) {
                                echo "<option value='{$classe['id']}'>{$classe['nom_classe']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <input type="submit" name="inse" value="S'inscrire" class="btn solid">

                    <p class="social-text">Ou inscrivez-vous via les réseaux sociaux</p>
                    <div class="social-media">
                        <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-google"></i></a>
                        <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </form>
            </div>
        </div>
        <div class="panels-container">
            <div class="panel left-panel">
                <div class="content">
                    <h3> Vous êtes nouveau ?</h3>
                    <p>Si vous êtes nouveau cliquer sur ce bouton pour vous inscrire</p>
                    <button class="btn transparent" id="sign-up-btn">S'inscrire</button>
                </div>

                <img src="./img/hey.svg" class="image" alt="">
            </div>

            <div class="panel right-panel">
                <br><br><br><br>
                <div class="content">
                    <h3> Deja Membre ?</h3>
                    <p>Si vous avez deja un compte, cliquer sur ce bouton pour vous connecter</p>
                    <button class="btn transparent" id="sign-in-btn">Se connecter</button>
                </div>

                <br><br><img src="./img/ter.svg" class="image" alt="">
            </div>
        </div>
    </div>
    <script src="./assets/js/auth.js" defer></script>

</body>

</html>

<?php

function genererMotDePasseCNIL()
{
    $maj = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $min = 'abcdefghijklmnopqrstuvwxyz';
    $chiffres = '0123456789';
    $speciaux = '!@#$%^&*()_+-=[]{}|;:,.<>?';
    $all = $maj . $min . $chiffres . $speciaux;

    $mdp = '';
    $mdp .= $maj[random_int(0, 25)];
    $mdp .= $min[random_int(0, 25)];
    $mdp .= $chiffres[random_int(0, 9)];
    $mdp .= $speciaux[random_int(0, strlen($speciaux) - 1)];

    for ($i = 0; $i < 8; $i++) {
        $mdp .= $all[random_int(0, strlen($all) - 1)];
    }

    return str_shuffle($mdp);
}

if (isset($_POST['conne'])) {
    $email = trim(strtolower($_POST['email']));
    $pass  = $_POST['pass'] ?? '';

    if (empty($email) || empty($pass)) {
        echo "<script>Swal.fire('Erreur', 'Veuillez remplir tous les champs.', 'error');</script>";
        exit;
    }

    $stmt = $conn->prepare("SELECT * FROM etudiants WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo "<script>Swal.fire('Erreur', 'Email incorrect.', 'error');</script>";
        exit;
    }

    $etudiant = $result->fetch_assoc();

    // Vérification du mot de passe (hashé dans la BDD)
    if (!password_verify($pass, $etudiant['mot_de_passe'])) {
        echo "<script>Swal.fire('Erreur', 'Email ou mot de passe incorrect.', 'error');</script>";
        exit;
    }

    // Connexion réussie → création de la session
    $_SESSION['etudiant_id']   = $etudiant['id'];
    $_SESSION['etudiant_email'] = $etudiant['email'];
    $_SESSION['etudiant_nom']   = $etudiant['nom_complet'];
    $_SESSION['connected_etudiant'] = true;

    // Si première connexion (champ first_login = 1)
    if ($etudiant['first_login'] == 1) {
        echo "<script>
            Swal.fire({
                icon: 'info',
                title: 'Première connexion détectée',
                text: 'Vous devez changer votre mot de passe temporaire.',
                allowOutsideClick: false,
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.href = 'first_connexion.php';
            });
        </script>";
    } else {
        $nom = htmlspecialchars($etudiant['nom_complet']);
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Connexion réussie',
                text: 'Bienvenue $nom !',
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.href = 'feedback.php';
            });
        </script>";
    }
    exit;
}

if (isset($_POST['inse'])) {
    $nom       = trim($_POST['user'] ?? '');
    $email     = trim(strtolower($_POST['email'] ?? ''));
    $id_classe = (int)($_POST['id_classe'] ?? 0);

    if (empty($nom) || empty($email) || $id_classe <= 0) {
        echo "<script>Swal.fire('Erreur', 'Tous les champs sont obligatoires.', 'error');</script>";
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>Swal.fire('Erreur', 'Email invalide.', 'error');</script>";
        exit;
    }

    // Vérifier que la classe existe
    $check_classe = $conn->prepare("SELECT id FROM classe WHERE id = ?");
    $check_classe->bind_param("i", $id_classe);
    $check_classe->execute();
    if ($check_classe->get_result()->num_rows === 0) {
        echo "<script>Swal.fire('Erreur', 'Classe invalide.', 'error');</script>";
        exit;
    }

    // Vérif email déjà pris
    $check = $conn->prepare("SELECT id FROM etudiants WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo "<script>Swal.fire('Erreur', 'Cet email est déjà utilisé.', 'error');</script>";
        exit;
    }

    // Génération mot de passe temporaire
    $mdp_temp  = genererMotDePasseCNIL();
    $hash_temp = password_hash($mdp_temp, PASSWORD_DEFAULT);

    // Insertion avec id_classe
    $stmt = $conn->prepare("INSERT INTO etudiants (nom_complet, email, mot_de_passe, id_classe, first_login) VALUES (?, ?, ?, ?, 1)");
    $stmt->bind_param("sssi", $nom, $email, $hash_temp, $id_classe);

    if ($stmt->execute()) {
        $etudiant_id = $conn->insert_id;

        // Enregistrement dans le fichier texte
        $ligne = "ID: $etudiant_id | Nom: $nom | Email: $email | Classe ID: $id_classe | MDP Temp: $mdp_temp | Date: " . date('d/m/Y H:i') . PHP_EOL;
        file_put_contents(__DIR__ . '/comptes_etudiants.txt', $ligne, FILE_APPEND | LOCK_EX);

        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Compte créé avec succès !',
                html: '<strong>Nom :</strong> $nom<br><strong>Email :</strong> $email<br><strong>Mot de passe temporaire :</strong><br><code style=\"background:#f0f0f0;padding:10px;display:inline-block;margin-top:10px;\">$mdp_temp</code><br><br>Copiez-le maintenant !',
                allowOutsideClick: false
            }).then(() => location.href = 'index.php');
        </script>";
    } else {
        echo "<script>Swal.fire('Erreur', 'Erreur serveur, réessayez plus tard.', 'error');</script>";
    }
    exit;
}
?>
