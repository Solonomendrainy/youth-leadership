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
        ?>
        <div class="text-center mb-3">
            <img src="../uploads/<?php echo htmlspecialchars($row['photo']); ?>" alt="Photo" class="rounded-circle" width="150" height="150">
        </div>
        <table class="table table-bordered">
            <tr><th>Nom</th><td><?php echo htmlspecialchars($row['nom']); ?></td></tr>
            <tr><th>Prénom</th><td><?php echo htmlspecialchars($row['prenom']); ?></td></tr>
            <tr><th>Sexe</th><td><?php echo htmlspecialchars($row['sexe']); ?></td></tr>
            <tr><th>Date de naissance</th><td><?php echo $row['date_naissance'] ? date('d/m/Y', strtotime($row['date_naissance'])) : '-'; ?></td></tr>
            <tr><th>Adresse</th><td><?php echo nl2br(htmlspecialchars($row['adresse'])); ?></td></tr>
            <tr><th>Téléphone</th><td><?php echo htmlspecialchars($row['telephone']); ?></td></tr>
            <tr><th>Email</th><td><?php echo htmlspecialchars($row['email']); ?></td></tr>
            <tr><th>Organisation</th><td><?php echo htmlspecialchars($row['organisation']); ?></td></tr>
            <tr><th>Fonction</th><td><?php echo htmlspecialchars($row['fonction']); ?></td></tr>
            <tr><th>Région</th><td><?php echo htmlspecialchars($row['region']); ?></td></tr>
            <tr><th>Statut</th><td><span class="badge <?php echo $row['statut'] === 'actif' ? 'bg-success' : 'bg-danger'; ?>"><?php echo ucfirst($row['statut']); ?></span></td></tr>
            <tr><th>Date d'inscription</th><td><?php echo date('d/m/Y H:i', strtotime($row['date_inscription'])); ?></td></tr>
        </table>
        <?php
    } else {
        echo '<p class="text-center">Participant non trouvé.</p>';
    }
} else {
    echo '<p class="text-center">ID manquant.</p>';
}
?>