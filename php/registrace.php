<?php
/**
 * Těrlická plachta - Backend pro registraci závodníků (Verze s jednou tabulkou)
 * Místo: https://dataspracovavac.tode.cz/test.php
 */

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// include 'logs.php'; // Předpokládáme existenci logs.php na serveru

ini_set('display_errors', 0);
error_reporting(E_ALL);

// EMAIL SERVICE KONFIGURACE
$emailServiceUrl = "URL_TO_EMAIL_SERVICE"; // endpoint pro více příjemců, např. https://emailservice.example.com/api/email/send-multiple
$emailServiceKey = "API_KEY";
$organizerEmail  = "RECIPIENT_EMAIL"; // Modeláři Slezsko – stejná adresa jako v kontakt.php
$organizerName   = "Těrlická plachta";
$adminEmail      = "sebastian.walent@gmail.com";

// SBĚR DAT Z POST
$jmeno         = trim($_POST['firstName'] ?? '');
$prijmeni      = trim($_POST['lastName'] ?? '');
$vek           = ($_POST['ageGroup'] ?? '') === '17-' ? 'J' : 'S';
$mail          = $_POST['email'] ?? '';
$klub          = $_POST['club'] ?? '';
$licence       = $_POST['license'] ?? '';
$stat          = strtoupper(trim($_POST['country'] ?? ''));
$ubytovani     = ($_POST['accommodation'] ?? 'false') === 'true' ? 1 : 0;
$upocet        = (int) ($_POST['accommodationPersons'] ?? 0);

// NSS
$attendsNss    = ($_POST['attendsNss'] ?? 'false') === 'true';
$nssCategory   = $attendsNss ? ($_POST['nssCategory'] ?? '') : null;
$nssBoatName   = $attendsNss ? ($_POST['nssBoatName'] ?? '') : null;
$nssScale      = $attendsNss ? (float) ($_POST['nssScale'] ?? 0) : null;
$nssDisplacement = $attendsNss ? (float) ($_POST['nssDisplacement'] ?? 0) : null;
$nssSailArea   = $attendsNss ? (float) ($_POST['nssSailArea'] ?? 0) : null;
$nssWaterline  = $attendsNss ? (float) ($_POST['nssWaterline'] ?? 0) : null;

// RG650
$attendsRg     = ($_POST['attendsRg'] ?? 'false') === 'true';
$rgSailNumber  = $attendsRg ? ($_POST['rgSailNumber'] ?? '') : null;

// Footy
$attendsFooty  = ($_POST['attendsFooty'] ?? 'false') === 'true';
$footySailNumber = $attendsFooty ? ($_POST['footySailNumber'] ?? '') : null;

// Validace emailu (posíláme na něj potvrzení)
if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo "Chyba: Neplatná emailová adresa.";
    exit;
}

// Validace jména a příjmení (pouze jedno slovo)
if (preg_match('/\s/', $jmeno) || preg_match('/\s/', $prijmeni)) {
    http_response_code(400);
    echo "Chyba: Jméno a příjmení smí obsahovat pouze jedno slovo.";
    exit;
}

// Validace státu
if (strlen($stat) !== 3) {
    http_response_code(400);
    echo "Chyba: ISO kód státu musí mít 3 znaky.";
    exit;
}

// Validace kategorií
if (!$attendsNss && !$attendsRg && !$attendsFooty) {
    http_response_code(400);
    echo "Chyba: Závodník musí mít vybranou alespoň jednu kategorii (NSS, RG650 nebo Footy).";
    exit;
}

// ODESLÁNÍ EMAILU (před zápisem do DB, chyba odeslání registraci nezastaví)
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$row = fn($label, $value) => "<tr><td><strong>" . $e($label) . ":</strong></td><td>" . $e($value) . "</td></tr>";

$kategorie = [];
if ($attendsNss)   { $kategorie[] = "NSS"; }
if ($attendsRg)    { $kategorie[] = "RG650"; }
if ($attendsFooty) { $kategorie[] = "Footy"; }

$body = "<h2>Registrace na Těrlickou plachtu</h2>"
      . "<p>Děkujeme za registraci. Níže je souhrn zadaných údajů.</p>"
      . "<table cellpadding=\"4\">"
      . $row("Jméno", "$jmeno $prijmeni")
      . $row("Věková kategorie", $vek === 'J' ? "Junior (17 a méně)" : "Senior (18+)")
      . $row("Email", $mail)
      . $row("Klub", $klub)
      . $row("Licence", $licence)
      . $row("Stát", $stat)
      . $row("Ubytování", $ubytovani ? "Ano ($upocet os.)" : "Ne")
      . $row("Kategorie", implode(", ", $kategorie))
      . "</table>";

if ($attendsNss) {
    $body .= "<h3>NSS</h3><table cellpadding=\"4\">"
           . $row("Kategorie", $nssCategory)
           . $row("Název lodi", $nssBoatName)
           . $row("Měřítko", $nssScale)
           . $row("Výtlak", $nssDisplacement)
           . $row("Plocha plachet", $nssSailArea)
           . $row("Délka na vodorysce", $nssWaterline)
           . "</table>";
}
if ($attendsRg) {
    $body .= "<h3>RG650</h3><table cellpadding=\"4\">" . $row("Číslo plachty", $rgSailNumber) . "</table>";
}
if ($attendsFooty) {
    $body .= "<h3>Footy</h3><table cellpadding=\"4\">" . $row("Číslo plachty", $footySailNumber) . "</table>";
}

$payload = json_encode([
    'to' => [
        ['email' => $mail,           'name' => "$jmeno $prijmeni"],
        ['email' => $organizerEmail, 'name' => $organizerName],
        ['email' => $adminEmail],
    ],
    'subject' => "Registrace Těrlická plachta – $jmeno $prijmeni",
    'body'    => $body,
    'isHtml'  => true,
    'replyTo' => $organizerEmail,
], JSON_UNESCAPED_UNICODE);

$ch = curl_init($emailServiceUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'X-Api-Key: ' . $emailServiceKey,
    ],
]);

$response = curl_exec($ch);
$status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

// Výpadek emailové služby nesmí zablokovat registraci – jen zalogujeme a pokračujeme
if ($response === false) {
    error_log("registrace.php: EmailService nedostupná: " . $curlErr);
} elseif ($status < 200 || $status >= 300) {
    error_log("registrace.php: EmailService vrátila $status: $response");
}

// DB KONFIGURACE
$servername = "sql.endora.cz:3310";
$username   = "USER_NAME";
$password   = "PASSWORD";
$dbname     = "DB_NAME";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    die("Připojení k databázi selhalo: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Uložení do jedné tabulky
$stmt = $conn->prepare("
    INSERT INTO Zavodnici
    (jmeno, prijmeni, vek, mail, klub, licence, stat, ubytovani, pocet_osob,
     nss_kat, nss_nazev, nss_meritko, nss_vytlak, nss_plocha, nss_delka,
     rg_plachta, footy_plachta)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

if (!$stmt) {
    http_response_code(500);
    die("Chyba při přípravě dotazu: " . $conn->error);
}

$stmt->bind_param("sssssssiisssdddds",
    $jmeno,
    $prijmeni,
    $vek,
    $mail,
    $klub,
    $licence,
    $stat,
    $ubytovani,
    $upocet,
    $nssCategory,
    $nssBoatName,
    $nssScale,
    $nssDisplacement,
    $nssSailArea,
    $nssWaterline,
    $rgSailNumber,
    $footySailNumber
);

if ($stmt->execute()) {
    echo "✅ Registrace proběhla úspěšně.";
    // if (function_exists('logData')) { logData("registrace", "Úspěšná: $mail"); }
} else {
    http_response_code(500);
    echo "Chyba při ukládání: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
