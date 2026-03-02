<?php
$inactive_duration = 3600;

ini_set('session.gc_maxlifetime', $inactive_duration);


session_set_cookie_params($inactive_duration);

session_start();

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $inactive_duration)) {
    session_unset();
    session_destroy();
    header("location:deconnexion.php");
}

$_SESSION['LAST_ACTIVITY'] = time();

include "../conn.php";

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Admin - Feedbacks</title>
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
    </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">

                <div class="container-fluid">
                    <h1 class="h3 mb-4 text-gray-800">Gestion des Feedbacks Etudiants</h1>

                    <!-- STATISTIQUES SYNTHÉTIQUES -->
                    <?php
                    $stats = $conn->query("
                        SELECT 
                            COUNT(*) as total_feedbacks,
                            AVG((clarte + rythme + qualite + support) / 4) as note_moyenne,
                            COUNT(DISTINCT module_id) as total_modules,
                            COUNT(DISTINCT etudiant_id) as total_etudiants
                        FROM feedback
                    ")->fetch_assoc();

                    $note_moyenne = $stats['note_moyenne'] ? number_format($stats['note_moyenne'], 2) : 'N/A';
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3><?= $stats['total_feedbacks'] ?></h3>
                            <p>Total Feedbacks</p>
                        </div>
                        <div class="stat-card">
                            <h3><?= $stats['total_etudiants'] ?></h3>
                            <p>Étudiants ayant répondu</p>
                        </div>
                        <div class="stat-card">
                            <h3><?= $stats['total_modules'] ?></h3>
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
                                <div class="col-md-3">
                                    <label>Classe</label>
                                    <select id="filter_classe" class="form-control">
                                        <option value="">Toutes les classes</option>
                                        <?php
                                        $classes = $conn->query("SELECT id, nom_classe FROM classe ORDER BY nom_classe");
                                        while ($c = $classes->fetch_assoc()) {
                                            echo "<option value='{$c['id']}'>{$c['nom_classe']}</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label>Module</label>
                                    <select id="filter_module" class="form-control">
                                        <option value="">Tous les modules</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label>Étudiant</label>
                                    <select id="filter_etudiant" class="form-control">
                                        <option value="">Tous les étudiants</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label>Recherche (commentaire)</label>
                                    <input type="text" id="search_comment" class="form-control" placeholder="Mot dans le commentaire...">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TABLEAU DES FEEDBACKS -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Liste des Feedbacks</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="feedbackTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Étudiant</th>
                                            <th>Classe</th>
                                            <th>Module</th>
                                            <th>Clarté</th>
                                            <th>Rythme</th>
                                            <th>Qualité</th>
                                            <th>Support</th>
                                            <th>Moyenne</th>
                                            <th>Commentaire</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "
                                            SELECT 
                                                f.*,
                                                e.nom_complet,
                                                c.nom_classe,
                                                m.nom_module
                                            FROM feedback f
                                            JOIN etudiants e ON f.etudiant_id = e.id
                                            JOIN modules m ON f.module_id = m.id
                                            JOIN classe c ON m.id_classe = c.id
                                            ORDER BY f.date_feedback DESC
                                        ";
                                        $result = $conn->query($query);
                                        while ($row = $result->fetch_assoc()) {
                                            $moyenne = number_format(($row['clarte'] + $row['rythme'] + $row['qualite'] + $row['support']) / 4, 1);
                                            $comment = $row['commentaires'] ?: '<em>Aucun commentaire</em>';
                                            echo "<tr>
                                                <td>" . date('d/m/Y H:i', strtotime($row['date_feedback'])) . "</td>
                                                <td>{$row['nom_complet']}</td>
                                                <td>{$row['nom_classe']}</td>
                                                <td>{$row['nom_module']}</td>
                                                <td><span class='badge badge-info'>{$row['clarte']}/5</span></td>
                                                <td><span class='badge badge-info'>{$row['rythme']}/5</span></td>
                                                <td><span class='badge badge-info'>{$row['qualite']}/5</span></td>
                                                <td><span class='badge badge-info'>{$row['support']}/5</span></td>
                                                <td><strong>$moyenne/5</strong></td>
                                                <td>$comment</td>
                                            </tr>";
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
                "pageLength": 25
            });

            $('#filter_classe').on('change', function() {
                const classeId = $(this).val();
                $.get('ajax_get_modules.php', {
                    classe_id: classeId
                }, function(data) {
                    $('#filter_module').html('<option value="">Tous les modules</option>' + data);
                });
            });

            $('#filter_classe').on('change', function() {
                const classeId = $(this).val();
                $.get('ajax_get_etudiants.php', {
                    classe_id: classeId
                }, function(data) {
                    $('#filter_etudiant').html('<option value="">Tous les étudiants</option>' + data);
                });
            });

            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                const classe = $('#filter_classe').val();
                const module = $('#filter_module').val();
                const etudiant = $('#filter_etudiant').val();
                const search = $('#search_comment').val().toLowerCase();

                const rowClasse = data[2];
                const rowModule = data[3];
                const rowEtudiant = data[1];
                const rowComment = data[9].toLowerCase();

                if (classe && !rowClasse.includes($(`#filter_classe option[value='${classe}']`).text())) return false;
                if (module && rowModule !== $('#filter_module option:selected').text()) return false;
                if (etudiant && rowEtudiant !== $('#filter_etudiant option:selected').text()) return false;
                if (search && !rowComment.includes(search)) return false;

                return true;
            });

            $('#filter_classe, #filter_module, #filter_etudiant, #search_comment').on('change keyup', function() {
                table.draw();
            });
        });
    </script>
</body>

</html>
