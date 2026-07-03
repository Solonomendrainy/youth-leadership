<?php
// Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'youth_leadership');

define('SITE_NAME', 'Youth Leadership on Innovation');
define('SITE_URL', 'http://localhost/youth-leadership/');
define('ADMIN_EMAIL', 'admin@admin.com');

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
define('PDF_PATH', ROOT_PATH . '/pdf/');
define('EXPORT_PATH', ROOT_PATH . '/exports/');

// Paramètres de session (avant session_start)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);

date_default_timezone_set('Africa/Abidjan');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Connexion MySQL
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($mysqli->connect_error) {
    die("Erreur de connexion : " . $mysqli->connect_error);
}
$mysqli->set_charset("utf8mb4");

// Fonctions
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isFormateur() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'formateur']);
}

function getCurrentUser() {
    return $_SESSION['user_id'] ?? null;
}

function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function addNotification($utilisateur_id, $titre, $message, $type = null, $lien = null) {
    global $mysqli;
    $stmt = $mysqli->prepare("INSERT INTO notifications (utilisateur_id, titre, message, type, lien) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $utilisateur_id, $titre, $message, $type, $lien);
    return $stmt->execute();
}

function countUnreadNotifications($utilisateur_id) {
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT COUNT(*) FROM notifications WHERE utilisateur_id = ? AND est_lue = 0");
    $stmt->bind_param("i", $utilisateur_id);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    return $count;
}

function getParametre($cle) {
    global $mysqli;
    $stmt = $mysqli->prepare("SELECT valeur FROM parametres WHERE cle = ?");
    $stmt->bind_param("s", $cle);
    $stmt->execute();
    $stmt->bind_result($valeur);
    $stmt->fetch();
    return $valeur ?: '';
}

function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    if ($diff < 60) return 'À l\'instant';
    if ($diff < 3600) return floor($diff / 60) . ' min';
    if ($diff < 86400) return floor($diff / 3600) . 'h';
    if ($diff < 604800) return floor($diff / 86400) . 'j';
    if ($diff < 2592000) return floor($diff / 604800) . ' sem';
    return date('d/m/Y', $time);
}

function generateCertificateNumber() {
    $date = new DateTime();
    $year = $date->format('Y');
    $month = $date->format('m');
    $day = $date->format('d');
    $random = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return 'CERT-' . $year . $month . $day . '-' . $random;
}
?>