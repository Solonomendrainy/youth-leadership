<?php
require_once 'includes/config.php';
session_start();
require_once 'includes/auth.php';
checkAuth();

$user_id = $_SESSION['user_id'];

$result = $mysqli->query("SELECT COUNT(*) as total FROM participants");
$total_participants = $result->fetch_assoc()['total'];

$result = $mysqli->query("SELECT COUNT(*) as total FROM formateurs");
$total_formateurs = $result->fetch_assoc()['total'];

$result = $mysqli->query("SELECT COUNT(*) as total FROM absences WHERE statut = 'absent'");
$total_absences = $result->fetch_assoc()['total'];

$result = $mysqli->query("SELECT COUNT(*) as total FROM certificats");
$total_certificats = $result->fetch_assoc()['total'];

$result = $mysqli->query("SELECT COUNT(*) as total FROM emails_envoyes WHERE statut = 'envoye'");
$total_emails = $result->fetch_assoc()['total'];

// Dernières inscriptions
$last_participants = $mysqli->query("SELECT id, nom, prenom, photo, date_inscription FROM participants ORDER BY date_inscription DESC LIMIT 5");

// Dernières absences
$last_absences = $mysqli->query("
    SELECT a.date_absence, a.statut, p.nom, p.prenom, p.photo 
    FROM absences a 
    JOIN participants p ON a.participant_id = p.id 
    ORDER BY a.date_creation DESC LIMIT 5
");

// Fonction améliorée pour les photos
function getPhotoSrc($photo) {
    // Vérifier si le fichier existe physiquement
    $file_path = __DIR__ . '/uploads/' . $photo;
    if (!empty($photo) && file_exists($file_path)) {
        return SITE_URL . 'uploads/' . $photo;
    }
    // Sinon, retourner l'image par défaut
    return SITE_URL . 'uploads/default-avatar.png';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Youth Leadership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>assets/css/style.css" rel="stylesheet">
    <style>
        .stat-col { flex: 0 0 20%; max-width: 20%; }
        @media (max-width: 992px) { .stat-col { flex: 0 0 33.333%; max-width: 33.333%; } }
        @media (max-width: 768px) { .stat-col { flex: 0 0 50%; max-width: 50%; } }
        @media (max-width: 576px) { .stat-col { flex: 0 0 100%; max-width: 100%; } }

        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border: none;
            position: relative;
            overflow: hidden;
            min-height: 100px;
            height: 100%;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            border-radius: 16px 16px 0 0;
        }
        .stat-card:hover { transform: translateY(-6px); box-shadow: 0 12px 40px rgba(0,0,0,0.12); }
        .stat-card .stat-icon { font-size: 2.8rem; margin-right: 15px; opacity: 0.85; transition: transform 0.3s; }
        .stat-card:hover .stat-icon { transform: scale(1.1); }
        .stat-card .stat-info h3 { margin: 0; font-weight: 700; font-size: 2rem; line-height: 1.2; letter-spacing: -0.5px; }
        .stat-card .stat-info span { font-size: 0.85rem; font-weight: 500; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; }

        .stat-card.participants { background: linear-gradient(135deg, #e3f2fd 0%, #90caf9 100%); }
        .stat-card.participants::before { background: linear-gradient(90deg, #1e88e5, #0d47a1); }
        .stat-card.participants .stat-icon { color: #0d47a1; }
        .stat-card.participants .stat-info h3 { color: #0d47a1; }

        .stat-card.formateurs { background: linear-gradient(135deg, #e8f5e9 0%, #81c784 100%); }
        .stat-card.formateurs::before { background: linear-gradient(90deg, #43a047, #1b5e20); }
        .stat-card.formateurs .stat-icon { color: #1b5e20; }
        .stat-card.formateurs .stat-info h3 { color: #1b5e20; }

        .stat-card.absences { background: linear-gradient(135deg, #ffebee 0%, #ef9a9a 100%); }
        .stat-card.absences::before { background: linear-gradient(90deg, #e53935, #b71c1c); }
        .stat-card.absences .stat-icon { color: #b71c1c; }
        .stat-card.absences .stat-info h3 { color: #b71c1c; }

        .stat-card.certificats { background: linear-gradient(135deg, #fff3e0 0%, #ffcc80 100%); }
        .stat-card.certificats::before { background: linear-gradient(90deg, #fb8c00, #e65100); }
        .stat-card.certificats .stat-icon { color: #e65100; }
        .stat-card.certificats .stat-info h3 { color: #e65100; }

        .stat-card.emails { background: linear-gradient(135deg, #f3e5f5 0%, #ce93d8 100%); }
        .stat-card.emails::before { background: linear-gradient(90deg, #8e24aa, #4a148c); }
        .stat-card.emails .stat-icon { color: #4a148c; }
        .stat-card.emails .stat-info h3 { color: #4a148c; }

        .avatar-mini { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; border: 2px solid #eee; }
        .table td { vertical-align: middle; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <?php include 'includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-speedometer2 me-2"></i>Tableau de bord</h2>
                <span class="text-muted"><?php echo date('d/m/Y H:i'); ?></span>
            </div>

            <!-- 5 cartes statistiques -->
            <div class="row g-4 mb-4">
                <div class="stat-col"><div class="stat-card participants"><div class="stat-icon"><i class="bi bi-people-fill"></i></div><div class="stat-info"><h3><?php echo $total_participants; ?></h3><span>Participants</span></div></div></div>
                <div class="stat-col"><div class="stat-card formateurs"><div class="stat-icon"><i class="bi bi-person-badge-fill"></i></div><div class="stat-info"><h3><?php echo $total_formateurs; ?></h3><span>Formateurs</span></div></div></div>
                <div class="stat-col"><div class="stat-card absences"><div class="stat-icon"><i class="bi bi-calendar-x-fill"></i></div><div class="stat-info"><h3><?php echo $total_absences; ?></h3><span>Absences</span></div></div></div>
                <div class="stat-col"><div class="stat-card certificats"><div class="stat-icon"><i class="bi bi-award-fill"></i></div><div class="stat-info"><h3><?php echo $total_certificats; ?></h3><span>Certificats</span></div></div></div>
                <div class="stat-col"><div class="stat-card emails"><div class="stat-icon"><i class="bi bi-envelope-fill"></i></div><div class="stat-info"><h3><?php echo $total_emails; ?></h3><span>Emails</span></div></div></div>
            </div>

            <!-- Dernières inscriptions et absences -->
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Dernières inscriptions</h5>
                            <a href="<?php echo SITE_URL; ?>modules/participants.php" class="btn btn-sm btn-primary">Voir tout</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Photo</th>
                                            <th>Participant</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($last_participants->num_rows > 0): ?>
                                            <?php while ($p = $last_participants->fetch_assoc()): ?>
                                                <tr>
                                                    <td><img src="<?php echo getPhotoSrc($p['photo']); ?>" alt="Photo" class="avatar-mini"></td>
                                                    <td><?php echo htmlspecialchars($p['prenom'] . ' ' . $p['nom']); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($p['date_inscription'])); ?></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="3" class="text-center text-muted">Aucune inscription</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-calendar-x me-2"></i>Dernières absences</h5>
                            <a href="<?php echo SITE_URL; ?>modules/absences.php" class="btn btn-sm btn-danger">Voir tout</a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Photo</th>
                                            <th>Participant</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($last_absences->num_rows > 0): ?>
                                            <?php while ($a = $last_absences->fetch_assoc()): ?>
                                                <tr>
                                                    <td><img src="<?php echo getPhotoSrc($a['photo']); ?>" alt="Photo" class="avatar-mini"></td>
                                                    <td><?php echo htmlspecialchars($a['prenom'] . ' ' . $a['nom']); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($a['date_absence'])); ?></td>
                                                    <td>
                                                        <span class="badge <?php echo $a['statut'] === 'absent' ? 'bg-danger' : 'bg-success'; ?>">
                                                            <?php echo ucfirst($a['statut']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" class="text-center text-muted">Aucune absence</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo SITE_URL; ?>assets/js/script.js"></script>
</body>
</html>