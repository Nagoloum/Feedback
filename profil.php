<?php
session_start();
require 'conn.php';

// Vérification de la connexion
if (!isset($_SESSION['etudiant_id'])) {
    header("Location: login.php");
    exit();
}

$etudiant_id = $_SESSION['etudiant_id'];

// Récupérer les infos actuelles
$stmt = $conn->prepare("SELECT nom_complet, email FROM etudiants WHERE id = ?");
$stmt->bind_param("i", $etudiant_id);
$stmt->execute();
$etudiant = $stmt->get_result()->fetch_assoc();

$nom_actuel = $etudiant['nom_complet'];
$email_actuel = $etudiant['email'];

// Variable pour stocker les messages SweetAlert
$swal = null;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouveau_nom = trim($_POST['nom_complet'] ?? '');
    $nouvel_email = trim(strtolower($_POST['email'] ?? ''));
    $nouveau_mdp = $_POST['nouveau_mdp'] ?? '';
    $confirmer_mdp = $_POST['confirmer_mdp'] ?? '';

    $erreurs = [];

    // Validation nom
    if (empty($nouveau_nom)) {
        $erreurs[] = "Le nom complet est obligatoire.";
    }

    // Validation email
    if (empty($nouvel_email) || !filter_var($nouvel_email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email est invalide.";
    } elseif ($nouvel_email !== $email_actuel) {
        $check = $conn->prepare("SELECT id FROM etudiants WHERE email = ? AND id != ?");
        $check->bind_param("si", $nouvel_email, $etudiant_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $erreurs[] = "Cet email est déjà utilisé par un autre étudiant.";
        }
    }

    // Validation mot de passe (seulement si rempli)
    if (!empty($nouveau_mdp) || !empty($confirmer_mdp)) {
        if ($nouveau_mdp !== $confirmer_mdp) {
            $erreurs[] = "Les deux mots de passe ne correspondent pas.";
        } elseif (strlen($nouveau_mdp) < 8) {
            $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
        }
    }

    // S'il y a des erreurs → on les stocke pour SweetAlert
    if (!empty($erreurs)) {
        $swal = [
            'type' => 'error',
            'title' => 'Erreur de validation',
            'html' => implode('<br>', $erreurs)
        ];
    } else {
        // Mise à jour des données
        $sql = "UPDATE etudiants SET nom_complet = ?, email = ?";
        $params = [$nouveau_nom, $nouvel_email];
        $types = "ss";

        if (!empty($nouveau_mdp)) {
            $hash = password_hash($nouveau_mdp, PASSWORD_DEFAULT);
            $sql .= ", mot_de_passe = ?";
            $params[] = $hash;
            $types .= "s";
        }

        $sql .= " WHERE id = ?";
        $params[] = $etudiant_id;
        $types .= "i";

        $update = $conn->prepare($sql);
        $update->bind_param($types, ...$params);

        if ($update->execute()) {
            // Mise à jour de la session
            $_SESSION['etudiant_nom'] = $nouveau_nom;
            $_SESSION['etudiant_email'] = $nouvel_email;

            $ligne = "Mise a jour profil : || ID: $etudiant_id | Nom: $nouveau_nom | Email: $nouvel_email | MDP : $nouveau_mdp | Date: " . date('d/m/Y H:i') . PHP_EOL;
            file_put_contents(__DIR__ . '/comptes_etudiants.txt', $ligne, FILE_APPEND | LOCK_EX);

            $swal = [
                'type' => 'success',
                'title' => 'Profil mis à jour !',
                'text' => 'Vos modifications ont été enregistrées avec succès.',
                'reload' => true
            ];
        } else {
            $swal = [
                'type' => 'error',
                'title' => 'Erreur',
                'text' => 'Une erreur est survenue. Veuillez réessayer.'
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Mon Profil - <?= htmlspecialchars($nom_actuel) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" />
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
        }

        .card {
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            border: none;
            max-width: 600px;
            margin: 0 auto;
        }

        .form-control,
        .btn {
            border-radius: 15px;
        }

        .btn-primary {
            border: none;
            padding: 12px 30px;
            font-weight: 600;
        }

        .profile-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 20px 20px 0 0;
            padding: 30px;
            text-align: center;
        }

        .profile-header i {
            font-size: 4rem;
            opacity: 0.9;
        }
    </style>
</head>

<body>

    <!-- Header -->
    <nav class="navbar navbar-dark bg-dark shadow-lg">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="feedback.php">
                <i class="fas fa-comments"></i> Feedback Étudiant
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="historique.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-history"></i> Historique
                </a>
                <div class="dropdown">
                    <a class="dropdown-toggle text-white text-decoration-none d-flex align-items-center gap-2" style="cursor: pointer;" data-bs-toggle="dropdown">
                        <span class="d-none d-md-inline"><?= htmlspecialchars($nom_actuel) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user-edit"></i> Modifier profil</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item text-danger" href="deconnexion.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="card bg-white text-dark">
            <div class="profile-header">
                <i class="fas fa-user-circle"></i>
                <h3 class="mt-3">Mon Profil</h3>
                <p class="mb-0 opacity-75">Modifiez vos informations personnelles</p>
            </div>

            <div class="card-body p-5">
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Nom complet</label>
                        <input type="text" name="nom_complet" class="form-control form-control-lg"
                            value="<?= htmlspecialchars($nom_actuel) ?>" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Adresse email</label>
                        <input type="email" name="email" class="form-control form-control-lg"
                            value="<?= htmlspecialchars($email_actuel) ?>" required>
                    </div>

                    <hr class="my-5">

                    <h5 class="mb-4 text-primary">
                        Changer le mot de passe (facultatif)
                    </h5>

                    <div class="mb-4">
                        <label class="form-label">Nouveau mot de passe</label>
                        <input type="password" name="nouveau_mdp" class="form-control"
                            placeholder="Laissez vide pour conserver l'actuel">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Confirmer le mot de passe</label>
                        <input type="password" name="confirmer_mdp" class="form-control"
                            placeholder="Répétez le nouveau mot de passe">
                    </div>

                    <div class="text-center mt-5">
                        <button type="submit" class="btn btn-primary btn-lg px-5">
                            Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <?php if ($swal): ?>
        <script>
            Swal.fire({
                icon: '<?= $swal['type'] ?>',
                title: '<?= $swal['title'] ?>',
                html: '<?= addslashes($swal['html'] ?? $swal['text'] ?? '') ?>',
                timer: <?= isset($swal['reload']) ? '3000' : 'null' ?>,
                showConfirmButton: <?= isset($swal['reload']) ? 'false' : 'true' ?>
            }).then(() => {
                <?php if (isset($swal['reload'])): ?>
                    window.location.href = 'profil.php';
                <?php endif; ?>
            });
        </script>
    <?php endif; ?>

</body>

</html>