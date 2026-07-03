<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

// Activation temporaire des erreurs pour déboguer
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $domaine_expertise = trim($_POST['domaine_expertise'] ?? '');
        $biographie = trim($_POST['biographie'] ?? '');
        
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $errors = [];
        
        // Validation
        if (empty($nom)) $errors[] = "Le nom est obligatoire.";
        if (empty($prenom)) $errors[] = "Le prénom est obligatoire.";
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'email est invalide.";
        }
        
        // Vérification doublon email
        $check = $mysqli->prepare("SELECT id FROM formateurs WHERE email = ?" . ($action === 'edit' ? " AND id != ?" : ""));
        if ($action === 'edit') {
            $check->bind_param("si", $email, $id);
        } else {
            $check->bind_param("s", $email);
        }
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = "Cet email est déjà utilisé par un autre formateur.";
        }
        
        // Gestion de la photo
        $photo = 'default-avatar.png';
        if ($action === 'edit') {
            $stmt = $mysqli->prepare("SELECT photo FROM formateurs WHERE id = ?");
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
                $new_photo = 'formateur_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $new_photo)) {
                    $photo = $new_photo;
                } else {
                    $errors[] = "Erreur lors du téléchargement de la photo.";
                }
            } else {
                $errors[] = "Format de photo non supporté (JPEG, PNG, GIF autorisés).";
            }
        }
        
        if (empty($errors)) {
            if ($action === 'add') {
                $stmt = $mysqli->prepare("
                    INSERT INTO formateurs (photo, nom, prenom, telephone, email, domaine_expertise, biographie) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                if (!$stmt) {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur de préparation SQL : ' . $mysqli->error];
                    header('Location: formateurs.php');
                    exit;
                }
                $stmt->bind_param("sssssss", $photo, $nom, $prenom, $telephone, $email, $domaine_expertise, $biographie);
                if ($stmt->execute()) {
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Formateur ajouté avec succès !'];
                    addNotification($_SESSION['user_id'], "Nouveau formateur", "Le formateur $prenom $nom a été ajouté.");
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur lors de l\'ajout : ' . $stmt->error];
                }
            } else { // edit
                $stmt = $mysqli->prepare("
                    UPDATE formateurs SET 
                        photo = ?, nom = ?, prenom = ?, telephone = ?, 
                        email = ?, domaine_expertise = ?, biographie = ? 
                    WHERE id = ?
                ");
                if (!$stmt) {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur de préparation SQL : ' . $mysqli->error];
                    header('Location: formateurs.php');
                    exit;
                }
                $types = str_repeat('s', 7) . 'i'; // 7 chaînes + 1 entier
                $stmt->bind_param($types, $photo, $nom, $prenom, $telephone, $email, $domaine_expertise, $biographie, $id);
                if ($stmt->execute()) {
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Formateur modifié avec succès !'];
                    addNotification($_SESSION['user_id'], "Formateur modifié", "Le formateur $prenom $nom a été modifié.");
                } else {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur lors de la modification : ' . $stmt->error];
                }
            }
            header('Location: formateurs.php');
            exit;
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => implode('<br>', $errors)];
            header('Location: formateurs.php');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $mysqli->prepare("SELECT nom, prenom FROM formateurs WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $formateur = $stmt->get_result()->fetch_assoc();
        $stmt = $mysqli->prepare("DELETE FROM formateurs WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Formateur supprimé avec succès !'];
            if ($formateur) {
                addNotification($_SESSION['user_id'], "Formateur supprimé", "Le formateur {$formateur['prenom']} {$formateur['nom']} a été supprimé.");
            }
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Erreur lors de la suppression.'];
        }
        header('Location: formateurs.php');
        exit;
    }
}

// Récupération des formateurs
$search = $_GET['search'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
if (!empty($search)) {
    $search = $mysqli->real_escape_string($search);
    $where = "WHERE nom LIKE '%$search%' OR prenom LIKE '%$search%' OR email LIKE '%$search%' OR domaine_expertise LIKE '%$search%'";
}

$count_result = $mysqli->query("SELECT COUNT(*) as total FROM formateurs $where");
$total = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

$query = "SELECT * FROM formateurs $where ORDER BY date_ajout DESC LIMIT $limit OFFSET $offset";
$formateurs = $mysqli->query($query);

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
    <title>Formateurs - Youth Leadership</title>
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
        .card-formateur {
            transition: transform 0.3s ease;
        }
        .card-formateur:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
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
                <h2><i class="bi bi-person-badge-fill me-2"></i>Formateurs</h2>
                <button class="btn btn-success" id="btnAddFormateur">
                    <i class="bi bi-plus-circle me-2"></i>Ajouter un formateur
                </button>
            </div>
            
            <!-- Barre de recherche -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3" id="searchForm">
                        <div class="col-md-8">
                            <input type="text" class="form-control" name="search" placeholder="Rechercher un formateur..." value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bi bi-search"></i> Rechercher
                            </button>
                            <a href="formateurs.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-clockwise"></i> Réinitialiser
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Liste des formateurs -->
            <div class="row">
                <?php if ($formateurs->num_rows > 0): ?>
                    <?php while ($f = $formateurs->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card card-formateur h-100">
                                <div class="card-body text-center">
                                    <img src="../uploads/<?php echo htmlspecialchars($f['photo']); ?>" 
                                         alt="Photo" class="rounded-circle mb-3" width="100" height="100">
                                    <h5><?php echo htmlspecialchars($f['prenom'] . ' ' . $f['nom']); ?></h5>
                                    <p class="text-muted"><?php echo htmlspecialchars($f['domaine_expertise']); ?></p>
                                    <p><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($f['email']); ?></p>
                                    <p><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($f['telephone']); ?></p>
                                    <div class="actions-cell">
                                        <button class="btn btn-sm btn-info btn-view" data-id="<?php echo $f['id']; ?>" title="Voir">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning btn-edit" data-id="<?php echo $f['id']; ?>" title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger btn-delete" data-id="<?php echo $f['id']; ?>" data-name="<?php echo htmlspecialchars($f['prenom'] . ' ' . $f['nom']); ?>" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-muted py-5">
                        <i class="bi bi-person-x display-1 d-block mb-3"></i>
                        <h4>Aucun formateur trouvé</h4>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Ajouter / Modifier -->
    <div class="modal fade" id="formateurModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="formateurForm" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="formId">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Ajouter un formateur</h5>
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
                                    <label class="form-label">Téléphone</label>
                                    <input type="text" class="form-control" name="telephone" id="telephone">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" id="email" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Domaine d'expertise</label>
                                    <input type="text" class="form-control" name="domaine_expertise" id="domaine_expertise">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Biographie</label>
                                    <textarea class="form-control" name="biographie" id="biographie" rows="4"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success" id="saveBtn">Enregistrer</button>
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
                    <h5 class="modal-title">Détails du formateur</h5>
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
            const modal = new bootstrap.Modal(document.getElementById('formateurModal'));
            const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
            const form = document.getElementById('formateurForm');
            const modalTitle = document.getElementById('modalTitle');
            const formAction = document.getElementById('formAction');
            const formId = document.getElementById('formId');
            const saveBtn = document.getElementById('saveBtn');
            const currentPhoto = document.getElementById('currentPhoto');

            document.getElementById('btnAddFormateur').addEventListener('click', function() {
                form.reset();
                formAction.value = 'add';
                formId.value = '';
                modalTitle.textContent = 'Ajouter un formateur';
                saveBtn.textContent = 'Ajouter';
                currentPhoto.innerHTML = '';
                document.getElementById('photoInput').value = '';
                modal.show();
            });

            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = this.dataset.id;
                    fetch('get_formateur.php?id=' + id)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const f = data.formateur;
                                formAction.value = 'edit';
                                formId.value = f.id;
                                modalTitle.textContent = 'Modifier le formateur';
                                saveBtn.textContent = 'Modifier';
                                document.getElementById('nom').value = f.nom;
                                document.getElementById('prenom').value = f.prenom;
                                document.getElementById('telephone').value = f.telephone;
                                document.getElementById('email').value = f.email;
                                document.getElementById('domaine_expertise').value = f.domaine_expertise;
                                document.getElementById('biographie').value = f.biographie;
                                if (f.photo && f.photo !== 'default-avatar.png') {
                                    currentPhoto.innerHTML = '<img src="../uploads/' + f.photo + '" width="100" class="img-thumbnail"><br><small>Photo actuelle</small>';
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
                    fetch('view_formateur.php?id=' + id)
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
                        text: "Vous allez supprimer le formateur " + name,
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