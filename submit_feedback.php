<?php
session_start();
require 'conn.php';
header('Content-Type: application/json');

if (!isset($_SESSION['etudiant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$etudiant_id = $_SESSION['etudiant_id'];
$module_id = $_POST['module_id'] ?? 0;
$clarte = $_POST['clarte'] ?? 0;
$rythme = $_POST['rythme'] ?? 0;
$qualite = $_POST['qualite'] ?? 0;
$support = $_POST['support'] ?? 0;
$commentaires = trim($_POST['commentaires'] ?? '');

if ($clarte < 1 || $rythme < 1 || $qualite < 1 || $support < 1 || $module_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

// Vérifier que le module est bien aujourd'hui
$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT id FROM modules WHERE id = ? AND DATE(date_debut) = ? AND id_classe IN (SELECT id_classe FROM etudiants WHERE id = ?)");
$stmt->bind_param("isi", $module_id, $today, $etudiant_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Module non disponible']);
    exit();
}

// Vérifier si déjà soumis
$stmt = $conn->prepare("SELECT id FROM feedback WHERE etudiant_id = ? AND module_id = ?");
$stmt->bind_param("ii", $etudiant_id, $module_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Vous avez déjà soumis ce feedback']);
    exit();
}

// Insertion
$stmt = $conn->prepare("INSERT INTO feedback (etudiant_id, module_id, clarte, rythme, qualite, support, commentaires) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iiiiiss", $etudiant_id, $module_id, $clarte, $rythme, $qualite, $support, $commentaires);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Merci pour votre feedback !']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
?>