<?php
declare(strict_types=1);

/* Rapport mensuel PDF du patient connecté : ?month=AAAA-MM[&notes=1] */
require_once __DIR__ . '/wellbeingControl.php';
require_once __DIR__ . '/../lib/fpdf/fpdf.php';

$user = verified_authenticated_user();
if ($user === null) {
    http_response_code(401);
    exit('Connectez-vous pour télécharger votre rapport.');
}
$month = is_string($_GET['month'] ?? null) ? $_GET['month'] : '';
if (!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $month)) {
    http_response_code(422);
    exit('Mois invalide.');
}

$txt = static fn (string $s): string => mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
$show = static fn (?float $v): string => $v === null ? '-' : (string) $v;

$controller = new WellbeingController();
$first = new DateTimeImmutable($month . '-01');
$rows = $controller->entries($user['id'], $first->format('Y-m-d'), $first->format('Y-m-t'));
$avg = WellbeingController::averages($rows);
$st = getPDO()->prepare('SELECT nom, prenom FROM user WHERE id_user = :id');
$st->execute([':id' => $user['id']]);
$patient = $st->fetch();

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetTextColor(61, 79, 102);
$pdf->SetFont('Helvetica', 'B', 18);
$pdf->Cell(0, 10, $txt('FADFED - Rapport de bien-être ' . $first->format('m/Y')), 0, 1);
$pdf->SetFont('Helvetica', '', 11);
$pdf->Cell(0, 7, $txt($patient['prenom'] . ' ' . $patient['nom']), 0, 1);
$pdf->Cell(0, 7, $txt(sprintf('Jours suivis : %d   Humeur : %s/5   Sommeil : %s h   Eau : %s verres',
    $avg['count'], $show($avg['humeur']), $show($avg['heures_sommeil']), $show($avg['eau_verres']))), 0, 1);

if ($rows === []) {
    $pdf->Ln(6);
    $pdf->Cell(0, 8, $txt('Aucune entrée pour ce mois.'), 0, 1);
} else {
    $n = (int) $first->format('t');
    foreach ([['Humeur (sur 5)', 'humeur', 5], ['Sommeil (heures)', 'heures_sommeil', 12]] as [$title, $key, $max]) {
        $pdf->Ln(4);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 8, $txt($title), 0, 1);
        $top = $pdf->GetY();
        $pdf->SetDrawColor(200, 205, 212);
        $pdf->Line(10, $top + 30, 200, $top + 30);
        $pdf->SetFillColor(127, 179, 213);
        foreach ($rows as $r) {
            if ($r[$key] === null) {
                continue;
            }
            $h = 30 * min($r[$key], $max) / $max;
            $x = 10 + ((int) substr($r['date_suivi'], 8) - 1) * 190 / $n;
            $pdf->Rect($x + 0.8, $top + 30 - $h, 190 / $n - 1.6, $h, 'F');
        }
        $pdf->SetY($top + 33);
    }

    $insights = WellbeingController::insights($rows);
    if ($insights !== []) {
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Constats', 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        foreach ($insights as $line) {
            $pdf->MultiCell(0, 6, $txt('- ' . $line));
        }
    }

    $pdf->Ln(3);
    $pdf->SetFont('Helvetica', 'B', 10);
    foreach (['Date', 'Humeur', 'Sommeil (h)', 'Eau', 'Temp. max'] as $head) {
        $pdf->Cell(38, 7, $head, 1);
    }
    $pdf->Ln();
    $pdf->SetFont('Helvetica', '', 10);
    foreach ($rows as $r) {
        foreach ([$r['date_suivi'], $show($r['humeur']), $show($r['heures_sommeil']), $show($r['eau_verres']),
            $r['temperature'] === null ? '-' : $r['temperature'] . ' °C'] as $value) {
            $pdf->Cell(38, 6, $txt($value), 1);
        }
        $pdf->Ln();
        if (($_GET['notes'] ?? '') === '1' && $r['note'] !== null) {
            $pdf->MultiCell(190, 5, $txt($r['note']), 1);
        }
    }
}
$pdf->Ln(4);
$pdf->SetFont('Helvetica', 'I', 9);
$pdf->MultiCell(0, 5, $txt('Données déclarées par le patient. Ce document ne constitue pas un diagnostic.'));

header('Cache-Control: no-store');
$pdf->Output('D', 'rapport-' . $month . '.pdf');
