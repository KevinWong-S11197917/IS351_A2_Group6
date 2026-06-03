<?php
// _init.php - Common initialisation for all backend endpoints
session_start();

// Security headers
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Allow CORS only for development – restrict in production
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// MySQL configuration (adjust if needed)
define('DB_HOST', 'localhost');
define('DB_NAME', 'hotel_reservation_system');
define('DB_USER', 'root');      // XAMPP default
define('DB_PASS', '');          // empty for XAMPP

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Database connection failed', 'error' => $e->getMessage()]);
    exit;
}

// Helper: read JSON input
function json_input() {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

// Helper: send OTP email using PHPMailer (fallback to mail())
function send_otp_email($to, $otp) {
    // PHPMailer autoload if installed
    $mail_sent = false;
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            // SMTP configuration – update with your credentials
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';       // example
            $mail->SMTPAuth   = true;
            $mail->Username   = 's11197917@gmail.com';
            $mail->Password   = 'rrzq dbva wwkp abzo';
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('no-reply@yourhotel.com', 'Luxury Hotels');
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = 'Your OTP Verification Code';
            $mail->Body    = "<p>Your OTP code is: <strong>$otp</strong></p><p>Valid for 10 minutes.</p>";
            $mail->AltBody = "Your OTP code is: $otp";
            $mail->send();
            $mail_sent = true;
        } catch (Exception $e) {
            error_log("PHPMailer failed: " . $e->getMessage());
        }
    }

    // Fallback to PHP mail()
    if (!$mail_sent) {
        $subject = 'Your OTP Verification Code';
        $message = "Your OTP code is: $otp\nValid for 10 minutes.";
        $headers = "From: no-reply@yourhotel.com\r\n";
        $mail_sent = mail($to, $subject, $message, $headers);
    }
    return $mail_sent;
}