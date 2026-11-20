
<?php

$recipient = 'contact@anderlandbooks.com';
$sender    = 'contact@anderlandbooks.com';

// JSON-Antwort
header('Content-Type: application/json; charset=UTF-8');

// Nur POST zulassen
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

// Eingaben auslesen
$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

// 1. Honeypot
if (!empty($_POST['website'] ?? '')) {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}

// 2. Zeitprüfung
$started = (int)($_POST['form_started'] ?? 0);

if ($started <= 0 || time() - $started < 3) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please try again.'
    ]);
    exit;
}

// 3. Eingaben validieren
if (
    $name === '' ||
    strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($message) < 3 ||
    strlen($message) > 5000 ||
    preg_match('/[\r\n]/', $email)
) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please check your entries.'
    ]);
    exit;
}

// 4. Rate-Limiting (3 Anfragen pro Stunde/IP)
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$key = hash('sha256', $ip);
$file = sys_get_temp_dir() . '/anderland_contact_' . $key . '.json';

$fp = fopen($file, 'c+');

if (!$fp || !flock($fp, LOCK_EX)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Temporary server error.'
    ]);
    exit;
}

$stored = stream_get_contents($fp);
$data = json_decode($stored ?: '{}', true);

if (!is_array($data)) {
    $data = [];
}

$now = time();

$data['times'] = array_values(array_filter(
    $data['times'] ?? [],
    fn($t) => is_numeric($t) && $t > $now - 3600
));

if (count($data['times']) >= 3) {
    flock($fp, LOCK_UN);
    fclose($fp);

    http_response_code(429);
    echo json_encode([
        'success' => false,
        'message' => 'Too many requests. Please try later.'
    ]);
    exit;
}

$data['times'][] = $now;

rewind($fp);
ftruncate($fp, 0);
fwrite($fp, json_encode($data));
fflush($fp);

flock($fp, LOCK_UN);
fclose($fp);

// 5. E-Mail vorbereiten
$name = strip_tags($name);
$message = strip_tags($message);

$subject = 'Contact Form Submission from ' . $name;

$headers = [
    'From: Anderland Books <' . $sender . '>',
    'Reply-To: ' . $email,
    'Content-Type: text/plain; charset=UTF-8'
];

$body = "Name: $name\n";
$body .= "E-Mail: $email\n\n";
$body .= "Message:\n$message";

// 6. E-Mail versenden
if (mail($recipient, $subject, $body, implode("\r\n", $headers))) {

    echo json_encode([
        'success' => true,
        'message' => 'Successfully sent'
    ]);

} else {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Sending failed'
    ]);
}

exit;
?>
