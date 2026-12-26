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
if (count($matches[1]) < 20) throw new RuntimeException('Invitation graphics are missing');
foreach ($matches[1] as $uri) {
    if (!str_starts_with($uri, 'data:image/png;base64,') || base64_decode(substr($uri, 22), true) === false) {
        throw new RuntimeException('Invitation contains an image that is not embedded base64');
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
$pdf = invitationPdf($email['html']);
if (!str_starts_with($pdf, '%PDF-') || strlen($pdf) < 1000) throw new RuntimeException('Invalid invitation PDF');
if (!str_contains($source, "invitationPdf(\$email['html'])") || str_contains($source, "'name' => 'jpnp.pdf'")) {
    throw new RuntimeException('Invitation PDF attachment is not configured');
}
echo "Invitation HTML, embedded images, and PDF attachment checks passed.\n";
