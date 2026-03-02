<?php
session_start();
require 'conn.php';

if (!isset($_SESSION['etudiant_id'])) {
    header("Location: login.php");
    exit();
}

$etudiant_id = $_SESSION['etudiant_id'];
$etudiant_nom = $_SESSION['etudiant_nom'] ?? 'Étudiant';
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Feedbacks - <?= htmlspecialchars($etudiant_nom) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            color: #333;
        }

        .navbar-brand {
            font-weight: 600;
        }

        .card-feedback {
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            background: white;
            margin-bottom: 20px;
        }

        .card-header-feedback {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 1.2rem 1.5rem;
            border: none;
        }

        .rating-stars {
            color: #ffc107;
            font-size: 1.1rem;
        }

        .avg-note {
            font-size: 2.2rem;
            font-weight: 700;
            color: #4e73df;
        }

        .comment-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 8px;
            font-style: italic;
            color: #555;
        }

        .no-feedback {
            text-align: center;
            padding: 80px 20px;
            color: #888;
        }

        .no-feedback i {
            font-size: 4.5rem;
            color: #ddd;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

    <!-- Header complet -->
    <nav class="navbar navbar-dark bg-dark shadow-lg">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="feedback.php">
                <i class="fas fa-comments"></i> Feedback Étudiant
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="feedback.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-plus"></i> Nouveau feedback
                </a>
                <div class="dropdown">
                    <a class="dropdown-toggle text-white text-decoration-none d-flex align-items-center gap-2" style="cursor: pointer;" data-bs-toggle="dropdown">
                        <span class="d-none d-md-inline"><?= htmlspecialchars($etudiant_nom) ?></span>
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
        <div class="row">
            <div class="col-lg-10 mx-auto">

                <h2 class="text-white mb-4 text-center text-md-start">
                    Historique de mes feedbacks
                </h2>

                <?php
                $stmt = $conn->prepare("
            SELECT 
                m.nom_module, 
                f.*, 
                DATE(f.date_feedback) as date_fb,
                (f.clarte + f.rythme + f.qualite + f.support) / 4 as moyenne
            FROM feedback f 
            JOIN modules m ON f.module_id = m.id 
            WHERE f.etudiant_id = ? 
            ORDER BY f.date_feedback DESC
        ");
                $stmt->bind_param("i", $etudiant_id);
                $stmt->execute();
                $res = $stmt->get_result();

                if ($res->num_rows === 0):
                ?>
                    <div class="no-feedback">
                        <i class="fas fa-comment-slash"></i>
                        <h4 class="mt-3">Aucun feedback soumis pour le moment</h4>
                        <p class="text-muted">Revenez après avoir répondu à vos premiers cours !</p>
                        <a href="feedback.php" class="btn btn-primary mt-3">Aller aux feedbacks du jour</a>
                    </div>

                    <?php else: while ($f = $res->fetch_assoc()):
                        $moyenne = number_format($f['moyenne'], 1);
                        $etoiles = str_repeat('★', round($f['moyenne'])) . str_repeat('☆', 5 - round($f['moyenne']));
                    ?>
                        <div class="card card-feedback">
                            <div class="card-header-feedback d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <?= htmlspecialchars($f['nom_module']) ?>
                                </h5>
                                <div>
                                    <span class="badge bg-light text-dark fs-6">
                                        <?= date('d/m/Y', strtotime($f['date_fb'])) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row text-center mb-4">
                                    <div class="col-12 text-center mb-3">
                                        <div class="avg-note"><?= $moyenne ?>/5</div>
                                        <div class="rating-stars fs-4"><?= $etoiles ?></div>
                                        <small class="text-muted">Note moyenne</small>
                                    </div>
                                </div>

                                <div class="row text-center">
                                    <div class="col-6 col-md-3 mb-3">
                                        <strong>Clarté</strong><br>
                                        <span class="rating-stars"><?= str_repeat('★', $f['clarte']) . str_repeat('☆', 5 - $f['clarte']) ?></span>
                                    </div>
                                    <div class="col-6 col-md-3 mb-3">
                                        <strong>Rythme</strong><br>
                                        <span class="rating-stars"><?= str_repeat('★', $f['rythme']) . str_repeat('☆', 5 - $f['rythme']) ?></span>
                                    </div>
                                    <div class="col-6 col-md-3 mb-3">
                                        <strong>Qualité</strong><br>
                                        <span class="rating-stars"><?= str_repeat('★', $f['qualite']) . str_repeat('☆', 5 - $f['qualite']) ?></span>
                                    </div>
                                    <div class="col-6 col-md-3 mb-3">
                                        <strong>Support</strong><br>
                                        <span class="rating-stars"><?= str_repeat('★', $f['support']) . str_repeat('☆', 5 - $f['support']) ?></span>
                                    </div>
                                </div>

                                <?php if (!empty($f['commentaires'])): ?>
                                    <div class="comment-box mt-4">
                                        <strong>Votre commentaire :</strong><br>
                                        "<?= nl2br(htmlspecialchars($f['commentaires'])) ?>"
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                <?php endwhile;
                endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>