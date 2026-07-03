<?php
if (!defined('SITE_URL')) {
    require_once __DIR__ . '/config.php';
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="sidebar" id="sidebar">
    <!-- Logo réduit et centré -->
    <div class="sidebar-brand" style="padding: 8px 0 4px 0; text-align:center;">
        <a href="<?php echo SITE_URL; ?>dashboard.php" style="text-decoration:none;">
            <img src="<?php echo SITE_URL; ?>assets/images/logo.png" 
                 alt="Youth Leadership" 
                 style="max-width:100px; height:auto; display:inline-block;">
        </a>
    </div>

    <!-- Menu sans séparateurs -->
    <ul class="nav flex-column" style="padding-top:4px;">
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" 
               href="<?php echo SITE_URL; ?>dashboard.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-speedometer2"></i>
                <span>Tableau de bord</span>
            </a>
        </li>
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link <?php echo strpos($current_page, 'participants') !== false ? 'active' : ''; ?>" 
               href="<?php echo SITE_URL; ?>modules/participants.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-people-fill"></i>
                <span>Participants</span>
            </a>
        </li>
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link <?php echo strpos($current_page, 'formateurs') !== false ? 'active' : ''; ?>" 
               href="<?php echo SITE_URL; ?>modules/formateurs.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-person-badge-fill"></i>
                <span>Formateurs</span>
            </a>
        </li>
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link <?php echo strpos($current_page, 'absences') !== false ? 'active' : ''; ?>" 
               href="<?php echo SITE_URL; ?>modules/absences.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-calendar-x-fill"></i>
                <span>Absences</span>
            </a>
        </li>
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link <?php echo strpos($current_page, 'emails') !== false ? 'active' : ''; ?>" 
               href="<?php echo SITE_URL; ?>modules/emails.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-envelope-fill"></i>
                <span>Emails</span>
            </a>
        </li>
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link <?php echo strpos($current_page, 'certificats') !== false ? 'active' : ''; ?>" 
               href="<?php echo SITE_URL; ?>modules/certificats.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-award-fill"></i>
                <span>Certificats</span>
            </a>
        </li>
        <?php if (function_exists('isAdmin') && isAdmin()): ?>
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link <?php echo strpos($current_page, 'parametres') !== false ? 'active' : ''; ?>" 
               href="<?php echo SITE_URL; ?>modules/parametres.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-gear-fill"></i>
                <span>Paramètres</span>
            </a>
        </li>
        <?php endif; ?>
        <!-- Séparateur léger pour la déconnexion (sans <hr>) -->
        <li style="list-style:none; height:1px; background:rgba(255,255,255,0.08); margin:6px 15px;"></li>
        <li class="nav-item" style="margin:1px 0;">
            <a class="nav-link text-danger" 
               href="<?php echo SITE_URL; ?>logout.php"
               style="padding:6px 15px; font-size:0.85rem; border-radius:6px;">
                <i class="bi bi-box-arrow-right"></i>
                <span>Déconnexion</span>
            </a>
        </li>
    </ul>
</div>