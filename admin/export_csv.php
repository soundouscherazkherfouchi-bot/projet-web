<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/d_helpers.php';

[$where, $params] = d_reg_filter($_GET);   // same filters as the list page
$st = $pdo->prepare("SELECT i.id, i.nom, i.prenom, i.email, i.phone, i.organisation, i.categorie, i.statut, i.created_at,
    (SELECT GROUP_CONCAT(p.title ORDER BY p.day, p.start_time SEPARATOR ' | ')
       FROM inscription_sessions x JOIN programme p ON p.id = x.programme_id
      WHERE x.inscription_id = i.id) AS sessions
    FROM inscriptions i $where ORDER BY i.created_at DESC");
$st->execute($params);

// Stops spreadsheet formulas (=, +, -, @) typed by a malicious registrant from running in Excel
function d_csv_safe($v): string {
    $v = (string)$v;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="registrations_' . date('Y-m-d') . '.csv"');
echo "\xEF\xBB\xBF";                                   // UTF-8 BOM so Excel shows accents correctly
$out = fopen('php://output', 'w');
// ';' delimiter opens in columns directly with French/Arabic-locale Excel. Use ',' if yours expects commas.
fputcsv($out, ['ID', 'Last name', 'First name', 'Email', 'Phone', 'Organization', 'Category', 'Status', 'Registered at', 'Sessions'], ';', '"', '');
while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, array_map('d_csv_safe', array_values($r)), ';', '"', '');
}
fclose($out);
