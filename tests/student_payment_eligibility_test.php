<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/student_payment_eligibility.php';
function checkPaymentRule(bool $pass,string $label):void{if(!$pass){fwrite(STDERR,$label.PHP_EOL);exit(1);}}
foreach([0,1,29,30,31,100] as $count){
    $r=studentPaymentEligibilityFromCount($count);
    checkPaymentRule($r['allowed']===($count>=30),'Threshold '.$count);
    checkPaymentRule($r['remaining']===max(0,30-$count),'Remaining '.$count);
    checkPaymentRule(studentPaymentEligibilityFromCount($count,true)['allowed'],'Renewals '.$count);
}
$root=dirname(__DIR__);
$checkout=file_get_contents($root.'/stripe_helpers.php');
checkPaymentRule(str_contains($checkout,'studentPaymentEligibility($pdo,$studentId)'),'Server-side checkout guard');
$invite=file_get_contents($root.'/invite_email.php');
checkPaymentRule(!str_contains(strtolower($invite),'daftar dahulu, bayar kemudian'),'Invitation is not a deferred-payment promotion');
checkPaymentRule(str_contains($invite,'Jemputan Penyertaan Program STEM dan Sukan Elektronik (STEM eSports)'),'Programme invitation subject');
checkPaymentRule(substr_count($invite,'Yuran keahlian murid ialah RM100 setahun atau kupon sah')===2,'Consistent HTML and plain-text programme terms');
checkPaymentRule(str_contains($invite,'{$websiteQrBase64}')&&str_contains($invite,'{$whatsappQrBase64}'),'Both QR images retained');
checkPaymentRule(str_contains($invite,'href="{$safeWebsiteUrl}"')&&str_contains($invite,'href="{$safeWhatsappUrl}"'),'Clickable website and WhatsApp links');
checkPaymentRule(str_contains($invite,'Laman Web Program: {$websiteUrl}')&&str_contains($invite,'WhatsApp: {$whatsappUrl}'),'Plain-text contact links');
checkPaymentRule(str_contains($invite,'schoolEmailIsSuppressed($pdo'),'Suppression remains enforced');
echo "Student payment threshold and invitation checks passed.".PHP_EOL;
