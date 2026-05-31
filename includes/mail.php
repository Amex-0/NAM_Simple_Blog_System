<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function logOtpMailAttempt(array $data)
{
    $logPath = __DIR__ . '/../logs/otp-mail.log';
    $line = json_encode(
        [
            'time' => date('c'),
            'event' => 'otp_mail',
            'data' => $data,
        ],
        JSON_UNESCAPED_SLASHES
    );

    if ($line !== false) {
        file_put_contents($logPath, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

function sendOTP($toEmail, $otp)
{
    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;

        $mail->Username   = 'nam.blog.sys@gmail.com';
        $mail->Password   = 'vxbo yuxs yiij fccc';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('nam.blog.sys@gmail.com', 'Simple Blog');
        $mail->addAddress($toEmail);

        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = 'Password Reset Code';

        $mail->Body = "
            <h2>Password Reset</h2>
            <p>Your verification code is:</p>
            <h1>$otp</h1>
        ";
        $mail->AltBody = 'Your password reset verification code is: ' . $otp;

        $mail->send();

        logOtpMailAttempt([
            'to' => $toEmail,
            'status' => 'accepted_by_smtp',
            'message_id' => $mail->getLastMessageID(),
        ]);

        return true;

    } catch (Exception $e) {
        logOtpMailAttempt([
            'to' => $toEmail,
            'status' => 'failed',
            'error' => $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage(),
        ]);

        return false;
    }
}