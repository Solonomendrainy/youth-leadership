<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

error_reporting(0);
ini_set('display_errors', 0);

// =============================================
// TRAITEMENT DES FORMULAIRES
// =============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $participant_id = intval($_POST['participant_id']);
        $date_absence = $_POST['date_absence'] ?? date('Y-m-d');
        $heure = !empty($_POST['heure']) ? $_POST['heure'] : null;
        $statut = 'absent';
        $motif = trim($_POST['motif'] ?? '');
        $observation = trim($_POST['observation'] ?? '');
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;

        $errors = [];
        if (empty($participant_id)) $errors[] = "Veuillez sélectionner un participant.";
        if (empty($date_absence)) $errors[] = "La date est obligatoire.";

        if ($action === 'add') {
            $check = $mysqli->prepare("SELECT id FROM absences WHERE participant_id = ? AND date_absence = ?");
            $check->bind_param("is", $participant_id, $date_absence);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = "Ce participant a déjà une entrée pour cette date.";
            }
        }

        if (empty($errors)) {
            if ($action === 'add') {
                $stmt = $mysqli->prepare("INSERT INTO absences (participant_id, date_absence, heure, statut, motif, observation) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssss", $participant_id, $date_absence, $heure, $statut, $motif, $observation);
                if ($stmt->execute()) {
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Absence enregistrée avec succès !'];
                    $p = $mysqli->query("SELECT nom, prenom FROM participants WHERE id = $participant_id")->fetch_assoc();
                    addNotification($_SESSION['user_id'], "Absence enregistrée", "Absence de {$p['prenom']} {$p['nom']} le $date_absence");
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur : ' . $stmt->error];
                }
            } else {
                $stmt = $mysqli->prepare("UPDATE absences SET participant_id = ?, date_absence = ?, heure = ?, motif = ?, observation = ? WHERE id = ?");
                $stmt->bind_param("issssi", $participant_id, $date_absence, $heure, $motif, $observation, $id);
                if ($stmt->execute()) {
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Absence modifiée avec succès !'];
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur : ' . $stmt->error];
                }
            }
            header('Location: absences.php');
            exit;
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => implode('<br>', $errors)];
            header('Location: absences.php');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $mysqli->prepare("DELETE FROM absences WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Absence supprimée avec succès !'];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression.'];
        }
        header('Location: absences.php');
        exit;
    }
}

// =============================================
// RÉCUPÉRATION DES DONNÉES
// =============================================
$participants_list = $mysqli->query("SELECT id, nom, prenom, photo FROM participants WHERE statut = 'actif' ORDER BY nom");

$filtre_participant = isset($_GET['participant']) ? intval($_GET['participant']) : 0;
$filtre_date = $_GET['date'] ?? '';
$filtre_mois = $_GET['mois'] ?? '';

$where = [];
$params = [];
$types = "";

if ($filtre_participant > 0) {
    $where[] = "a.participant_id = ?";
    $params[] = $filtre_participant;
    $types .= "i";
}
if (!empty($filtre_date)) {
    $where[] = "a.date_absence = ?";
    $params[] = $filtre_date;
    $types .= "s";
}
if (!empty($filtre_mois)) {
    $where[] = "DATE_FORMAT(a.date_absence, '%Y-%m') = ?";
    $params[] = $filtre_mois;
    $types .= "s";
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$query = "
    SELECT a.*, p.nom, p.prenom, p.email, p.photo
    FROM absences a 
    JOIN participants p ON a.participant_id = p.id 
    $where_clause 
    ORDER BY a.date_absence DESC, a.heure DESC
";

$stmt = $mysqli->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$absences = $stmt->get_result();

// Statistiques avec les filtres
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'absent' THEN 1 ELSE 0 END) as absents
    FROM absences a
    $where_clause
";
$stmt_stats = $mysqli->prepare($stats_query);
if (!empty($params)) {
    $stmt_stats->bind_param($types, ...$params);
}
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();
$stats['total'] = $stats['total'] ?? 0;
$stats['absents'] = $stats['absents'] ?? 0;

// Statistiques par participant pour le taux d'absence
$participant_stats = [];
$stats_query_all = $mysqli->query("
    SELECT 
        participant_id,
        COUNT(*) as total,
        SUM(CASE WHEN statut = 'absent' THEN 1 ELSE 0 END) as absents
    FROM absences
    GROUP BY participant_id
");
while ($row = $stats_query_all->fetch_assoc()) {
    $participant_stats[$row['participant_id']] = $row;
}

$flash = getFlash();
$message = $flash['message'] ?? '';
$message_type = $flash['type'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absences - Youth Leadership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 5px solid #3498db;
            height: 100%;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }
        .stat-card .stat-icon {
            font-size: 2.5rem;
            margin-right: 18px;
            opacity: 0.8;
            flex-shrink: 0;
        }
        .stat-card .stat-info h3 {
            margin: 0;
            font-weight: 700;
            font-size: 2rem;
            line-height: 1.2;
        }
        .stat-card .stat-info span {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 500;
            letter-spacing: 0.3px;
        }
        .stat-card.bg-total { border-left-color: #3498db; }
        .stat-card.bg-total .stat-icon { color: #3498db; }
        .stat-card.bg-total .stat-info h3 { color: #2c3e50; }
        .stat-card.bg-absent { border-left-color: #e74c3c; }
        .stat-card.bg-absent .stat-icon { color: #e74c3c; }
        .stat-card.bg-absent .stat-info h3 { color: #c0392b; }
        .stat-card.bg-present { border-left-color: #2ecc71; }
        .stat-card.bg-present .stat-icon { color: #2ecc71; }
        .stat-card.bg-present .stat-info h3 { color: #27ae60; }

        .actions-cell { white-space: nowrap; min-width: 100px; }
        .participant-photo-small {
            width: 32px; height: 32px; object-fit: cover; border-radius: 50%;
            border: 2px solid #f0f0f0;
        }
        .date-link {
            text-decoration: none;
            color: #2c3e50;
            font-weight: 500;
        }
        .date-link:hover {
            color: #3498db;
            text-decoration: underline;
        }
        .btn-filter {
            background: #3498db;
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-filter:hover {
            background: #2980b9;
            transform: scale(1.02);
        }
        .btn-fiche {
            background: #27ae60;
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-fiche:hover {
            background: #1e8449;
            transform: scale(1.02);
            color: white;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <?php include '../includes/navbar.php'; ?>

        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-calendar-x-fill me-2"></i>Gestion des absences</h2>
                <div>
                    <!-- Bouton Fiche de présence (nouveau) -->
                    <a href="fiche_presence.php?date=<?php echo $filtre_date ?: date('Y-m-d'); ?>" class="btn btn-fiche me-2">
                        <i class="bi bi-file-pdf me-2"></i>Fiche de présence
                    </a>
                    <button class="btn btn-primary" id="btnAddAbsence">
                        <i class="bi bi-plus-circle me-2"></i>Enregistrer une absence
                    </button>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistiques -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="stat-card bg-total">
                        <div class="stat-icon"><i class="bi bi-database"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total']; ?></h3>
                            <span>Total enregistrements</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card bg-absent">
                        <div class="stat-icon"><i class="bi bi-person-x"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $stats['absents']; ?></h3>
                            <span>Absents</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card bg-present">
                        <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                        <div class="stat-info">
                            <h3><?php echo $stats['total'] - $stats['absents']; ?></h3>
                            <span>Présents</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtres -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Participant</label>
                            <select class="form-select" name="participant">
                                <option value="">Tous</option>
                                <?php
                                $participants_list->data_seek(0);
                                while ($p = $participants_list->fetch_assoc()):
                                    ?>
                                    <option value="<?php echo $p['id']; ?>" <?php echo $filtre_participant == $p['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['prenom'] . ' ' . $p['nom']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="date" value="<?php echo $filtre_date; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Mois</label>
                            <input type="month" class="form-control" name="mois" value="<?php echo $filtre_mois; ?>">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-filter w-100">
                                <i class="bi bi-funnel me-1"></i> Filtrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Liste des absences -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Participant</th>
                                    <th>Date</th>
                                    <th>Heure</th>
                                    <th>Motif</th>
                                    <th>Observation</th>
                                    <th>Taux absence</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($absences->num_rows > 0): ?>
                                    <?php while ($a = $absences->fetch_assoc()):
                                        $pid = $a['participant_id'];
                                        $taux_abs = 0;
                                        if (isset($participant_stats[$pid])) {
                                            $total = $participant_stats[$pid]['total'];
                                            $absents = $participant_stats[$pid]['absents'];
                                            $taux_abs = $total > 0 ? round(($absents / $total) * 100, 2) : 0;
                                        }
                                        $photo_file = '../uploads/' . $a['photo'];
                                        $display_photo = (file_exists($photo_file) && $a['photo'] != 'default-avatar.png') ? $a['photo'] : 'default-avatar.png';
                                    ?>
                                        <tr>
                                            <td><img src="../uploads/<?php echo htmlspecialchars($display_photo); ?>" alt="Photo" class="participant-photo-small"></td>
                                            <td><?php echo htmlspecialchars($a['prenom'] . ' ' . $a['nom']); ?></td>
                                            <td>
                                                <a href="?date=<?php echo $a['date_absence']; ?>" class="date-link">
                                                    <?php echo date('d/m/Y', strtotime($a['date_absence'])); ?>
                                                </a>
                                            </td>
                                            <td><?php echo $a['heure'] ? date('H:i', strtotime($a['heure'])) : '-'; ?></td>
                                            <td><?php echo htmlspecialchars($a['motif']); ?></td>
                                            <td><?php echo htmlspecialchars($a['observation']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $taux_abs >= 70 ? 'bg-danger' : ($taux_abs >= 50 ? 'bg-warning' : 'bg-success'); ?>">
                                                    <?php echo $taux_abs; ?>%
                                                </span>
                                            </td>
                                            <td class="actions-cell">
                                                <button class="btn btn-sm btn-warning btn-edit" data-id="<?php echo $a['id']; ?>"><i class="bi bi-pencil"></i></button>
                                                <button class="btn btn-sm btn-danger btn-delete" data-id="<?php echo $a['id']; ?>"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="bi bi-calendar-x display-4 d-block mb-2"></i>
                                            Aucune absence correspondant aux filtres.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter / Modifier -->
    <div class="modal fade" id="absenceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="absenceForm" method="POST">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="formId">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Enregistrer une absence</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Participant *</label>
                            <select class="form-select" name="participant_id" id="participant_id" required>
                                <option value="">Sélectionnez un participant</option>
                                <?php
                                $participants_list->data_seek(0);
                                while ($p = $participants_list->fetch_assoc()): ?>
                                    <option value="<?php echo $p['id']; ?>">
                                        <?php echo htmlspecialchars($p['prenom'] . ' ' . $p['nom']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="date_absence" id="date_absence" value="<?php echo date('Y-m-d'); ?>">
                            <small class="text-muted">Par défaut la date du jour.</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Heure</label>
                            <input type="time" class="form-control" name="heure" id="heure">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Motif</label>
                            <input type="text" class="form-control" name="motif" id="motif">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Observation</label>
                            <textarea class="form-control" name="observation" id="observation" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" id="saveBtn">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = new bootstrap.Modal(document.getElementById('absenceModal'));
            const form = document.getElementById('absenceForm');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const formId = document.getElementById('formId');
            const saveBtn = document.getElementById('saveBtn');

            document.getElementById('btnAddAbsence').addEventListener('click', function() {
                form.reset();
                formAction.value = 'add';
                formId.value = '';
                modalTitle.textContent = 'Enregistrer une absence';
                saveBtn.textContent = 'Enregistrer';
                document.getElementById('date_absence').value = '<?php echo date('Y-m-d'); ?>';
                modal.show();
            });

            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    fetch('get_absence.php?id=' + id)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const a = data.absence;
                                formAction.value = 'edit';
                                formId.value = a.id;
                                modalTitle.textContent = 'Modifier l\'absence';
                                saveBtn.textContent = 'Modifier';
                                document.getElementById('participant_id').value = a.participant_id;
                                document.getElementById('date_absence').value = a.date_absence;
                                document.getElementById('heure').value = a.heure ? a.heure.substr(0,5) : '';
                                document.getElementById('motif').value = a.motif;
                                document.getElementById('observation').value = a.observation;
                                modal.show();
                            } else {
                                Swal.fire('Erreur', data.message, 'error');
                            }
                        })
                        .catch(() => {
                            Swal.fire('Erreur', 'Impossible de charger les données.', 'error');
                        });
                });
            });

            document.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    Swal.fire({
                        title: 'Êtes-vous sûr ?',
                        text: "Vous allez supprimer cette absence.",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'Oui, supprimer !',
                        cancelButtonText: 'Annuler'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.innerHTML = `
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="${id}">
                            `;
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });
                });
            });

            <?php if ($message && $message_type): ?>
                Swal.fire({
                    icon: '<?php echo $message_type === 'success' ? 'success' : 'error'; ?>',
                    title: '<?php echo $message_type === 'success' ? 'Succès' : 'Erreur'; ?>',
                    text: '<?php echo addslashes($message); ?>',
                    timer: 5000,
                    showConfirmButton: true
                });
            <?php endif; ?>
        });
    </script>
</body>
</html>