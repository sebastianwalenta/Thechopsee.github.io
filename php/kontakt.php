<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: text/plain; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Chyba: Povolena je pouze metoda POST.";
    exit;
}

ini_set('display_errors', 0);
error_reporting(E_ALL);

// EMAIL SERVICE KONFIGURACE
$emailServiceUrl = "URL_TO_EMAIL_SERVICE"; // např. https://emailservice.example.com/send
$emailServiceKey = "API_KEY";
$recipient       = "RECIPIENT_EMAIL"; // kam mají zprávy z kontaktu chodit
$recipientName   = "Těrlická plachta";

// SBĚR DAT Z POST
$jmeno  = trim($_POST['name'] ?? '');
$email  = trim($_POST['email'] ?? '');
$tema   = trim($_POST['topic'] ?? '');
$zprava = trim($_POST['message'] ?? '');

// Honeypot proti botům - skryté pole musí zůstat prázdné
if (!empty($_POST['website'] ?? '')) {
    echo "✅ Zpráva odeslána.";
    exit;
}

// Validace
if ($jmeno === '' || $email === '' || $zprava === '') {
    http_response_code(400);
    echo "Chyba: Jméno, email a zpráva jsou povinné.";
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo "Chyba: Neplatná emailová adresa.";
    exit;
}

if (mb_strlen($jmeno) > 100 || mb_strlen($tema) > 50 || mb_strlen($zprava) > 5000) {
    http_response_code(400);
    echo "Chyba: Některé pole je příliš dlouhé.";
    exit;
}

$temata = [
    'Dotaz'        => 'Dotaz',
    'Hlasenichyby' => 'Hlášení chyby',
    'Historie'     => 'Záznam do historie',
];
$temaLabel = $temata[$tema] ?? 'Nezvoleno';

// Sestavení emailu (vše escapováno)
$e = fn($s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$subject = "Kontakt z webu: " . $temaLabel . " – " . $jmeno;
$body = "<h2>Nová zpráva z kontaktního formuláře</h2>"
      . "<p><strong>Jméno:</strong> " . $e($jmeno) . "<br>"
      . "<strong>Email:</strong> " . $e($email) . "<br>"
      . "<strong>Téma:</strong> " . $e($temaLabel) . "</p>"
      . "<p><strong>Zpráva:</strong></p>"
      . "<p>" . nl2br($e($zprava)) . "</p>";

$payload = json_encode([
    'to'      => $recipient,
    'toName'  => $recipientName,
    'subject' => $subject,
    'body'    => $body,
    'isHtml'  => true,
    'replyTo' => $email,
], JSON_UNESCAPED_UNICODE);

// Odeslání na EmailService
$ch = curl_init($emailServiceUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-Api-Key: ' . $emailServiceKey,
    ],
]);

$response = curl_exec($ch);
$status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($response === false) {
    error_log("kontakt.php: EmailService nedostupná: " . $curlErr);
    http_response_code(502);
    echo "Chyba: Emailová služba je nedostupná, zkuste to později.";
    exit;
}

if ($status >= 200 && $status < 300) {
    echo "✅ Zpráva odeslána.";
} else {
    error_log("kontakt.php: EmailService vrátila $status: $response");
    http_response_code(502);
    echo "Chyba: Odeslání zprávy selhalo, zkuste to později.";
}
?>
