<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $mysqli->prepare("SELECT * FROM formateurs WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        ?>
        <div class="text-center mb-3">
            <img src="../uploads/<?php echo htmlspecialchars($row['photo']); ?>" alt="Photo" class="rounded-circle" width="150" height="150">
        </div>
        <table class="table table-bordered">
            <tr><th>Nom</th><td><?php echo htmlspecialchars($row['nom']); ?></td></tr>
            <tr><th>Prénom</th><td><?php echo htmlspecialchars($row['prenom']); ?></td></tr>
            <tr><th>Téléphone</th><td><?php echo htmlspecialchars($row['telephone']); ?></td></tr>
            <tr><th>Email</th><td><?php echo htmlspecialchars($row['email']); ?></td></tr>
            <tr><th>Domaine d'expertise</th><td><?php echo htmlspecialchars($row['domaine_expertise']); ?></td></tr>
            <tr><th>Biographie</th><td><?php echo nl2br(htmlspecialchars($row['biographie'])); ?></td></tr>
            <tr><th>Date d'ajout</th><td><?php echo date('d/m/Y H:i', strtotime($row['date_ajout'])); ?></td></tr>
        </table>
        <?php
    } else {
        echo '<p class="text-center">Formateur non trouvé.</p>';
    }
} else {
    echo '<p class="text-center">ID manquant.</p>';
}
?>