<?php session_start(); ?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://kit.fontawesome.com/64d58efce2.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../sweetalert/sweetalert2.min.css">
    <script src="../sweetalert/sweetalert2.all.min.js"></script>
    <title>Connexion (Formateur)</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body>
    <div class="container">
        <div class="forms-container">
            <div class="signin-signup">
                <form action="index.php" class="sign-in-form" method="POST">
                    <h2 class="title">Se connecter (Formateur)</h2>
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


                <form action="index.php" class="sign-up-form" method="POST">
                    <h2 class="title">Créer Un Compte (Formateur)</h2>
                    <div class="input-field">
                        <i class="fas fa-user"></i>
                        <input type="text" name="user" id="user" required placeholder="Nom d'utilisateur">
                    </div>
                    <div class="input-field">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" id="email" required placeholder="Adresse Email">
                    </div>
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="pass" id="passwordInput" required placeholder="Mot de passe">
                    </div>
                    <div>
                        <p id="passwordStrength"></p>
                    </div>
                    <div class="input-field">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="field2" id="field2" required placeholder="Verifier le Mot de passe">
                    </div>
                    <div style="color: red;">
                        <p id="result"></p>
                    </div>
                    <input type="submit" value="S'inscrire" name="inse" class="btn solid">

                    <p class="social-text">Ou Inscrivez vous à partir des réseaux sociaux</p>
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
            </div>
        </div>
        <div class="panels-container">
            <div class="panel left-panel">
                <div class="content">
                    <h3> Vous êtes nouveau ?</h3>
                    <p>Si vous êtes nouveau cliquer sur ce bouton pour vous inscrire</p>
                    <button class="btn transparent" id="sign-up-btn">S'inscrire</button>
                </div>

                <img src="../img/hey.svg" class="image" alt="">
            </div>

            <div class="panel right-panel">
                <br><br><br><br>
                <div class="content">
                    <h3> Deja Membre ?</h3>
                    <p>Si vous avez deja un compte, cliquer sur ce bouton pour vous connecter</p>
                    <button class="btn transparent" id="sign-in-btn">Se connecter</button>
                </div>

                <br><br><img src="../img/ter.svg" class="image" alt="">
            </div>
        </div>
    </div>
    <script src="../assets/js/auth.js" defer></script>

</body>

</html>

<?php
require "./conn.php";

// Vérification Connexion -----------------------------------------
if (isset($_POST['conne'])) {

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = $_POST['pass'];

    // Vérifier si l'email existe
    $sql = "SELECT * FROM formateur WHERE email='$email' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 0) {
        echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'Cet email n’existe pas !',
            }).then(() => window.location.href='index.php');
        </script>";
        exit;
    }

    $formateur = mysqli_fetch_assoc($result);

    // Vérification du mot de passe
    if (!password_verify($pass, $formateur['mot_de_passe'])) {
        echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Mot de passe incorrect',
                text: 'Veuillez réessayer.',
            }).then(() => window.location.href='index.php');
        </script>";
        exit;
    }

    // Tout est correct → Création session
    $_SESSION['formateur_id'] = $formateur['id'];
    $_SESSION['formateur_email'] = $formateur['email'];
    $_SESSION['formateur_name'] = $formateur['nom_complet'];
    $_SESSION['connected_formateur'] = true;

    echo "
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Connexion réussie',
            text: 'Bienvenue formateur !',
        }).then(() => window.location.href='dashboard.php');
    </script>";
    exit;
}

if (isset($_POST['inse'])) {

    $nom = mysqli_real_escape_string($conn, $_POST['user']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass = $_POST['pass'];
    $pass2 = $_POST['field2'];

    // Vérifier si mots de passe identiques
    if ($pass !== $pass2) {
        echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'Les mots de passe ne correspondent pas !',
            }).then(() => window.location.href='index.php');
        </script>";
        exit;
    }

    // Vérifier si email existe déjà
    $sql = "SELECT * FROM formateur WHERE email='$email' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {
        echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Email déjà utilisé',
                text: 'Cet email appartient déjà à un formateur.',
            }).then(() => window.location.href='index.php');
        </script>";
        exit;
    }

    // Hash du mot de passe
    $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);

    // Insertion dans la BD
    $insert = "INSERT INTO formateur(nom_complet, email, mot_de_passe) VALUES('$nom', '$email', '$hashed_pass')";

    if (mysqli_query($conn, $insert)) {
        echo "
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Inscription réussie !',
                text: 'Vous pouvez maintenant vous connecter.',
            }).then(() => window.location.href='index.php');
        </script>";
        exit;
    } else {
        echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Erreur',
                text: 'Impossible de créer votre compte.',
            }).then(() => window.location.href='index.php');
        </script>";
        exit;
    }
}
?>
