<?php

require 'conn.php';

session_start();

if (!isset($_SESSION['connected_admin'])) {
    header("Location: deconnexion.php");
    exit();
}


// --------------------------------------
// 🔄 EVITER LES PROBLEMES DE RAFRAICHISSEMENT (POST → GET)
// --------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $module = $_POST['module'] ?? '';

    if (!empty($module)) {
        // Redirection GET sécurisée
        header("Location: modules.php?module=" . urlencode($module));
        exit;
    }
}

// --------------------------------------
// 📌 SI UN MODULE EST CHOISI (via GET)
// --------------------------------------
$moduleInfos = null;
$moyenne = null;

if (isset($_GET['module']) && !empty($_GET['module'])) {
    $moduleName = mysqli_real_escape_string($conn, $_GET['module']);

    // Récupérer ID du module
    $sqlModule = "SELECT id, nom_module FROM modules WHERE nom_module = '$moduleName'";
    $resultModule = mysqli_query($conn, $sqlModule);

    if ($resultModule && mysqli_num_rows($resultModule) > 0) {
        $moduleInfos = mysqli_fetch_assoc($resultModule);
        $moduleId = $moduleInfos['id'];

        $sqlFeedback = "
            SELECT 
                AVG(clarte) AS clarte,
                AVG(rythme) AS rythme,
                AVG(qualite) AS qualite,
                AVG(support) AS support
            FROM feedback
            WHERE module_id = $moduleId
        ";

        $resultFeedback = mysqli_query($conn, $sqlFeedback);
        $moyenne = mysqli_fetch_assoc($resultFeedback);
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <title>Moyenne Module</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body>
    <div class="container mt-4">

        <h2 class="mb-4">Rechercher un Module</h2>
        <a href="feedback_etudiants.php" class="btn btn-primary">Retour aux feedbacks</a>

        <!-- 🔍 FORMULAIRE RECHERCHE MODULE -->
        <form action="" method="POST">
            <?php
            $querymodule = "SELECT nom_module FROM modules ORDER BY nom_module ASC";
            $resultquerymodule = mysqli_query($conn, $querymodule);

            echo '<div class="mb-3">';
            echo '<label class="form-label"></label>';
            echo '<select class="form-select" name="module" required>';
            echo '<option value="" class="d-none">Choisissez un module</option>';

            while ($row = mysqli_fetch_assoc($resultquerymodule)) {
                echo '<option value="' . $row['nom_module'] . '">' . htmlspecialchars($row['nom_module']) . '</option>';
            }

            echo '</select>';
            echo '</div>';
            ?>
            <button type="submit" class="btn btn-primary">Rechercher</button>
        </form>

        <hr class="my-4">

        <!-- 📊 RESULTAT DU MODULE RECHERCHE -->
        <?php if ($moduleInfos): ?>
            <h3>Module : <?= htmlspecialchars($moduleInfos['nom_module']) ?></h3>

            <?php if ($moyenne && $moyenne['clarte'] !== null): ?>

                <table class="table table-bordered mt-4">
                    <tr>
                        <th>Clarté</th>
                        <td><?= number_format($moyenne['clarte'], 2) ?></td>
                    </tr>
                    <tr>
                        <th>Rythme</th>
                        <td><?= number_format($moyenne['rythme'], 2) ?></td>
                    </tr>
                    <tr>
                        <th>Qualité</th>
                        <td><?= number_format($moyenne['qualite'], 2) ?></td>
                    </tr>
                    <tr>
                        <th>Support</th>
                        <td><?= number_format($moyenne['support'], 2) ?></td>
                    </tr>
                    <tr class="table-primary">
                        <th>Moyenne générale</th>
                        <td>
                            <strong>
                                <?= number_format(
                                    (
                                        $moyenne['clarte'] +
                                        $moyenne['rythme'] +
                                        $moyenne['qualite'] +
                                        $moyenne['support']
                                    ) / 4,
                                    2
                                ) ?>
                            </strong>
                        </td>
                    </tr>
                </table>

            <?php else: ?>
                <div class="alert alert-warning mt-4">
                    Aucun feedback trouvé pour ce module.
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</body>

</html>
