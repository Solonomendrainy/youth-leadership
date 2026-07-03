<?php
if (!isset($mysqli)) {
    require_once __DIR__ . '/config.php';
}
$user_id = $_SESSION['user_id'] ?? null;
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
    <div class="container-fluid">
        <!-- Bouton toggle sidebar pour mobile -->
        <button class="btn btn-outline-secondary d-lg-none" type="button" onclick="document.getElementById('sidebar').classList.toggle('show')">
            <i class="bi bi-list"></i>
        </button>

        <!-- Texte du logo -->
        <div class="navbar-brand ms-2 ms-lg-0" style="font-weight: bold; font-size: 1.2rem; letter-spacing: 1px;">
            <span style="color: #2ecc71;">YOUTH</span>
            <span style="color: #8e44ad;">LEADERSHIP</span>
            <span style="color: #f39c12;">ON INNOVATION</span>
        </div>

        <!-- Profil à droite -->
        <div class="ms-auto d-flex align-items-center">
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                    <img src="<?php echo SITE_URL; ?>uploads/<?php echo $_SESSION['photo'] ?? 'default-avatar.png'; ?>" 
                         alt="Avatar" class="rounded-circle" width="40" height="40" style="object-fit:cover;">
                    <span class="ms-2 d-none d-sm-inline"><?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item text-muted"><i class="bi bi-person-circle me-2"></i><?php echo htmlspecialchars($_SESSION['email']); ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>includes/profil.php">
                            <i class="bi bi-person me-2"></i>Mon profil
                        </a>
                    </li>
                    <li><a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>