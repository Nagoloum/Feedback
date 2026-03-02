<?php
include "../conn.php";
$classe_id = $_GET['classe_id'] ?? '';
if ($classe_id) {
    $stmt = $conn->prepare("SELECT id, nom_complet FROM etudiants WHERE id_classe = ? ORDER BY nom_complet");
    $stmt->bind_param("i", $classe_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        echo "<option value='{$row['id']}'>{$row['nom_complet']}</option>";
    }
}
?>