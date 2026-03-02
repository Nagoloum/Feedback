<?php
include "../conn.php";

// 1️⃣ Nombre total de Classes
$classes = "SELECT COUNT(*) AS total_classes FROM classe";
$res_classes = $conn->query($classes);
$total_classes = $res_classes->fetch_assoc()['total_classes'] ?? 0;

// 2️⃣ Nombre total d'Étudiants
$etudiants = "SELECT COUNT(*) AS total_etudiants FROM etudiants";
$res_etudiants = $conn->query($etudiants);
$total_etudiants = $res_etudiants->fetch_assoc()['total_etudiants'] ?? 0;

// 3️⃣ Nombre total de Modules
$modules = "SELECT COUNT(*) AS total_modules FROM modules";
$res_modules = $conn->query($modules);
$total_modules = $res_modules->fetch_assoc()['total_modules'] ?? 0;

// 4️⃣ Nombre total de Feedbacks reçus
$feedbacks = "SELECT COUNT(*) AS total_feedbacks FROM feedback";
$res_feedbacks = $conn->query($feedbacks);
$total_feedbacks = $res_feedbacks->fetch_assoc()['total_feedbacks'] ?? 0;

// 5️⃣ Note moyenne globale (sur tous les critères)
$moyenne_query = "
    SELECT 
        ROUND((AVG(clarte) + AVG(rythme) + AVG(qualite) + AVG(support)) / 4, 2) AS note_moyenne
    FROM feedback 

";
$res_moyenne = $conn->query($moyenne_query);
$note_moyenne = $res_moyenne->fetch_assoc()['note_moyenne'] ?? 'N/A';

// 6️⃣ Nombre d'étudiants par classe (top 5 classes les plus remplies)
$top_classes = "
    SELECT c.nom_classe, c.annee, COUNT(e.id) AS nb_etudiants
    FROM classe c
    LEFT JOIN etudiants e ON c.id = e.id_classe
    GROUP BY c.id
    ORDER BY nb_etudiants DESC
    LIMIT 5
";
$result_top_classes = $conn->query($top_classes);

// 7️⃣ Feedback récent (derniers 5)
$recent_feedback = "
    SELECT f.date_feedback, e.nom_complet, m.nom_module, 
           (f.clarte + f.rythme + f.qualite + f.support) / 4 AS note_moyenne
    FROM feedback f
    JOIN etudiants e ON f.etudiant_id = e.id
    JOIN modules m ON f.module_id = m.id
    ORDER BY f.date_feedback DESC
    LIMIT 5
";
$result_recent_feedback = $conn->query($recent_feedback);

?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-chalkboard-teacher"></i>
        </div>
        <div class="stat-info">
            <h3><?= $total_classes ?></h3>
            <p>Classes actives</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-user-graduate"></i>
        </div>
        <div class="stat-info">
            <h3><?= $total_etudiants ?></h3>
            <p>Étudiants inscrits</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-book-open"></i>
        </div>
        <div class="stat-info">
            <h3><?= $total_modules ?></h3>
            <p>Modules enseignés</p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fas fa-comment-dots"></i>
        </div>
        <div class="stat-info">
            <h3><?= $total_feedbacks ?></h3>
            <p>Feedbacks reçus</p>
        </div>
    </div>

    <div class="stat-card highlight">
        <div class="stat-icon">
            <i class="fas fa-star"></i>
        </div>
        <div class="stat-info">
            <h3><?= $note_moyenne !== 'N/A' ? $note_moyenne . '/5' : 'N/A' ?></h3>
            <p>Note moyenne globale</p>
        </div>
    </div>
</div>

<!-- Top 5 des classes les plus remplies -->
<h3>Classes les plus fréquentées</h3>
<table class="table">
    <thead>
        <tr>
            <th>Classe</th>
            <th>Année</th>
            <th>Étudiants</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $result_top_classes->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['nom_classe']) ?></td>
                <td><?= $row['annee'] ?: 'Non renseignée' ?></td>
                <td><strong><?= $row['nb_etudiants'] ?></strong></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<!-- Derniers feedbacks -->
<h3>Derniers avis étudiants</h3>
<div class="recent-feedback">
    <?php while ($fb = $result_recent_feedback->fetch_assoc()): ?>
        <div class="feedback-item">
            <p><strong><?= htmlspecialchars($fb['nom_complet']) ?></strong>
                sur <em><?= htmlspecialchars($fb['nom_module']) ?></em></p>
            <p>Note : <strong><?= number_format($fb['note_moyenne'], 1) ?>/5</strong>
                — le <?= date('d/m/Y à H:i', strtotime($fb['date_feedback'])) ?></p>
        </div>
    <?php endwhile; ?>
</div>
</div>