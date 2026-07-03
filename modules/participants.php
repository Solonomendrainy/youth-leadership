<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

// Activation temporaire des erreurs pour déboguer (à désactiver après)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $sexe = $_POST['sexe'] ?? 'M';
        $date_naissance = !empty($_POST['date_naissance']) ? $_POST['date_naissance'] : null;
        $adresse = trim($_POST['adresse'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $organisation = trim($_POST['organisation'] ?? '');
        $fonction = trim($_POST['fonction'] ?? '');
        $region = trim($_POST['region'] ?? '');
        $statut = $_POST['statut'] ?? 'actif';
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $errors = [];
        
        // Validation
        if (empty($nom)) $errors[] = "Le nom est obligatoire.";
        if (empty($prenom)) $errors[] = "Le prénom est obligatoire.";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'email est invalide.";
        }
        
        // Vérification doublon email
        $check = $mysqli->prepare("SELECT id FROM participants WHERE email = ?" . ($action === 'edit' ? " AND id != ?" : ""));
        if ($action === 'edit') {
            $check->bind_param("si", $email, $id);
        } else {
            $check->bind_param("s", $email);
        }
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = "Cet email est déjà utilisé par un autre participant.";
        }
        
        // Gestion de la photo
        $photo = 'default-avatar.png';
        if ($action === 'edit') {
            $stmt = $mysqli->prepare("SELECT photo FROM participants WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $photo = $row['photo'];
            }
        }
        
        // Vérification du dossier uploads
        $upload_dir = '../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg', 'image/png', 'image/gif'];
            if (in_array($_FILES['photo']['type'], $allowed)) {
                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $new_photo = 'participant_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $new_photo)) {
                    $photo = $new_photo;
                } else {
                    $errors[] = "Erreur lors du téléchargement de la photo (move_uploaded_file a échoué).";
                }
            } else {
                $errors[] = "Format de photo non supporté (JPEG, PNG, GIF autorisés).";
            }
        }
        
        if (empty($errors)) {
            if ($action === 'add') {
                $stmt = $mysqli->prepare("
                    INSERT INTO participants (photo, nom, prenom, sexe, date_naissance, adresse, telephone, email, organisation, fonction, region, statut) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                if (!$stmt) {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur de préparation SQL : ' . $mysqli->error];
                    header('Location: participants.php');
                    exit;
                }
                $stmt->bind_param("ssssssssssss", $photo, $nom, $prenom, $sexe, $date_naissance, $adresse, $telephone, $email, $organisation, $fonction, $region, $statut);
                if ($stmt->execute()) {
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Participant ajouté avec succès !'];
                    addNotification($_SESSION['user_id'], "Nouveau participant", "Le participant $prenom $nom a été ajouté.");
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur lors de l\'ajout : ' . $stmt->error];
                }
            } else { // edit
                $stmt = $mysqli->prepare("
                    UPDATE participants SET 
                        photo = ?, nom = ?, prenom = ?, sexe = ?, date_naissance = ?, 
                        adresse = ?, telephone = ?, email = ?, organisation = ?, 
                        fonction = ?, region = ?, statut = ? 
                    WHERE id = ?
                ");
                if (!$stmt) {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur de préparation SQL : ' . $mysqli->error];
                    header('Location: participants.php');
                    exit;
                }
                $types = str_repeat('s', 12) . 'i';
                $stmt->bind_param($types, $photo, $nom, $prenom, $sexe, $date_naissance, $adresse, $telephone, $email, $organisation, $fonction, $region, $statut, $id);
                if ($stmt->execute()) {
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Participant modifié avec succès !'];
                    addNotification($_SESSION['user_id'], "Participant modifié", "Le participant $prenom $nom a été modifié.");
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur lors de la modification : ' . $stmt->error];
                }
            }
            header('Location: participants.php');
            exit;
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => implode('<br>', $errors)];
            header('Location: participants.php');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $mysqli->prepare("SELECT nom, prenom FROM participants WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $participant = $stmt->get_result()->fetch_assoc();
        $stmt = $mysqli->prepare("DELETE FROM participants WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Participant supprimé avec succès !'];
            if ($participant) {
                addNotification($_SESSION['user_id'], "Participant supprimé", "Le participant {$participant['prenom']} {$participant['nom']} a été supprimé.");
            }
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression.'];
        }
        header('Location: participants.php');
        exit;
    }
}

// Récupération des participants
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
if (!empty($search)) {
    $search = $mysqli->real_escape_string($search);
    $where = "WHERE nom LIKE '%$search%' OR prenom LIKE '%$search%' OR email LIKE '%$search%' OR organisation LIKE '%$search%'";
}

$count_result = $mysqli->query("SELECT COUNT(*) as total FROM participants $where");
$total = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

$query = "SELECT * FROM participants $where ORDER BY date_inscription DESC LIMIT $limit OFFSET $offset";
$participants = $mysqli->query($query);
$all_participants = $mysqli->query("SELECT id, nom, prenom FROM participants WHERE statut = 'actif' ORDER BY nom");

// Récupération du flash
$flash = getFlash();
$message = $flash['message'] ?? '';
$message_type = $flash['type'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participants - Youth Leadership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .actions-cell {
            white-space: nowrap;
            min-width: 130px;
        }
        .table th, .table td {
            vertical-align: middle;
        }
        .participant-photo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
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
                <h2><i class="bi bi-people-fill me-2"></i>Participants</h2>
                <button class="btn btn-primary" id="btnAddParticipant">
                    <i class="bi bi-plus-circle me-2"></i>Ajouter un participant
                </button>
            </div>
            
            <!-- Barre de recherche -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3" id="searchForm">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher un participant..." value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                            <a href="participants.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise"></i> Réinitialiser
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Liste des participants -->
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0" id="participantsTable">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Email</th>
                                    <th>Organisation</th>
                                    <th>Statut</th>
                                    <th>Date d'inscription</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($participants->num_rows > 0): ?>
                                    <?php while ($p = $participants->fetch_assoc()): 
                                        // Vérifier si la photo existe physiquement
                                        $photo_file = '../uploads/' . $p['photo'];
                                        if ($p['photo'] != 'default-avatar.png' && file_exists($photo_file)) {
                                            $display_photo = $p['photo'];
                                        } else {
                                            $display_photo = 'default-avatar.png';
                                        }
                                    ?>
                                        <tr data-id="<?php echo $p['id']; ?>">
                                            <td>
                                                <img src="../uploads/<?php echo htmlspecialchars($display_photo); ?>" 
                                                     alt="Photo" class="participant-photo">
                                            </td>
                                            <td><?php echo htmlspecialchars($p['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['prenom']); ?></td>
                                            <td><?php echo htmlspecialchars($p['email']); ?></td>
                                            <td><?php echo htmlspecialchars($p['organisation']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $p['statut'] === 'actif' ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo ucfirst($p['statut']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($p['date_inscription'])); ?></td>
                                            <td class="actions-cell">
                                                <button class="btn btn-sm btn-info btn-view" data-id="<?php echo $p['id']; ?>" title="Voir">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-warning btn-edit" data-id="<?php echo $p['id']; ?>" title="Modifier">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger btn-delete" data-id="<?php echo $p['id']; ?>" data-name="<?php echo htmlspecialchars($p['prenom'] . ' ' . $p['nom']); ?>" title="Supprimer">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                            Aucun participant trouvé
                                        </td>
                                    </tr>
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
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Ajouter / Modifier -->
    <div class="modal fade" id="participantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="participantForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="formId">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Ajouter un participant</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Photo</label>
                                    <input type="file" class="form-control" name="photo" accept="image/*" id="photoInput">
                                    <div id="currentPhoto" class="mt-2"></div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" class="form-control" name="nom" id="nom" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" class="form-control" name="prenom" id="prenom" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Sexe</label>
                                    <select class="form-control" name="sexe" id="sexe">
                                        <option value="M">Masculin</option>
                                        <option value="F">Féminin</option>
                                        <option value="Autre">Autre</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date de naissance</label>
                                    <input type="date" class="form-control" name="date_naissance" id="date_naissance">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" id="email" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" name="telephone" id="telephone">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Organisation</label>
                                    <input type="text" class="form-control" name="organisation" id="organisation">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Fonction</label>
                                    <input type="text" class="form-control" name="fonction" id="fonction">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Région</label>
                                    <input type="text" class="form-control" name="region" id="region">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Adresse</label>
                                    <textarea class="form-control" name="adresse" id="adresse" rows="2"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Statut</label>
                                    <select class="form-control" name="statut" id="statut">
                                        <option value="actif">Actif</option>
                                        <option value="inactif">Inactif</option>
                                    </select>
                                </div>
                            </div>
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

    <!-- Modal Visualisation -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails du participant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewContent"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = new bootstrap.Modal(document.getElementById('participantModal'));
            const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
            const form = document.getElementById('participantForm');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const formId = document.getElementById('formId');
            const saveBtn = document.getElementById('saveBtn');
            const currentPhoto = document.getElementById('currentPhoto');

            document.getElementById('btnAddParticipant').addEventListener('click', function() {
                form.reset();
                formAction.value = 'add';
                formId.value = '';
                modalTitle.textContent = 'Ajouter un participant';
                saveBtn.textContent = 'Ajouter';
                currentPhoto.innerHTML = '';
                document.getElementById('photoInput').value = '';
                modal.show();
            });

            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    fetch('get_participant.php?id=' + id)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const p = data.participant;
                                formAction.value = 'edit';
                                formId.value = p.id;
                                modalTitle.textContent = 'Modifier le participant';
                                saveBtn.textContent = 'Modifier';
                                document.getElementById('nom').value = p.nom;
                                document.getElementById('prenom').value = p.prenom;
                                document.getElementById('sexe').value = p.sexe;
                                document.getElementById('date_naissance').value = p.date_naissance;
                                document.getElementById('email').value = p.email;
                                document.getElementById('telephone').value = p.telephone;
                                document.getElementById('organisation').value = p.organisation;
                                document.getElementById('fonction').value = p.fonction;
                                document.getElementById('region').value = p.region;
                                document.getElementById('adresse').value = p.adresse;
                                document.getElementById('statut').value = p.statut;
                                if (p.photo && p.photo !== 'default-avatar.png') {
                                    currentPhoto.innerHTML = '<img src="../uploads/' + p.photo + '" width="100" class="img-thumbnail"><br><small>Photo actuelle</small>';
                                } else {
                                    currentPhoto.innerHTML = '<span class="text-muted">Aucune photo</span>';
                                }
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

            document.querySelectorAll('.btn-view').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    fetch('view_participant.php?id=' + id)
                        .then(response => response.text())
                        .then(html => {
                            document.getElementById('viewContent').innerHTML = html;
                            viewModal.show();
                        })
                        .catch(() => {
                            Swal.fire('Erreur', 'Impossible de charger les détails.', 'error');
                        });
                });
            });

            document.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name;
                    Swal.fire({
                        title: 'Êtes-vous sûr ?',
                        text: "Vous allez supprimer le participant " + name,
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