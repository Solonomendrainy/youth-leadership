<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

$message = '';
$message_type = '';

// Récupérer les participants actifs (avec la photo)
$participants = $mysqli->query("SELECT id, nom, prenom, email, photo FROM participants WHERE statut = 'actif' ORDER BY nom");

// Récupérer la liste des formateurs
$formateurs = $mysqli->query("SELECT id, nom, prenom FROM formateurs ORDER BY nom");

$flash = getFlash();
if ($flash) {
    $message = $flash['message'] ?? '';
    $message_type = $flash['type'] ?? '';
}

// Fonction pour afficher la photo (identique aux autres modules)
function getParticipantPhoto($photo) {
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
    <title>Certificats - Youth Leadership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .btn-generate { background: #f39c12; color: white; }
        .btn-generate:hover { background: #e67e22; color: white; }
        .avatar-mini { width: 40px; height: 40px; object-fit: cover; border-radius: 50%; border: 2px solid #eee; }
        .table td { vertical-align: middle; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-award-fill me-2"></i>Génération de certificats</h2>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Profil</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Email</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($participants->num_rows > 0): ?>
                                    <?php while ($p = $participants->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <img src="<?php echo getParticipantPhoto($p['photo']); ?>" 
                                                     alt="Photo" class="avatar-mini">
                                            </td>
                                            <td><?php echo htmlspecialchars($p['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['prenom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['email']); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-generate btn-generate-cert" 
                                                        data-id="<?php echo $p['id']; ?>" 
                                                        data-name="<?php echo htmlspecialchars($p['prenom'] . ' ' . $p['nom']); ?>">
                                                    <i class="bi bi-file-pdf"></i> Générer
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">Aucun participant actif</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de génération -->
    <div class="modal fade" id="generateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="generer_certificat.php">
                    <input type="hidden" name="participant_id" id="modal_participant_id">
                    <div class="modal-header">
                        <h5 class="modal-title">Générer un certificat</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Participant</label>
                            <input type="text" class="form-control" id="modal_participant_name" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Formateur *</label>
                            <select class="form-select" name="formateur_id" required>
                                <option value="">Sélectionnez un formateur</option>
                                <?php
                                $formateurs->data_seek(0);
                                while ($f = $formateurs->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $f['id']; ?>">
                                        <?php echo htmlspecialchars($f['prenom'] . ' ' . $f['nom']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Responsable (signataire) *</label>
                            <input type="text" class="form-control" name="responsable_nom" placeholder="Nom du responsable" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-file-pdf me-2"></i>Générer et télécharger
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = new bootstrap.Modal(document.getElementById('generateModal'));
            const modalParticipantId = document.getElementById('modal_participant_id');
            const modalParticipantName = document.getElementById('modal_participant_name');

            document.querySelectorAll('.btn-generate-cert').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name;
                    modalParticipantId.value = id;
                    modalParticipantName.value = name;
                    modal.show();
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