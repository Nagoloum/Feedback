<?php
include "../conn.php";

if (!isset($_SESSION['formateur_id'])) {
    header("Location: login_formateur.php");
    exit();
}

$formateur_id = $_SESSION['formateur_id'];

// Récupérer le nom du formateur
$stmt = $conn->prepare("SELECT nom_complet FROM formateur WHERE id = ?");
$stmt->bind_param("i", $formateur_id);
$stmt->execute();
$formateur = $stmt->get_result()->fetch_assoc();
$nom_formateur = $formateur['nom_complet'] ?? "Formateur";

$success = $error = "";

// Traitement du feedback
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $module_id = (int)$_POST['module_id'];
    $qualite_travail = (int)$_POST['qualite_travail'];
    $participation   = (int)$_POST['participation'];
    $ponctualite     = (int)$_POST['ponctualite'];
    $engagement      = (int)$_POST['engagement'];
    $discipline      = (int)$_POST['discipline'];
    $commentaires    = trim($_POST['commentaires'] ?? '');

    // Vérifications
    $check = $conn->prepare("SELECT id FROM modules WHERE id = ? AND id_formateur = ?");
    $check->bind_param("ii", $module_id, $formateur_id);
    $check->execute();
    if ($check->get_result()->num_rows === 0) {
        $error = "Ce module ne vous est pas assigné.";
    } else {
        $exist = $conn->prepare("SELECT id FROM feedback_formateur WHERE formateur_id = ? AND module_id = ?");
        $exist->bind_param("ii", $formateur_id, $module_id);
        $exist->execute();
        if ($exist->get_result()->num_rows > 0) {
            $error = "Vous avez déjà évalué cette classe.";
        } else {
            $insert = $conn->prepare("
                INSERT INTO feedback_formateur 
                (formateur_id, module_id, qualite_travail, participation, ponctualite, engagement, discipline, commentaires)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert->bind_param("iiiiiiis", $formateur_id, $module_id, $qualite_travail, $participation, $ponctualite, $engagement, $discipline, $commentaires);

            if ($insert->execute()) {
                $success = "Évaluation envoyée avec succès !";
            } else {
                $error = "Erreur lors de l'enregistrement.";
            }
        }
    }
}

// Récupérer les modules d'aujourd'hui
$query = "
    SELECT 
        m.id, m.nom_module, m.date_debut, c.nom_classe, c.annee,
        COUNT(e.id) AS nb_etudiants,
        ff.id IS NOT NULL AS deja_evalue
    FROM modules m
    JOIN classe c ON m.id_classe = c.id
    LEFT JOIN etudiants e ON e.id_classe = c.id
    LEFT JOIN feedback_formateur ff ON ff.module_id = m.id AND ff.formateur_id = ?
    WHERE m.id_formateur = ?
      AND DATE(m.date_debut) = CURDATE()
    GROUP BY m.id
    ORDER BY m.date_debut DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $formateur_id, $formateur_id);
$stmt->execute();
$modules = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Formateur</title>
    <script src="https://kit.fontawesome.com/64d58efce2.js" crossorigin="anonymous"></script>
    <style>
        .container {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 2rem;
        }

        .modules-grid {
            display: grid;
            gap: 1.5rem;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        }

        .module-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }

        .module-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .badge {
            padding: 0.4rem 1rem;
            border-radius: 9999px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 9999px;
            font-weight: 600;
            cursor: pointer;
            border: none;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-disabled {
            background: #9ca3af;
            color: white;
            cursor: not-allowed;
        }

        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin: 1rem 0;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        /* MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            border-radius: 24px;
            padding: 2.5rem;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }
        .slider-container {
            margin: 1.5rem 0;
        }
        .slider-label {
            font-weight: 600;
            display: block;
            margin-bottom: 0.5rem;
            color: #1e293b;
        }
        input[type="range"] {
            width: 100%;
            height: 8px;
            border-radius: 5px;
            background: #e2e8f0;
            outline: none;
        }
        input[type="range"]::-webkit-slider-thumb {
            appearance: none;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #3b82f6;
            cursor: pointer;
        }
        .value-display {
            text-align: center;
            font-size: 1.5rem;
            font-weight: bold;
            color: #3b82f6;
            margin-top: 0.5rem;
        }
    </style>
</head>

<body>
    <!-- MODAL (en dehors du container !) -->
    <div id="feedbackModal" class="modal-overlay">
        <div class="modal-content">
            <h2 class="text-center mb-4">Évaluer la classe</h2>
            <p class="text-center text-muted mb-4" id="modalModuleInfo"></p>

            <form method="POST" id="feedbackForm">
                <input type="hidden" name="module_id" id="modalModuleId">

                <div class="slider-container">
                    <label class="slider-label">Qualité du travail global</label>
                    <input type="range" name="qualite_travail" min="1" max="5" value="3" class="slider">
                    <div class="value-display">3/5</div>
                </div>
                <div class="slider-container">
                    <label class="slider-label">Participation</label>
                    <input type="range" name="participation" min="1" max="5" value="3" class="slider">
                    <div class="value-display">3/5</div>
                </div>
                <div class="slider-container">
                    <label class="slider-label">Ponctualité</label>
                    <input type="range" name="ponctualite" min="1" max="5" value="3" class="slider">
                    <div class="value-display">3/5</div>
                </div>
                <div class="slider-container">
                    <label class="slider-label">Engagement</label>
                    <input type="range" name="engagement" min="1" max="5" value="3" class="slider">
                    <div class="value-display">3/5</div>
                </div>
                <div class="slider-container">
                    <label class="slider-label">Discipline</label>
                    <input type="range" name="discipline" min="1" max="5" value="3" class="slider">
                    <div class="value-display">3/5</div>
                </div>

                <div class="mt-4">
                    <label class="slider-label">Commentaires (facultatif)</label>
                    <textarea name="commentaires" rows="4" class="form-control" placeholder="Observations sur la classe..."></textarea>
                </div>

                <div class="d-flex gap-3 mt-4 justify-content-end">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Annuler</button>
                    <button type="submit" name="submit_feedback" class="btn btn-success">Envoyer l'évaluation</button>
                </div>
            </form>
        </div>
    </div>

    <div class="container">
        <div class="header">
            <h1>Bienvenue, <?= htmlspecialchars($nom_formateur) ?> !</h1>
            <p>Évaluez vos classes après chaque cours</p>
        </div>

        <h2 class="text-white mb-4">Modules du jour</h2>

        <?php if ($modules->num_rows === 0): ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-times fa-5x text-white opacity-50 mb-4"></i>
                <h3 class="text-white">Aucun cours aujourd'hui</h3>
                <p class="text-white opacity-75">Revenez demain !</p>
            </div>
        <?php else: ?>
            <div class="modules-grid">
                <?php while ($module = $modules->fetch_assoc()): ?>
                    <div class="module-card">
                        <div class="module-title"><?= htmlspecialchars($module['nom_module']) ?></div>
                        <div class="info"><strong>Classe :</strong> <?= htmlspecialchars($module['nom_classe']) ?></div>
                        <div class="info"><strong>Heure :</strong> <?= date('H\\hi', strtotime($module['date_debut'])) ?></div>
                        <div class="info"><strong>Étudiants :</strong> <?= $module['nb_etudiants'] ?></div>

                        <?php if ($module['deja_evalue']): ?>
                            <button class="btn btn-success" disabled>
                                Évaluation envoyée
                            </button>
                        <?php else: ?>
                            <button class="btn btn-primary" onclick="openModal(<?= $module['id'] ?>, '<?= addslashes(htmlspecialchars($module['nom_module'])) ?>', '<?= addslashes(htmlspecialchars($module['nom_classe'])) ?>')">
                                Évaluer cette classe
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function openModal(id, module, classe) {
            document.getElementById('modalModuleId').value = id;
            document.getElementById('modalModuleInfo').innerHTML = `<strong>${module}</strong><br>Classe : <em>${classe}</em>`;
            document.getElementById('feedbackModal').style.display = 'flex';

            // Réinitialiser les sliders
            document.querySelectorAll('.slider').forEach(slider => {
                slider.value = 3;
                slider.nextElementSibling.nextElementSibling.textContent = '3/5';
                slider.oninput = function() {
                    this.nextElementSibling.nextElementSibling.textContent = this.value + '/5';
                }
            });
        }

        function closeModal() {
            document.getElementById('feedbackModal').style.display = 'none';
        }

        // Messages SweetAlert
        <?php if ($success): ?>
            Swal.fire('Succès !', '<?= $success ?>', 'success').then(() => location.reload());
        <?php endif; ?>
        <?php if ($error): ?>
            Swal.fire('Erreur', '<?= $error ?>', 'error');
        <?php endif; ?>
    </script>
    </div>