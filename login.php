<?php
require_once 'includes/config.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

// ====================================================
// TRAITEMENT DU LOGIN (comparaison en clair)
// ====================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $stmt = $mysqli->prepare("SELECT id, nom, prenom, email, password, role, statut, photo FROM utilisateurs WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($user = $result->fetch_assoc()) {
            if ($user['statut'] === 'inactif') {
                $error = 'Votre compte est désactivé.';
            } elseif ($password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nom'] = $user['nom'];
                $_SESSION['prenom'] = $user['prenom'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['photo'] = $user['photo'];
                addNotification($user['id'], 'Connexion', 'Vous vous êtes connecté.');
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Mot de passe incorrect.';
            }
        } else {
            $error = 'Aucun compte trouvé avec cet email.';
        }
    }
}

// ====================================================
// TRAITEMENT DE L'INSCRIPTION (avec connexion automatique)
// ====================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $telephone = trim($_POST['telephone'] ?? '');

    $errors = [];
    if (empty($nom)) $errors[] = 'Le nom est obligatoire.';
    if (empty($prenom)) $errors[] = 'Le prénom est obligatoire.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email invalide.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
    }
    if ($password !== $password_confirm) {
        $errors[] = 'Les mots de passe ne correspondent pas.';
    }

    if (empty($errors)) {
        $check = $mysqli->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Cet email est déjà utilisé.';
        } else {
            // Stockage du mot de passe en clair (attention, non sécurisé en production)
            $stmt = $mysqli->prepare("INSERT INTO utilisateurs (nom, prenom, email, password, telephone, role, statut) VALUES (?, ?, ?, ?, ?, 'formateur', 'actif')");
            $stmt->bind_param("sssss", $nom, $prenom, $email, $password, $telephone);
            if ($stmt->execute()) {
                // Connexion automatique
                $user_id = $mysqli->insert_id;
                $_SESSION['user_id'] = $user_id;
                $_SESSION['nom'] = $nom;
                $_SESSION['prenom'] = $prenom;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = 'formateur';
                $_SESSION['photo'] = 'default-avatar.png';
                addNotification($user_id, 'Inscription', 'Vous êtes inscrit et connecté automatiquement.');
                header('Location: dashboard.php');
                exit;
            } else {
                $errors[] = 'Erreur lors de l\'inscription : ' . $stmt->error;
            }
        }
    }
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Youth Leadership - Connexion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px;
        }
        .card-auth {
            width: 100%;
            max-width: 450px;
            border-radius: 24px;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            overflow: hidden;
            transition: transform 0.3s;
        }
        .card-header {
            background: #1a2a3a;
            color: #fff;
            text-align: center;
            padding: 25px 20px 20px;
            border-bottom: none;
        }
        /* --- NOUVEAU LOGO --- */
        .card-header .logo-img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border-radius: 16px;
            background: rgba(255,255,255,0.05);
            padding: 8px;
            margin-bottom: 10px;
        }
        .card-header h3 {
            font-weight: 700;
            margin: 6px 0 2px;
            letter-spacing: 0.5px;
        }
        .card-header p {
            opacity: 0.7;
            font-size: 0.95rem;
            margin: 0;
        }
        .card-body {
            padding: 25px 30px 20px;
        }
        .nav-tabs .nav-link {
            border: none;
            font-weight: 600;
            color: #6c7a8a;
            padding: 10px 0;
            transition: 0.3s;
            background: transparent;
            font-size: 0.95rem;
        }
        .nav-tabs .nav-link.active {
            color: #1a2a3a;
            border-bottom: 3px solid #4fc3f7;
            background: transparent;
        }
        .nav-tabs .nav-link:hover { color: #1a2a3a; }
        .tab-content { padding-top: 18px; }
        .input-group-text {
            background: #f0f4f8;
            border: 1px solid #dce3ec;
            border-right: none;
            color: #4a5a6a;
            font-size: 1.1rem;
            padding: 0 14px;
        }
        .form-control {
            border-left: none;
            border-color: #dce3ec;
            padding: 10px 14px;
            font-size: 0.95rem;
            height: 48px;
        }
        .form-control:focus {
            border-color: #4fc3f7;
            box-shadow: 0 0 0 0.15rem rgba(79,195,247,0.25);
        }
        .input-group { position: relative; }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #8a9aa8;
            z-index: 10;
            font-size: 1.2rem;
            padding: 0 4px;
            cursor: pointer;
        }
        .password-toggle:hover { color: #1a2a3a; }
        .btn-primary {
            background: #1a2a3a;
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 30px;
            transition: 0.3s;
            letter-spacing: 0.3px;
        }
        .btn-primary:hover {
            background: #2c3e50;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(26,42,58,0.3);
        }
        .alert {
            border-radius: 12px;
            padding: 10px 16px;
            font-size: 0.9rem;
            margin-bottom: 12px;
        }
        .card-footer {
            background: #f8fafc;
            border-top: 1px solid #e9edf2;
            padding: 12px;
            text-align: center;
            font-size: 0.8rem;
            color: #7a8a9a;
        }
        .fade-enter {
            animation: slideUp 0.4s ease;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .input-group .form-control {
            border-radius: 0 8px 8px 0;
        }
        .input-group .input-group-text {
            border-radius: 8px 0 0 8px;
        }
        .mb-3 { margin-bottom: 14px; }
        .row .mb-2 { margin-bottom: 12px; }
    </style>
</head>
<body>
    <div class="card-auth">
        <!-- ===== EN‑TÊTE AVEC VOTRE LOGO ===== -->
        <div class="card-header">
            <img src="<?php echo SITE_URL; ?>assets/images/logo.png" 
                 alt="Youth Leadership" 
                 class="logo-img"
                 onerror="this.src='<?php echo SITE_URL; ?>assets/images/default-logo.png'">
            <h3>Youth Leadership</h3>
            <p>on Innovation</p>
        </div>
        <!-- ================================ -->
        <div class="card-body">
            <ul class="nav nav-tabs nav-fill" id="authTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login" type="button" role="tab">Connexion</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register" type="button" role="tab">Inscription</button>
                </li>
            </ul>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show mt-2"><?php echo $error; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <div class="tab-content">
                <!-- LOGIN -->
                <div class="tab-pane fade show active" id="login" role="tabpanel">
                    <form method="POST" id="loginForm" novalidate>
                        <input type="hidden" name="login" value="1">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" name="email" placeholder="exemple@email.com" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" name="password" placeholder="••••••••" required minlength="6">
                                <button type="button" class="password-toggle" onclick="togglePassword(this)"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Se connecter</button>
                    </form>
                </div>

                <!-- REGISTER -->
                <div class="tab-pane fade" id="register" role="tabpanel">
                    <form method="POST" id="registerForm" novalidate>
                        <input type="hidden" name="register" value="1">
                        <div class="row g-2">
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Nom</label>
                                <input type="text" class="form-control" name="nom" placeholder="Nom" required>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="form-label">Prénom</label>
                                <input type="text" class="form-control" name="prenom" placeholder="Prénom" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control" name="email" placeholder="exemple@email.com" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Téléphone</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-phone"></i></span>
                                <input type="tel" class="form-control" name="telephone" placeholder="+225 07 00 00 00 00">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Mot de passe</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" name="password" placeholder="6 caractères minimum" required minlength="6">
                                <button type="button" class="password-toggle" onclick="togglePassword(this)"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Confirmer</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" name="password_confirm" placeholder="Confirmer" required>
                                <button type="button" class="password-toggle" onclick="togglePassword(this)"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">S'inscrire</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="card-footer">
            &copy; <?php echo date('Y'); ?> Youth Leadership on Innovation
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        function togglePassword(btn) {
            const input = btn.closest('.input-group').querySelector('input[type="password"], input[type="text"]');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            const icon = btn.querySelector('i');
            icon.classList.toggle('bi-eye');
            icon.classList.toggle('bi-eye-slash');
        }

        // Validation inscription
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            let valid = true;
            const pwd = this.querySelector('input[name="password"]');
            const confirm = this.querySelector('input[name="password_confirm"]');
            if (pwd.value !== confirm.value) {
                confirm.classList.add('is-invalid');
                valid = false;
            } else {
                confirm.classList.remove('is-invalid');
            }
            this.querySelectorAll('[required]').forEach(input => {
                if (!input.value.trim()) {
                    input.classList.add('is-invalid');
                    valid = false;
                } else {
                    input.classList.remove('is-invalid');
                }
            });
            if (!valid) e.preventDefault();
        });

        // Reset invalid styles on input
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', function() {
                this.classList.remove('is-invalid');
            });
        });
    </script>
</body>
</html>