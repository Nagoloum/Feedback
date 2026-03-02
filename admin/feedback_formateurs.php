<?php
$inactive_duration = 3600;
ini_set('session.gc_maxlifetime', $inactive_duration);
session_set_cookie_params($inactive_duration);
session_start();

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $inactive_duration)) {
    session_unset();
    session_destroy();
    header("Location: deconnexion.php");
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

include "../conn.php";
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Feedbacks Formateurs</title>
    <?php include "sidebar_header.php"; ?>
    <link rel="stylesheet" href="vendor/datatables/dataTables.bootstrap4.min.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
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
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .highlight h3,
        .highlight p {
            color: white !important;
        }

        .stars {
            color: #ffc107;
            font-size: 1.1rem;
        }

        .badge-high {
            background: #28a745;
        }

        .badge-mid {
            background: #ffc107;
            color: #212529;
        }

        .badge-low {
            background: #dc3545;
        }

        .comment-preview {
            max-height: 60px;
            overflow: hidden;
            font-size: 0.9rem;
            color: #6c757d;
        }

        .comment-preview:hover {
            max-height: none;
            background: #f8f9fa;
            padding: 8px;
            border-radius: 8px;
        }
    </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">

                <div class="container-fluid">
                    <h1 class="h3 mb-4 text-gray-800">
                        Évaluations des classes par les formateurs
                    </h1>

                    <!-- STATISTIQUES -->
                    <?php
                    $stats = $conn->query("
                        SELECT 
                            COUNT(*) as total,
                            AVG((qualite_travail + participation + ponctualite + engagement + discipline) / 5) as moyenne,
                            COUNT(DISTINCT formateur_id) as formateurs,
                            COUNT(DISTINCT module_id) as modules
                        FROM feedback_formateur
                    ")->fetch_assoc();

                    $note_moyenne = $stats['moyenne'] ? number_format($stats['moyenne'], 2) : 'N/A';
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3><?= $stats['total'] ?></h3>
                            <p>Total évaluations</p>
                        </div>
                        <div class="stat-card">
                            <h3><?= $stats['formateurs'] ?></h3>
                            <p>Formateurs ayant répondu</p>
                        </div>
                        <div class="stat-card">
                            <h3><?= $stats['modules'] ?></h3>
                            <p>Modules évalués</p>
                        </div>
                        <div class="stat-card highlight">
                            <h3><?= $note_moyenne ?>/5</h3>
                            <p>Note moyenne globale</p>
                        </div>
                    </div>

                    <!-- FILTRES -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Filtres avancés</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <label>Classe</label>
                                    <select id="filter_classe" class="form-control">
                                        <option value="">Toutes les classes</option>
                                        <?php
                                        $classes = $conn->query("SELECT DISTINCT c.id, c.nom_classe 
                                                               FROM classe c 
                                                               JOIN modules m ON m.id_classe = c.id 
                                                               JOIN feedback_formateur ff ON ff.module_id = m.id
                                                               ORDER BY c.nom_classe");
                                        while ($c = $classes->fetch_assoc()) {
                                            echo "<option value='{$c['id']}'>{$c['nom_classe']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label>Formateur</label>
                                    <select id="filter_formateur" class="form-control">
                                        <option value="">Tous les formateurs</option>
                                        <?php
                                        $formateurs = $conn->query("SELECT DISTINCT f.id, f.nom_complet 
                                                                  FROM formateur f 
                                                                  JOIN feedback_formateur ff ON ff.formateur_id = f.id
                                                                  ORDER BY f.nom_complet");
                                        while ($f = $formateurs->fetch_assoc()) {
                                            echo "<option value='{$f['id']}'>{$f['nom_complet']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Recherche (commentaire)</label>
                                    <input type="text" id="search_comment" class="form-control" placeholder="Mot clé dans le commentaire...">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TABLEAU -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Liste des évaluations formateurs</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="feedbackTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Formateur</th>
                                            <th>Classe</th>
                                            <th>Module</th>
                                            <th>Qualité travail</th>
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
                                                f.nom_complet as formateur_nom,
                                                c.nom_classe,
                                                m.nom_module,
                                                DATE(ff.date_feedback) as date_simple
                                            FROM feedback_formateur ff
                                            JOIN formateur f ON ff.formateur_id = f.id
                                            JOIN modules m ON ff.module_id = m.id
                                            JOIN classe c ON m.id_classe = c.id
                                            ORDER BY ff.date_feedback DESC
                                        ";
                                        $result = $conn->query($query);
                                        while ($row = $result->fetch_assoc()) {
                                            $moyenne = number_format((
                                                $row['qualite_travail'] +
                                                $row['participation'] +
                                                $row['ponctualite'] +
                                                $row['engagement'] +
                                                $row['discipline']
                                            ) / 5, 1);

                                            $badge_class = $moyenne >= 4 ? 'badge-high' : ($moyenne >= 3 ? 'badge-mid' : 'badge-low');
                                            $comment = $row['commentaires'] ?: '<em style="color:#aaa;">Aucun commentaire</em>';
                                        ?>
                                            <tr>
                                                <td><?= date('d/m/Y', strtotime($row['date_simple'])) ?></td>
                                                <td><strong><?= htmlspecialchars($row['formateur_nom']) ?></strong></td>
                                                <td><?= htmlspecialchars($row['nom_classe']) ?></td>
                                                <td><?= htmlspecialchars($row['nom_module']) ?></td>
                                                <td><span class="badge bg-info"><?= $row['qualite_travail'] ?>/5</span></td>
                                                <td><span class="badge bg-info"><?= $row['participation'] ?>/5</span></td>
                                                <td><span class="badge bg-info"><?= $row['ponctualite'] ?>/5</span></td>
                                                <td><span class="badge bg-info"><?= $row['engagement'] ?>/5</span></td>
                                                <td><span class="badge bg-info"><?= $row['discipline'] ?>/5</span></td>
                                                <td><span class="badge <?= $badge_class ?> fs-6"><strong><?= $moyenne ?>/5</strong></span></td>
                                                <td>
                                                    <div class="comment-preview">
                                                        <?= nl2br(htmlspecialchars($comment)) ?>
                                                    </div>
                                                </td>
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
            const table = $('#feedbackTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json"
                },
                "order": [
                    [0, "desc"]
                ],
                "pageLength": 25,
                "columnDefs": [{
                    "orderable": false,
                    "targets": [10]
                }]
            });

            $('#filter_classe, #filter_formateur, #search_comment').on('change keyup', function() {
                table.draw();
            });

            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                const classe = $('#filter_classe').val();
                const formateur = $('#filter_formateur').val();
                const search = $('#search_comment').val().toLowerCase();

                const rowClasse = data[2];
                const rowFormateur = data[1];
                const rowComment = data[10].toLowerCase();

                if (classe && rowClasse !== $('#filter_classe option:selected').text()) return false;
                if (formateur && rowFormateur !== $('#filter_formateur option:selected').text()) return false;
                if (search && !rowComment.includes(search)) return false;

                return true;
            });
        });
    </script>
</body>

</html>
