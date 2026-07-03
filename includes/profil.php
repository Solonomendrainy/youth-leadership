<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Récupérer les infos actuelles
$stmt = $mysqli->prepare("SELECT id, nom, prenom, email, telephone, photo, role FROM utilisateurs WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $photo = $user['photo']; // garder l'ancienne par défaut

    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est obligatoire.";
    if (empty($prenom)) $errors[] = "Le prénom est obligatoire.";

    // Gestion de la photo
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($_FILES['photo']['type'], $allowed)) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $new_photo = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $target = '../uploads/' . $new_photo;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $target)) {
                // Supprimer l'ancienne photo si ce n'est pas la photo par défaut
                if ($photo !== 'default-avatar.png' && file_exists('../uploads/' . $photo)) {
                    unlink('../uploads/' . $photo);
                }
                $photo = $new_photo;
            } else {
                $errors[] = "Erreur lors du téléchargement de la photo.";
            }
        } else {
            $errors[] = "Format de photo non supporté (JPEG, PNG, GIF).";
        }
    }

    if (empty($errors)) {
        $stmt = $mysqli->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, telephone = ?, photo = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $nom, $prenom, $telephone, $photo, $user_id);
        if ($stmt->execute()) {
            // Mettre à jour la session
            $_SESSION['nom'] = $nom;
            $_SESSION['prenom'] = $prenom;
            $_SESSION['photo'] = $photo;
            // Recharger les données
            $user['nom'] = $nom;
            $user['prenom'] = $prenom;
            $user['telephone'] = $telephone;
            $user['photo'] = $photo;
            $message = "Profil mis à jour avec succès !";
            $message_type = "success";
            addNotification($user_id, "Profil modifié", "Vous avez mis à jour votre profil.");
        } else {
            $message = "Erreur lors de la mise à jour : " . $stmt->error;
            $message_type = "danger";
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = "danger";
    }
}

// Vérifier si la photo existe physiquement
$photo_file = '../uploads/' . $user['photo'];
$display_photo = (file_exists($photo_file) && $user['photo'] != 'default-avatar.png') ? $user['photo'] : 'default-avatar.png';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - Youth Leadership</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .profile-photo {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #ddd;
            transition: 0.3s;
        }
        .profile-photo:hover {
            border-color: #3498db;
        }
        .form-control:disabled {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content">
        <?php include '../includes/navbar.php'; ?>
        <div class="container-fluid p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-person-circle me-2"></i>Mon profil</h2>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-6 mx-auto">
                    <div class="card">
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="update_profile" value="1">
                                <div class="text-center mb-4">
                                    <img src="../uploads/<?php echo htmlspecialchars($display_photo); ?>" alt="Photo de profil" class="profile-photo" id="profileImagePreview">
                                    <div class="mt-2">
                                        <label for="profilePhoto" class="btn btn-outline-primary btn-sm">
                                            <i class="bi bi-camera me-1"></i>Changer la photo
                                        </label>
                                        <input type="file" class="d-none" id="profilePhoto" name="photo" accept="image/*">
                                    </div>
                                    <small class="text-muted d-block">Formats acceptés : JPG, PNG, GIF</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Email (non modifiable)</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" class="form-control" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" class="form-control" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Téléphone</label>
                                    <input type="tel" class="form-control" name="telephone" value="<?php echo htmlspecialchars($user['telephone'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Rôle</label>
                                    <input type="text" class="form-control" value="<?php echo ucfirst($user['role'] ?? 'formateur'); ?>" disabled>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-save me-2"></i>Enregistrer les modifications
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Prévisualisation de la photo
        document.getElementById('profilePhoto').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('profileImagePreview').src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Messages flash via SweetAlert
        <?php if ($message && $message_type): ?>
            Swal.fire({
                icon: '<?php echo $message_type === 'success' ? 'success' : 'error'; ?>',
                title: '<?php echo $message_type === 'success' ? 'Succès' : 'Erreur'; ?>',
                text: '<?php echo addslashes($message); ?>',
                timer: 4000,
                showConfirmButton: true
            });
        <?php endif; ?>
    </script>
</body>
</html>