<?php
header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit;
}

// Honeypot & Zeitstempel-Spamschutz
if (!empty($_POST['website'])) {
    echo json_encode(['success' => false]);
    exit;
}

$formTimestamp = isset($_POST['form_timestamp']) ? (float)$_POST['form_timestamp'] : 0;
$nowMs = microtime(true) * 1000;
if ($formTimestamp <= 0 || ($nowMs - $formTimestamp) < 3000) {
    echo json_encode(['success' => false]);
    exit;
}

// Eingaben bereinigen
$clean = static function (string $key): string {
    return trim(strip_tags((string)($_POST[$key] ?? '')));
};

$name      = $clean('name');
$birthyear = $clean('birthyear');
$gruppe    = $clean('gruppe');
$email     = str_replace(["\r", "\n"], '', trim((string)($_POST['email'] ?? '')));
$phone     = $clean('phone');
$message   = $clean('message');

if ($name === '' || $birthyear === '' || $gruppe === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false]);
    exit;
}

// Empfänger-Zuordnung nach Gruppe (leicht erweiterbar)
$recipients = [
    'Sportabzeichen' => 'sportabzeichen@meinatsv.de',
];
$to = $recipients[$gruppe] ?? 'kontakt@meinatsv.de';

$subject = '=?UTF-8?B?' . base64_encode("Neue Anfrage ({$gruppe}): {$name}") . '?=';
$body = "Neue Anfrage über meinatsv.de\n"
      . "----------------------------------------\n"
      . "Name:       {$name}\n"
      . "Geburtsjahr:{$birthyear}\n"
      . "Gruppe:     {$gruppe}\n"
      . "E-Mail:     {$email}\n"
      . "Telefon:    " . ($phone !== '' ? $phone : '-') . "\n\n"
      . "Nachricht:\n" . ($message !== '' ? $message : '-') . "\n";

$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'From: Ahrensburger TSV Leichtathletik <noreply@meinatsv.de>',
    'Reply-To: ' . $email,
    'X-Mailer: PHP/' . phpversion(),
];

$sent = @mail($to, $subject, $body, implode("\r\n", $headers));
echo json_encode(['success' => $sent]);
