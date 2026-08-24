<?php
require_once 'db_connect.php';

// ✅ Add these lines at the top:
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../phpmailer/src/Exception.php';
require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/src/SMTP.php';

function add_notification($user_id, $message) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param('is', $user_id, $message);
    $stmt->execute();
}

function send_email($to, $subject, $message, $recipient_name = '') {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'manabatrolly42@gmail.com';
        $mail->Password   = 'upuc ogbj pgha jzue';
        $mail->SMTPSecure = 'ssl';
        $mail->Port       = 465;

        $mail->setFrom('manabatrolly42@gmail.com', 'Trimex Admin');
        $mail->addAddress($to, $recipient_name);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = "
            <h3>$subject</h3>
            <p>$message</p>
            <br>
            <small>This is an automated message from Trimex Colleges Academic Achiever Management System.</small>
        ";

        $mail->send();
    } catch (Exception $e) {
        echo "Mailer Error: {$mail->ErrorInfo}";
        error_log("Mailer Error: {$mail->ErrorInfo}");
    }
}
?>
