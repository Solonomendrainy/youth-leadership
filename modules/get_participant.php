<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $mysqli->prepare("SELECT * FROM participants WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['success' => true, 'participant' => $row]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Participant non trouvé.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID manquant.']);
}
?>