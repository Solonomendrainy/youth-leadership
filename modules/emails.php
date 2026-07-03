<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

error_reporting(0);
ini_set('display_errors', 0);

// Inclusion de PHPMailer (via Composer)
require '../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';
$message_type = '';

// ========================================================================
// TRAITEMENT DE L'ENVOI D'EMAIL (massif ou individuel)
// ========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_emails') {
    $selected = $_POST['participants'] ?? [];
    $sujet = trim($_POST['sujet'] ?? '');
    $message_content = trim($_POST['message'] ?? '');
    $piece_jointe = $_FILES['piece_jointe'] ?? null;
    $mode = $_POST['mode'] ?? 'mass'; // 'mass' ou 'individual'

    // Si c'est un envoi individuel, on peut avoir un seul participant passé en champ caché
    if ($mode === 'individual' && isset($_POST['single_participant'])) {
        $selected = [intval($_POST['single_participant'])];
    }

    if (empty($selected)) {
        $message = "Veuillez sélectionner au moins un participant.";
        $message_type = "danger";
    } elseif (empty($sujet) || empty($message_content)) {
        $message = "Veuillez remplir l'objet et le message.";
        $message_type = "danger";
    } else {
        $mail = new PHPMailer(true);
        try {
            // --- CONFIGURATION SMTP (à modifier selon votre hébergeur) ---
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'solonomendrainy@gmail.com';   // À remplacer
            $mail->Password   = 'wxlssgllmwvucakv';      // À remplacer
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('votre_email@gmail.com', 'Youth Leadership on Innovation');
            $mail->addReplyTo('contact@youthleadership.ci', 'Contact');

            $count = 0;
            $errors = [];
            foreach ($selected as $pid) {
                $p = $mysqli->query("SELECT email, nom, prenom FROM participants WHERE id = $pid")->fetch_assoc();
                if ($p) {
                    $mail->clearAddresses();
                    $mail->addAddress($p['email'], $p['prenom'] . ' ' . $p['nom']);
                    $mail->Subject = $sujet;
                    $mail->Body    = nl2br($message_content);
                    $mail->AltBody = strip_tags($message_content);

                    if ($piece_jointe && $piece_jointe['error'] === UPLOAD_ERR_OK) {
                        $mail->addAttachment($piece_jointe['tmp_name'], $piece_jointe['name']);
                    }

                    if ($mail->send()) {
                        $count++;
                        // Enregistrer dans l'historique
                        $stmt = $mysqli->prepare("INSERT INTO emails_envoyes (participant_id, sujet, message, piece_jointe, statut) VALUES (?, ?, ?, ?, 'envoye')");
                        $piece_name = $piece_jointe ? $piece_jointe['name'] : '';
                        $stmt->bind_param("isss", $pid, $sujet, $message_content, $piece_name);
                        $stmt->execute();
                    } else {
                        $errors[] = "Erreur pour {$p['email']} : " . $mail->ErrorInfo;
                    }
                }
            }

            if ($count > 0) {
                $message = "Email envoyé avec succès à $count participant(s).";
                $message_type = "success";
                addNotification($_SESSION['user_id'], "Emails envoyés", "Envoi de '$sujet' à $count participants.");
            } else {
                $message = "Aucun email envoyé. Erreurs : " . implode(', ', $errors);
                $message_type = "danger";
            }
        } catch (Exception $e) {
            $message = "Erreur SMTP : " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// ========================================================================
// RÉCUPÉRATION DES PARTICIPANTS (avec recherche)
// ========================================================================
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
if (!empty($search)) {
    $search = $mysqli->real_escape_string($search);
    $where = "WHERE nom LIKE '%$search%' OR prenom LIKE '%$search%' OR email LIKE '%$search%' AND statut = 'actif'";
} else {
    $where = "WHERE statut = 'actif'";
}

$count_result = $mysqli->query("SELECT COUNT(*) as total FROM participants $where");
$total = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

$query = "SELECT * FROM participants $where ORDER BY nom ASC LIMIT $limit OFFSET $offset";
$participants = $mysqli->query($query);

// Récupération des messages flash
$flash = getFlash();
if ($flash) {
    $message = $flash['message'] ?? '';
    $message_type = $flash['type'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Envoi d'emails - Youth Leadership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .participant-photo { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; }
        .actions-cell { white-space: nowrap; min-width: 100px; }
        .email-modal .modal-dialog { max-width: 600px; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content">
        <?php include '../includes/navbar.php'; ?>

        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-envelope-fill me-2"></i>Envoi d'emails</h2>
                <div>
                    <!-- Bouton pour envoyer aux participants sélectionnés -->
                    <button class="btn btn-primary" id="btnSendSelected">
                        <i class="bi bi-send me-2"></i>Envoyer aux sélectionnés
                    </button>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Barre de recherche -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher un participant..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary me-2"><i class="bi bi-search"></i> Rechercher</button>
                            <a href="emails.php" class="btn btn-secondary"><i class="bi bi-arrow-clockwise"></i> Réinitialiser</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tableau des participants -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="participantsTable">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">
                                        <input class="form-check-input" type="checkbox" id="selectAll" onchange="toggleAll()">
                                    </th>
                                    <th>Photo</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Email</th>
                                    <th>Organisation</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($participants->num_rows > 0): ?>
                                    <?php while ($p = $participants->fetch_assoc()):
                                        $photo_file = '../uploads/' . $p['photo'];
                                        $display_photo = (file_exists($photo_file) && $p['photo'] != 'default-avatar.png') ? $p['photo'] : 'default-avatar.png';
                                    ?>
                                        <tr data-id="<?php echo $p['id']; ?>">
                                            <td>
                                                <input class="form-check-input participant-checkbox" type="checkbox" name="participant_ids[]" value="<?php echo $p['id']; ?>">
                                            </td>
                                            <td>
                                                <img src="../uploads/<?php echo htmlspecialchars($display_photo); ?>" alt="Photo" class="participant-photo">
                                            </td>
                                            <td><?php echo htmlspecialchars($p['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['prenom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['email']); ?></td>
                                            <td><?php echo htmlspecialchars($p['organisation']); ?></td>
                                            <td class="actions-cell">
                                                <button class="btn btn-sm btn-success btn-send-individual" 
                                                        data-id="<?php echo $p['id']; ?>" 
                                                        data-name="<?php echo htmlspecialchars($p['prenom'] . ' ' . $p['nom']); ?>"
                                                        data-email="<?php echo htmlspecialchars($p['email']); ?>">
                                                    <i class="bi bi-envelope"></i> Envoyer
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="7" class="text-center text-muted py-4">Aucun participant trouvé</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($total_pages > 1): ?>
                    <div class="card-footer">
                        <nav>
                            <ul class="pagination mb-0">
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============================================================= -->
    <!-- MODAL DE COMPOSITION D'EMAIL -->
    <!-- ============================================================= -->
    <div class="modal fade email-modal" id="emailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="emailForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="send_emails">
                    <input type="hidden" name="mode" id="emailMode" value="mass">
                    <input type="hidden" name="single_participant" id="singleParticipant" value="">
                    <div class="modal-header">
                        <h5 class="modal-title" id="emailModalTitle">Envoyer un email</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Destinataires</label>
                            <div id="recipientsList" class="p-2 border rounded bg-light" style="max-height:100px; overflow-y:auto;">
                                <!-- Rempli par JavaScript -->
                            </div>
                            <input type="hidden" name="participants" id="hiddenParticipants" value="">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Objet</label>
                            <input type="text" class="form-control" name="sujet" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="message" rows="5" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pièce jointe</label>
                            <input type="file" class="form-control" name="piece_jointe">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-send me-2"></i>Envoyer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const emailModal = new bootstrap.Modal(document.getElementById('emailModal'));
            const emailForm = document.getElementById('emailForm');
            const recipientsList = document.getElementById('recipientsList');
            const hiddenParticipants = document.getElementById('hiddenParticipants');
            const emailMode = document.getElementById('emailMode');
            const singleParticipant = document.getElementById('singleParticipant');
            const modalTitle = document.getElementById('emailModalTitle');

            // =============================================================
            // GESTION DES CASES À COCHER
            // =============================================================
            function toggleAll() {
                const selectAll = document.getElementById('selectAll');
                const checkboxes = document.querySelectorAll('.participant-checkbox');
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
            }

            // Mettre à jour le "Tout sélectionner" quand une case change
            document.querySelectorAll('.participant-checkbox').forEach(cb => {
                cb.addEventListener('change', function() {
                    const allChecked = document.querySelectorAll('.participant-checkbox:checked').length === document.querySelectorAll('.participant-checkbox').length;
                    document.getElementById('selectAll').checked = allChecked;
                });
            });

            // =============================================================
            // BOUTON "ENVOYER AUX SÉLECTIONNÉS"
            // =============================================================
            document.getElementById('btnSendSelected').addEventListener('click', function() {
                const checked = document.querySelectorAll('.participant-checkbox:checked');
                if (checked.length === 0) {
                    Swal.fire('Information', 'Veuillez sélectionner au moins un participant.', 'info');
                    return;
                }
                // Remplir la liste des destinataires
                let names = [];
                let ids = [];
                checked.forEach(cb => {
                    const row = cb.closest('tr');
                    const name = row.querySelector('td:nth-child(3)').innerText + ' ' + row.querySelector('td:nth-child(4)').innerText;
                    names.push(name);
                    ids.push(cb.value);
                });
                recipientsList.innerHTML = names.map(n => '<div>' + n + '</div>').join('');
                hiddenParticipants.value = ids.join(',');
                emailMode.value = 'mass';
                singleParticipant.value = '';
                modalTitle.textContent = 'Envoyer un email à ' + checked.length + ' participant(s)';
                emailModal.show();
            });

            // =============================================================
            // BOUTON "ENVOYER" INDIVIDUEL
            // =============================================================
            document.querySelectorAll('.btn-send-individual').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name;
                    const email = this.dataset.email;
                    recipientsList.innerHTML = '<div>' + name + ' (' + email + ')</div>';
                    hiddenParticipants.value = id;
                    emailMode.value = 'individual';
                    singleParticipant.value = id;
                    modalTitle.textContent = 'Envoyer un email à ' + name;
                    emailModal.show();
                });
            });

            // =============================================================
            // SWEETALERT pour les messages flash
            // =============================================================
            <?php if ($message && $message_type): ?>
                Swal.fire({
                    icon: '<?php echo $message_type === 'success' ? 'success' : 'error'; ?>',
                    title: '<?php echo $message_type === 'success' ? 'Succès' : 'Erreur'; ?>',
                    text: '<?php echo addslashes($message); ?>',
                    timer: 5000,
                    showConfirmButton: true
                });
            <?php endif; ?>

            // =============================================================
            // RÉINITIALISATION DU FORMULAIRE À LA FERMETURE
            // =============================================================
            document.getElementById('emailModal').addEventListener('hidden.bs.modal', function() {
                emailForm.reset();
                recipientsList.innerHTML = '';
                hiddenParticipants.value = '';
            });
        });
    </script>
</body>
</html>