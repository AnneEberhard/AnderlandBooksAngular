<?php
$recipient = 'contact@anderlandbooks.com';

switch ($_SERVER['REQUEST_METHOD']) {
    case ("OPTIONS"): // Allow preflighting to take place.
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Methods: POST");
        header("Access-Control-Allow-Headers: content-type");
        exit;
    case ("POST"):
        header("Access-Control-Allow-Origin: *");

        $name = $_POST['name'];
        $email = $_POST['email'];
        $message = $_POST['message'];

        // 1. Honeypot: Feld muss leer bleiben
        if (!empty($_POST['website'] ?? '')) {
            http_response_code(400);
            echo json_encode(['success' => false]);
            exit;
        }

        // 2. Zeitprüfung: mindestens 3 Sekunden
        $started = (int)($_POST['form_started'] ?? 0);
            
        if (
            $started <= 0 ||
            time() - $started < 3 ||
            time() - $started > 86400
        ) {
            http_response_code(400);
            
            echo json_encode([
                'success' => false,
                'message' => 'Please try again.'
            ]);
            
            exit;
        }

        $subject = "Contact Form Submission from $name";
        $headers = "From: $email";

        $website = $_POST['website'] ?? '';



        mail($recipient, $subject, $message, $headers);
        echo json_encode(['success' => true, 'message' => 'Erfolgreich versendet']);
        break;
    default:
        header("Allow: POST", true, 405);
        exit;
}
?>
