<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

require '../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Accès direct interdit.');
}

$participant_id = intval($_POST['participant_id']);
$formateur_id = intval($_POST['formateur_id']);
$responsable_nom = trim($_POST['responsable_nom']);

if (empty($participant_id) || empty($formateur_id) || empty($responsable_nom)) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Tous les champs sont obligatoires.'];
    header('Location: certificats.php');
    exit;
}

// Récupérer le participant
$stmt = $mysqli->prepare("SELECT nom, prenom FROM participants WHERE id = ?");
$stmt->bind_param("i", $participant_id);
$stmt->execute();
$participant = $stmt->get_result()->fetch_assoc();
if (!$participant) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Participant non trouvé.'];
    header('Location: certificats.php');
    exit;
}

// Récupérer le formateur
$stmt = $mysqli->prepare("SELECT nom, prenom FROM formateurs WHERE id = ?");
$stmt->bind_param("i", $formateur_id);
$stmt->execute();
$formateur = $stmt->get_result()->fetch_assoc();
if (!$formateur) {
    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Formateur non trouvé.'];
    header('Location: certificats.php');
    exit;
}
$formateur_nom = $formateur['prenom'] . ' ' . $formateur['nom'];

// Générer un numéro unique
$numero = 'CERT-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
$date_certificat = date('d/m/Y');

// ================================================
// HTML du certificat (version compacte, sans lieu)
// ================================================
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Certificat</title>
    <style>
        @page { margin: 15mm 15mm; }
        body { font-family: "Times New Roman", serif; margin:0; padding:0; }
        .certificat {
            border: 3px solid #2c3e50;
            padding: 20px 25px;
            box-sizing: border-box;
            text-align: center;
            min-height: 254mm;
            position: relative;
        }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .logo { max-height: 50px; }
        .titre { font-size: 24px; font-weight: bold; color: #2c3e50; text-transform: uppercase; letter-spacing: 2px; margin: 10px 0; }
        .sous-titre { font-size: 16px; color: #555; margin-bottom: 15px; }
        .nom-participant { font-size: 30px; font-weight: bold; color: #c0392b; margin: 15px 0; text-transform: uppercase; }
        .texte { font-size: 15px; line-height: 1.6; margin: 10px 0; }
        .signatures { display: flex; justify-content: center; gap: 60px; margin-top: 30px; }
        .signature { text-align: center; }
        .signature .ligne { border-top: 2px solid #333; width: 180px; margin: 8px auto 5px; }
        .signature .nom { font-size: 14px; font-weight: bold; }
        .footer { margin-top: 20px; font-size: 12px; color: #777; border-top: 1px solid #ddd; padding-top: 10px; }
        .numero { font-size: 11px; color: #999; position: absolute; bottom: 15px; right: 25px; }
        .badge { background: #f1c40f; color: #2c3e50; padding: 4px 12px; border-radius: 20px; font-size: 13px; display: inline-block; margin-bottom: 5px; }
    </style>
</head>
<body>
<div class="certificat">
    <div class="header">
        <img src="'.SITE_URL.'assets/images/logo.png" class="logo" alt="Logo gauche" onerror="this.style.display=\'none\'">
        <h2 style="font-size:18px; color:#2c3e50; margin:0;">CERTIFICAT DE PARTICIPATION</h2>
    </div>
    <div class="badge">Youth Leadership on Innovation</div>
    <div class="sous-titre">Formation</div>
    <div class="texte">Ce certificat est décerné à</div>
    <div class="nom-participant">'.htmlspecialchars($participant['prenom'] . ' ' . $participant['nom']).'</div>
    <div class="texte">Pour avoir participé avec succès à la formation<br>
    <strong>Youth Leadership on Innovation</strong></div>
    <div class="texte">
        Date : <strong>'.$date_certificat.'</strong>
    </div>
    <div class="signatures">
        <div class="signature">
            <div class="ligne"></div>
            <span class="nom">Le Responsable</span><br>
            <span style="font-size:13px;">'.htmlspecialchars($responsable_nom).'</span>
        </div>
        <div class="signature">
            <div class="ligne"></div>
            <span class="nom">Le Formateur</span><br>
            <span style="font-size:13px;">'.htmlspecialchars($formateur_nom).'</span>
        </div>
    </div>
    <div class="numero">N° '.htmlspecialchars($numero).'</div>
    <div class="footer">Certificat valide - Toute reproduction est interdite</div>
</div>
</body>
</html>';

// ================================================
// Génération du PDF
// ================================================
$options = new Options();
$options->set('defaultFont', 'Times');
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Enregistrer en base
$stmt = $mysqli->prepare("INSERT INTO certificats (participant_id, numero_certificat, date_certificat, lieu, pdf_path, envoye_email) VALUES (?, ?, ?, '', '', 0)");
$date_sql = date('Y-m-d');
$stmt->bind_param("iss", $participant_id, $numero, $date_sql);
$stmt->execute();

// Notification
addNotification($_SESSION['user_id'], "Certificat généré", "Certificat $numero pour {$participant['prenom']} {$participant['nom']}");

// Télécharger le PDF
$dompdf->stream("certificat_$numero.pdf", array("Attachment" => 1));
exit;
?>