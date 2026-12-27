<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/equipment_entitlements.php';
define('APP_URL', 'https://example.test');
$source = file_get_contents($root . '/invite_email.php');
if ($source === false) throw new RuntimeException('Invitation source not found');

// Load the template functions without executing the endpoint's send workflow.
$helpersStart = strpos($source, 'function h(');
$helpersEnd = strpos($source, 'function sendBrevo(', $helpersStart);
$templateStart = strpos($source, 'function buildInvitationEmail(');
$templateEnd = strpos($source, "\nif (\$previewInvitation) {", $templateStart);
if ($helpersStart === false || $helpersEnd === false || $templateStart === false || $templateEnd === false) {
    throw new RuntimeException('Invitation template boundaries not found');
}
$functions = substr($source, $helpersStart, $helpersEnd - $helpersStart)
    . substr($source, $templateStart, $templateEnd - $templateStart);
eval(str_replace('__DIR__', var_export($root, true), $functions));

$image = base64_encode((string)file_get_contents($root . '/assets/images/email-icons/school.png'));
$email = buildInvitationEmail('Sekolah Contoh', 'TEST001', $image, $image, $image, $image, 'test-secret', new DateTimeImmutable('2026-12-26'));
preg_match_all('~<img\s+[^>]*src="([^"]+)"~', $email['html'], $matches);
if (count($matches[1]) < 26) throw new RuntimeException('Invitation graphics are missing');
$photoCount = 0;
foreach ($matches[1] as $uri) {
    if (!preg_match('~^data:image/(png|jpeg);base64,(.+)$~', $uri, $imageParts)
        || base64_decode($imageParts[2], true) === false) {
        throw new RuntimeException('Invitation contains an image that is not embedded base64');
    }
    if ($imageParts[1] === 'jpeg') $photoCount++;
}
if ($photoCount !== 6 || strpos($email['html'], 'Gambar aktiviti program sekolah 1') > strpos($email['html'], 'Pencapaian kemudahan sehingga 30 murid aktif')) {
    throw new RuntimeException('Six thumbnails must appear before the equipment milestones');
}
for ($photo = 1; $photo <= 6; $photo++) {
    $bytes = file_get_contents($root . '/assets/images/invitation-photos/school-' . $photo . '.jpg');
    if ($bytes === false || !str_contains($email['html'], 'data:image/jpeg;base64,' . base64_encode($bytes))) {
        throw new RuntimeException('Missing embedded school thumbnail ' . $photo);
    }
}
foreach (['Daftar Sekolah', 'Daftar Guru', 'Daftar Murid', 'Maklumat Program', 'Laman Web Program', 'Sertai WhatsApp'] as $label) {
    if (!str_contains($email['html'], $label)) throw new RuntimeException('Missing button: ' . $label);
}
foreach (equipmentMilestonesUpTo(30) as $milestone) {
    if (!str_contains($email['text'], $milestone['threshold'] . ' murid aktif:')) {
        throw new RuntimeException('Missing text milestone');
    }
}
if (str_contains($email['html'], 'Surat kebenaran JPN Pahang dilampirkan')) {
    throw new RuntimeException('Old attachment wording remains');
}
$htmlDocument = new DOMDocument();
$htmlDocument->loadHTML($email['html'], LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
$xpath = new DOMXPath($htmlDocument);
$qrTable = $xpath->query('//img[@alt="QR Laman Web"]/ancestor::table[1]')->item(0);
$qrRows = $qrTable ? $xpath->query('./tr | ./tbody/tr', $qrTable) : false;
if (!$qrRows || $qrRows->length !== 2 || !str_contains($qrRows->item(1)->textContent, 'Laman Web') || !str_contains($qrRows->item(1)->textContent, 'WhatsApp')) {
    throw new RuntimeException('QR labels must appear in a separate row below the QR codes');
}
if (invitationPdfFilename('CEA4088') !== 'Metadata-Berhad-Jemputan-STEM-eSports-CEA4088.pdf') {
    throw new RuntimeException('Unexpected PDF attachment filename');
}
$pdfHtml = invitationPdfHtml($email['html']);
if (!str_contains($email['html'], 'id="invitation-unsubscribe"') || str_contains($pdfHtml, 'invitation-unsubscribe') || str_contains($pdfHtml, 'berhenti menerima e-mel')) {
    throw new RuntimeException('Unsubscribe section must be in the email but omitted from the PDF');
}
$pdf = invitationPdf($email['html']);
if (!str_starts_with($pdf, '%PDF-') || strlen($pdf) < 1000) throw new RuntimeException('Invalid invitation PDF');
if (!str_contains($source, "invitationPdf(\$email['html'])") || str_contains($source, "'name' => 'jpnp.pdf'")) {
    throw new RuntimeException('Invitation PDF attachment is not configured');
}
echo "Invitation HTML, embedded images, and PDF attachment checks passed.\n";
