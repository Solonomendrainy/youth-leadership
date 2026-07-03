<?php
require_once 'includes/config.php';
$email = 'admin@admin.com';
$new_password = 'admin123'; // Mot de passe en clair
$stmt = $mysqli->prepare("UPDATE utilisateurs SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $new_password, $email);
if ($stmt->execute()) {
    echo "Mot de passe admin réinitialisé à 'admin123' (en clair).";
} else {
    echo "Erreur : " . $stmt->error;
}
?>