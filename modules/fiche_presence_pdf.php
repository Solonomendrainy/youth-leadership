<?php
require_once '../includes/config.php';
session_start();
require_once '../includes/auth.php';
checkAuth();

require '../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    die('Date invalide.');
}

// Récupérer les participants actifs
$participants = $mysqli->query("SELECT id, nom, prenom, email, photo FROM participants WHERE statut = 'actif' ORDER BY nom, prenom");

// Récupérer les absents pour cette date
$absents_ids = [];
$query_absents = $mysqli->prepare("SELECT participant_id FROM absences WHERE date_absence = ? AND statut = 'absent'");
$query_absents->bind_param("s", $date);
$query_absents->execute();
$result_absents = $query_absents->get_result();
while ($row = $result_absents->fetch_assoc()) {
    $absents_ids[] = $row['participant_id'];
}

// Filtrer les présents
$present_list = [];
while ($p = $participants->fetch_assoc()) {
    if (!in_array($p['id'], $absents_ids)) {
        $present_list[] = $p;
    }
}

// Récupérer le nom du responsable
$responsable_nom = getParametre('responsable_nom') ?: 'Dr. Jean Kouadio';

// HTML du PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fiche de présence</title>
    <style>
        @page { margin: 20mm 15mm; }
        body { font-family: "Times New Roman", serif; margin:0; padding:0; }
        .page {
            border: 2px solid #2c3e50;
            padding: 20px 25px;
            box-sizing: border-box;
            min-height: 220mm;
            position: relative;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
        }
        .logo { max-height: 55px; }
        .titre {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            text-align: center;
            margin: 0;
        }
        .sous-titre {
            text-align: center;
            font-size: 16px;
            color: #555;
            margin-top: -5px;
            margin-bottom: 20px;
        }
        .info-date {
            text-align: center;
            font-size: 14px;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 14px;
        }
        th, td {
            border: 1px solid #333;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #2c3e50;
            color: white;
            font-weight: bold;
        }
        .footer {
            margin-top: 25px;
            text-align: right;
            font-size: 14px;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .signature {
            margin-top: 30px;
            text-align: center;
        }
        .signature .ligne {
            border-top: 1px solid #333;
            width: 200px;
            margin: 5px auto;
        }
        .responsable {
            font-weight: bold;
        }
        .numero-page {
            text-align: center;
            font-size: 12px;
            color: #999;
            margin-top: 10px;
        }
    </style>
</head>
<body>
<div class="page">
    <div class="header">
        <img src="'.SITE_URL.'assets/images/logo.png" class="logo" alt="Logo">
        <div>
            <div class="titre">Youth Leadership</div>
            <div style="font-size: 14px; text-align: center; color: #555;">on Innovation</div>
        </div>
    </div>

    <div class="sous-titre">FICHE DE PRÉSENCE</div>
    <div class="info-date">Date : <strong>'.date('d/m/Y', strtotime($date)).'</strong></div>

    <table>
        <thead>
            <tr>
                <th style="width:50px;">N°</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>';

$i = 1;
foreach ($present_list as $p) {
    $html .= '
            <tr>
                <td style="text-align:center;">'.$i.'</td>
                <td>'.htmlspecialchars($p['nom']).'</td>
                <td>'.htmlspecialchars($p['prenom']).'</td>
                <td>'.htmlspecialchars($p['email']).'</td>
            </tr>';
    $i++;
}

$html .= '
        </tbody>
    </table>

    <div class="signature">
        <div class="ligne"></div>
        <span class="responsable">Le Responsable</span><br>
    </div>

    <div class="footer">
        Certificat valide - Toute reproduction est interdite
    </div>
    <div class="numero-page">Page 1/1</div>
</div>
</body>
</html>';

// Génération du PDF
$options = new Options();
$options->set('defaultFont', 'Times');
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = 'fiche_presence_' . date('Y-m-d', strtotime($date)) . '.pdf';
$dompdf->stream($filename, array("Attachment" => 1));
exit;