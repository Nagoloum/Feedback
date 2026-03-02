<?php
$inactive_duration = 3600;
ini_set('session.gc_maxlifetime', $inactive_duration);
session_set_cookie_params($inactive_duration);
session_start();

if (!isset($_SESSION['formateur_id'])) {
    header("Location: index.php");
    exit;
}

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $inactive_duration)) {
    session_unset();
    session_destroy();
    header("Location: deconnexion.php");
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

include "../conn.php";
$formateur_id = $_SESSION['formateur_id'];

$info = $conn->query("SELECT nom_complet FROM formateur WHERE id = $formateur_id")->fetch_assoc();
$nom_formateur = $info['nom_complet'] ?? "Formateur";
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= htmlspecialchars($nom_formateur) ?> - Mes Évaluations</title>
    <?php include "sidebar_header.php"; ?>
    <link rel="stylesheet" href="vendor/datatables/dataTables.bootstrap4.min.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            margin: 0;
            font-size: 2rem;
            color: #4e73df;
        }

        .stat-card p {
            margin: 8px 0 0;
            color: #858796;
            font-weight: 500;
        }

        .highlight {
            background: linear-gradient(135deg, #1e3a8a, #3b82f6);
            color: white;
        }

        .highlight h3,
        .highlight p {
            color: white !important;
        }

        .badge-note {
            padding: 0.4rem 0.8rem;
            border-radius: 9999px;
            font-weight: 600;
        }

        .bg-excellent {
            background: #10b981;
            color: white;
        }

        .bg-good {
            background: #3b82f6;
            color: white;
        }

        .bg-average {
            background: #f59e0b;
            color: white;
        }

        .bg-poor {
            background: #ef4444;
            color: white;
        }
    </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <div class="container-fluid">
                    <h1 class="h3 mb-4 text-gray-800">
                        Mes Évaluations de Classe
                        <small class="text-muted">— <?= htmlspecialchars($nom_formateur) ?></small>
                    </h1>

                    <?php
                    $stats = $conn->query("
                        SELECT 
                            COUNT(*) as total_evaluations,
                            AVG((qualite_travail + participation + ponctualite + engagement + discipline) / 5) as note_moyenne
                        FROM feedback_formateur
                        WHERE formateur_id = $formateur_id
                    ")->fetch_assoc();

                    $note_moyenne = $stats['note_moyenne'] ? number_format($stats['note_moyenne'], 2) : 'N/A';
                    $total_evaluations = $stats['total_evaluations'];
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3><?= $total_evaluations ?></h3>
                            <p>Évaluations envoyées</p>
                        </div>
                        <div class="stat-card highlight">
                            <h3><?= $note_moyenne !== 'N/A' ? $note_moyenne . '/5' : 'N/A' ?></h3>
                            <p>Ma note moyenne globale</p>
                        </div>
                    </div>

                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Mes évaluations de classe</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="feedbackTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Module</th>
                                            <th>Classe</th>
                                            <th>Qualité</th>
                                            <th>Participation</th>
                                            <th>Ponctualité</th>
                                            <th>Engagement</th>
                                            <th>Discipline</th>
                                            <th>Moyenne</th>
                                            <th>Commentaire</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "
                                            SELECT 
                                                ff.*,
                                                m.nom_module,
                                                c.nom_classe,
                                                c.annee
                                            FROM feedback_formateur ff
                                            JOIN modules m ON ff.module_id = m.id
                                            JOIN classe c ON m.id_classe = c.id
                                            WHERE ff.formateur_id = ?
                                            ORDER BY ff.date_feedback DESC
                                        ";
                                        $stmt = $conn->prepare($query);
                                        $stmt->bind_param("i", $formateur_id);
                                        $stmt->execute();
                                        $result = $stmt->get_result();

                                        while ($row = $result->fetch_assoc()) {
                                            $moyenne = number_format((
                                                $row['qualite_travail'] +
                                                $row['participation'] +
                                                $row['ponctualite'] +
                                                $row['engagement'] +
                                                $row['discipline']
                                            ) / 5, 1);

                                            $badge_class = $moyenne >= 4.5 ? 'bg-excellent' : ($moyenne >= 3.8 ? 'bg-good' : ($moyenne >= 3 ? 'bg-average' : 'bg-poor'));

                                            $comment = !empty($row['commentaires']) ? htmlspecialchars($row['commentaires']) : '<em style="color:#9ca3af">Aucun commentaire</em>';
                                        ?>
                                            <tr>
                                                <td><?= date('d/m/Y à H\\hi', strtotime($row['date_feedback'])) ?></td>
                                                <td><strong><?= htmlspecialchars($row['nom_module']) ?></strong></td>
                                                <td><?= htmlspecialchars($row['nom_classe']) ?> <?= $row['annee'] ? "({$row['annee']})" : '' ?></td>
                                                <td><span class="badge badge-info"><?= $row['qualite_travail'] ?>/5</span></td>
                                                <td><span class="badge badge-info"><?= $row['participation'] ?>/5</span></td>
                                                <td><span class="badge badge-info"><?= $row['ponctualite'] ?>/5</span></td>
                                                <td><span class="badge badge-info"><?= $row['engagement'] ?>/5</span></td>
                                                <td><span class="badge badge-info"><?= $row['discipline'] ?>/5</span></td>
                                                <td><span class="badge-note <?= $badge_class ?>"><?= $moyenne ?>/5</span></td>
                                                <td><?= $comment ?></td>
                                            </tr>
                                        <?php
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="../sweetalert/sweetalert2.all.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#feedbackTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json"
                },
                "order": [
                    [0, "desc"]
                ],
                "pageLength": 25,
                "lengthMenu": [10, 25, 50, 100]
            });
        });
    </script>
</body>

</html>
