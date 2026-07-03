<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    die('Date invalide.');
}

// Récupérer tous les participants actifs
$participants = $mysqli->query("SELECT id, nom, prenom, email, photo FROM participants WHERE statut = 'actif' ORDER BY nom, prenom");

// Récupérer les IDs des participants absents pour cette date
$absents_ids = [];
$query_absents = $mysqli->prepare("SELECT participant_id FROM absences WHERE date_absence = ? AND statut = 'absent'");
$query_absents->bind_param("s", $date);
$query_absents->execute();
$result_absents = $query_absents->get_result();
while ($row = $result_absents->fetch_assoc()) {
    $absents_ids[] = $row['participant_id'];
}

// Filtrer les participants présents (non absents)
$present_list = [];
while ($p = $participants->fetch_assoc()) {
    if (!in_array($p['id'], $absents_ids)) {
        $present_list[] = $p;
    }
}

// Fonction pour afficher la photo
function getPhotoSrc($photo) {
    $file = '../uploads/' . $photo;
    if (!empty($photo) && file_exists($file)) {
        return SITE_URL . 'uploads/' . $photo;
    }
    return SITE_URL . 'uploads/default-avatar.png';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiche de présence - Youth Leadership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .avatar { width: 50px; height: 50px; object-fit: cover; border-radius: 50%; border: 2px solid #eee; }
        .btn-pdf { background: #e74c3c; color: white; }
        .btn-pdf:hover { background: #c0392b; color: white; }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-file-earmark-pdf me-2"></i>Fiche de présence</h2>
                <div>
                    <a href="absences.php" class="btn btn-secondary me-2">
                        <i class="bi bi-arrow-left"></i> Retour
                    </a>
                    <a href="fiche_presence_pdf.php?date=<?php echo $date; ?>" class="btn btn-pdf">
                        <i class="bi bi-file-pdf me-2"></i>Générer PDF
                    </a>
                </div>
            </div>

            <div class="alert alert-info">
                <i class="bi bi-calendar3 me-2"></i>
                Date : <strong><?php echo date('d/m/Y', strtotime($date)); ?></strong>
                <span class="badge bg-success ms-3"><?php echo count($present_list); ?> présent(s)</span>
            </div>

            <?php if (count($present_list) > 0): ?>
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Photo</th>
                                        <th>Nom</th>
                                        <th>Prénom</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($present_list as $p): ?>
                                        <tr>
                                            <td><img src="<?php echo getPhotoSrc($p['photo']); ?>" alt="Photo" class="avatar"></td>
                                            <td><?php echo htmlspecialchars($p['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['prenom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['email']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Aucun participant présent pour cette date.
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>