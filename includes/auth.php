<?php
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function checkAdmin() {
    checkAuth();
    if (!isAdmin()) {
        header('Location: dashboard.php');
        exit;
    }
}

function checkFormateur() {
    checkAuth();
    if (!isFormateur()) {
        header('Location: dashboard.php');
        exit;
    }
}
?>