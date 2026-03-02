<?php
$inactive_duration = 3600;
ini_set('session.gc_maxlifetime', $inactive_duration);
session_set_cookie_params($inactive_duration);
session_start();

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $inactive_duration)) {
    session_unset();
    session_destroy();
    header("Location: deconnexion.php");
    exit();
}
$_SESSION['LAST_ACTIVITY'] = time();

include "../conn.php";
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Admin - Liste des Étudiants</title>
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

        .badge-class {
            font-size: 0.9em;
            padding: 5px 10px;
            border-radius: 20px;
            background: #e7f1ff;
            color: #4e73df;
        }
    </style>
</head>

<body id="page-top">
    <div id="wrapper">
        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">
                <div class="container-fluid">
                    <h1 class="h3 mb-4 text-gray-800">Liste des Étudiants</h1>

                    <!-- STATISTIQUES -->
                    <?php
                    $total_etudiants = $conn->query("SELECT COUNT(*) FROM etudiants")->fetch_row()[0];
                    $total_classes = $conn->query("SELECT COUNT(DISTINCT id_classe) FROM etudiants")->fetch_row()[0];
                    $etudiants_avec_feedback = $conn->query("SELECT COUNT(DISTINCT etudiant_id) FROM feedback")->fetch_row()[0];
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <h3><?= $total_etudiants ?></h3>
                            <p>Total Étudiants</p>
                        </div>
                        <div class="stat-card">
                            <h3><?= $total_classes ?></h3>
                            <p>Classes représentées</p>
                        </div>
                        <div class="stat-card">
                            <h3><?= $etudiants_avec_feedback ?></h3>
                            <p>Ont donné un feedback</p>
                        </div>
                        <div class="stat-card highlight">
                            <h3><?= $total_etudiants > 0 ? round(($etudiants_avec_feedback / $total_etudiants) * 100) : 0 ?>%</h3>
                            <p>Taux de participation</p>
                        </div>
                    </div>

                    <!-- FILTRES -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Filtrer les étudiants</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-5">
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
                                <div class="col-md-7">
                                    <label>Recherche (nom ou email)</label>
                                    <input type="text" id="search_input" class="form-control" placeholder="Rechercher un étudiant...">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- LISTE DES ÉTUDIANTS -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Tous les étudiants inscrits</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered" id="etudiantsTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nom complet</th>
                                            <th>Email</th>
                                            <th>Classe</th>
                                            <th>Feedbacks donnés</th>
                                            <th>Note moyenne</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = "
                                            SELECT 
                                                e.id, e.nom_complet, e.email, c.nom_classe,
                                                COUNT(f.id) as nb_feedbacks,
                                                AVG((f.clarte + f.rythme + f.qualite + f.support)/4) as moyenne
                                            FROM etudiants e
                                            LEFT JOIN classe c ON e.id_classe = c.id
                                            LEFT JOIN feedback f ON f.etudiant_id = e.id
                                            GROUP BY e.id
                                            ORDER BY e.nom_complet
                                        ";
                                        $result = $conn->query($query);
                                        $i = 1;
                                        while ($row = $result->fetch_assoc()) {
                                            $moyenne = $row['moyenne'] ? number_format($row['moyenne'], 2) : '-';
                                            $badge = $row['nb_feedbacks'] > 0
                                                ? "<span class='badge badge-success'>{$row['nb_feedbacks']}</span>"
                                                : "<span class='badge badge-secondary'>0</span>";
                                            echo "<tr>
                                                <td>$i</td>
                                                <td><strong>{$row['nom_complet']}</strong></td>
                                                <td>{$row['email']}</td>
                                                <td><span class='badge-class'>{$row['nom_classe']}</span></td>
                                                <td>$badge</td>
                                                <td><strong>$moyenne / 5</strong></td>
                                                <td>
                                                    <a href='feedback_etudiant.php?id={$row['id']}' class='btn btn-sm btn-primary'>
                                                        <i class='fas fa-eye'></i> Voir feedbacks
                                                    </a>
                                                </td>
                                            </tr>";
                                            $i++;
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

    <!-- Scripts -->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="../sweetalert/sweetalert2.all.min.js"></script>

    <script>
        $(document).ready(function() {
            const table = $('#etudiantsTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json"
                },
                "pageLength": 25,
                "order": [
                    [1, "asc"]
                ]
            });

            // Filtre par classe
            $('#filter_classe').on('change', function() {
                const classe = $(this).val();
                table.column(3).search(classe ? '^' + $(this).find('option:selected').text() + '$' : '', true, false).draw();
            });

            // Recherche globale
            $('#search_input').on('keyup', function() {
                table.search(this.value).draw();
            });
        });
    </script>
</body>

</html>