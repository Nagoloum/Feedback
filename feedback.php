<?php
session_start();
require 'conn.php';

// Vérification connexion étudiant
if (!isset($_SESSION['etudiant_id'])) {
  header("Location: login.php");
  exit();
}

$etudiant_id = $_SESSION['etudiant_id'];
$etudiant_nom = $_SESSION['etudiant_nom'] ?? 'Étudiant';
$etudiant_photo = $_SESSION['etudiant_photo'] ?? 'default-avatar.png';

// Récupérer la classe de l'étudiant
$stmt = $conn->prepare("SELECT id_classe FROM etudiants WHERE id = ?");
$stmt->bind_param("i", $etudiant_id);
$stmt->execute();
$classe_id = $stmt->get_result()->fetch_assoc()['id_classe'];

// Récupérer les modules disponibles aujourd'hui pour sa classe
$aujourdhui = date('Y-m-d');
$sql = "
    SELECT 
        m.id, 
        m.nom_module, 
        m.date_debut,
        f.id AS feedback_id
    FROM modules m
    LEFT JOIN feedback f ON f.module_id = m.id AND f.etudiant_id = ?
    WHERE m.id_classe = ?
      AND DATE(m.date_debut) = ?
      AND m.date_debut <= NOW()
    ORDER BY 
        f.id IS NULL DESC,   -- Les non soumis en premier (NULL = pas de feedback)
        m.date_debut DESC    -- Puis par heure décroissante
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $etudiant_id, $classe_id, $aujourdhui);
$stmt->execute();
$modules = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Feedback - <?= htmlspecialchars($etudiant_nom) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
    body {
      font-family: 'Poppins', sans-serif;
      min-height: 100vh;
    }

    .card {
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
      border: none;
    }

    .header-profile img {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid white;
    }

    .star-rating i {
      font-size: 2rem;
      color: #ddd;
      cursor: pointer;
      transition: all 0.2s;
    }

    .star-rating i.active,
    .star-rating i:hover {
      color: #ffc107;
      transform: scale(1.2);
    }

    .btn-submit {
      border: 1px solid black;
      padding: 12px 40px;
      border-radius: 50px;
      font-weight: 600;
    }
   
    .btn-submit:hover {
      border: 1px solid black;
      background: black;
      color: white;
    }

    .module-card {
      background: white;
      border-radius: 15px;
      padding: 20px;
      margin-bottom: 15px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      transition: 0.3s;
    }
  </style>
</head>

<body class="text-white">

  <!-- HEADER -->
  <nav class="navbar navbar-dark bg-dark shadow-lg">
    <div class="container-fluid">
      <a class="navbar-brand fw-bold" href="feedback.php">
        <i class="fas fa-comments"></i> Feedback Étudiant
      </a>
      <div class="d-flex align-items-center gap-3">
        <a href="historique.php" class="btn btn-outline-light btn-sm">
          <i class="fas fa-history"></i> Historique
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
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card bg-white text-dark">
          <div class="card-body p-5">
            <h2 class="text-center mb-4">Donnez votre feedback</h2>
            <p class="text-center text-muted mb-5">Modules disponibles aujourd'hui (jusqu'à minuit)</p>

            <?php if ($modules->num_rows === 0): ?>
              <div class="text-center py-5">
                <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                <h4>Aucun module disponible aujourd'hui</h4>
                <p class="text-muted">Revenez demain !</p>
              </div>
            <?php else: ?>
              <?php while ($module = $modules->fetch_assoc()): ?>
                <?php
                // Vérifier si déjà soumis
                $check = $conn->prepare("SELECT id FROM feedback WHERE etudiant_id = ? AND module_id = ?");
                $check->bind_param("ii", $etudiant_id, $module['id']);
                $check->execute();
                $deja = $check->get_result()->num_rows > 0;
                ?>
                <div class="module-card">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-primary"><strong><?= htmlspecialchars($module['nom_module']) ?></strong></h5>
                    <?php if ($deja): ?>
                      <span class="badge bg-success fs-6"><i class="fas fa-check"></i> Déjà soumis</span>
                    <?php else: ?>
                      <span class="badge bg-warning text-dark">Disponible</span>
                    <?php endif; ?>
                  </div>
                  <form action="submit_feedback.php" method="POST" class="feedback-form">
                    <input type="hidden" name="module_id" value="<?= $module['id'] ?>">
                    <div class="row g-4">
                      <div class="col-md-6">
                        <label>Clarté</label>
                        <div class="star-rating" data-name="clarte">
                          <i class="fas fa-star" data-value="1"></i>
                          <i class="fas fa-star" data-value="2"></i>
                          <i class="fas fa-star" data-value="3"></i>
                          <i class="fas fa-star" data-value="4"></i>
                          <i class="fas fa-star" data-value="5"></i>
                        </div>
                        <input type="hidden" name="clarte" required>
                      </div>
                      <div class="col-md-6">
                        <label>Rythme</label>
                        <div class="star-rating" data-name="rythme">
                          <i class="fas fa-star" data-value="1"></i>
                          <i class="fas fa-star" data-value="2"></i>
                          <i class="fas fa-star" data-value="3"></i>
                          <i class="fas fa-star" data-value="4"></i>
                          <i class="fas fa-star" data-value="5"></i>
                        </div>
                        <input type="hidden" name="rythme" required>
                      </div>
                      <div class="col-md-6">
                        <label>Qualité du contenu</label>
                        <div class="star-rating" data-name="qualite">
                          <i class="fas fa-star" data-value="1"></i>
                          <i class="fas fa-star" data-value="2"></i>
                          <i class="fas fa-star" data-value="3"></i>
                          <i class="fas fa-star" data-value="4"></i>
                          <i class="fas fa-star" data-value="5"></i>
                        </div>
                        <input type="hidden" name="qualite" required>
                      </div>
                      <div class="col-md-6">
                        <label>Support de cours</label>
                        <div class="star-rating" data-name="support">
                          <i class="fas fa-star" data-value="1"></i>
                          <i class="fas fa-star" data-value="2"></i>
                          <i class="fas fa-star" data-value="3"></i>
                          <i class="fas fa-star" data-value="4"></i>
                          <i class="fas fa-star" data-value="5"></i>
                        </div>
                        <input type="hidden" name="support" required>
                      </div>
                    </div>
                    <div class="mt-4">
                      <textarea name="commentaires" class="form-control" rows="3" placeholder="Commentaires (facultatif)..."></textarea>
                    </div>
                    <div class="text-end mt-4">
                      <button type="submit" class="btn btn-submit" <?= $deja ? 'disabled' : '' ?>>
                        <?= $deja ? 'Déjà envoyé' : 'Envoyer le feedback' ?>
                      </button>
                    </div>
                  </form>
                </div>
              <?php endwhile; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.querySelectorAll('.star-rating').forEach(rating => {
      const stars = rating.querySelectorAll('i');
      const input = rating.closest('form').querySelector(`input[name="${rating.dataset.name}"]`);

      stars.forEach((star, index) => {
        star.addEventListener('click', () => {
          const value = star.dataset.value;
          input.value = value;
          stars.forEach((s, i) => {
            s.classList.toggle('active', i < value);
          });
        });
      });
    });

    document.querySelectorAll('.feedback-form').forEach(form => {
      form.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('submit_feedback.php', {
            method: 'POST',
            body: formData
          })
          .then(r => r.json())
          .then(res => {
            if (res.success) {
              Swal.fire('Succès!', res.message, 'success').then(() => location.reload());
            } else {
              Swal.fire('Erreur', res.message, 'error');
            }
          });
      });
    });
  </script>
</body>

</html>