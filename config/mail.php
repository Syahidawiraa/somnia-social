<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendOTPEmail($toEmail, $toName, $otpCode) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';                     // Set the SMTP server to send through
        $mail->SMTPAuth   = true;                                   // Enable SMTP authentication
        $mail->Username   = 'sanyxdegivenchy@gmail.com';         // SMTP username
        $mail->Password   = 'shia hirh bfqk zomf';              // SMTP password (use App Password)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         // Enable TLS encryption
        $mail->Port       = 587;                                    // TCP port to connect to

        // Recipients
        $mail->setFrom('no-reply@somniasocial.com', 'Somnia Social');
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your Somnia Social Verification Code';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; padding: 20px; background: #000; color: #fff; border-radius: 8px;'>
                <h2 style='color: #00ffcc;'>Somnia Social - OTP Verification</h2>
                <p>Hello <b>{$toName}</b>,</p>
                <p>Thank you for registering on Somnia Social. To complete your registration, please use the following OTP code:</p>
                <div style='margin: 20px 0; padding: 15px; background: #222; border-left: 4px solid #00ffcc; font-size: 24px; font-weight: bold; letter-spacing: 5px; text-align: center;'>
                    {$otpCode}
                </div>
                <p>If you did not request this code, please ignore this email.</p>
                <br>
                <p>Best regards,<br>Somnia Social Team</p>
            </div>
        ";
        $mail->AltBody = "Hello {$toName},\n\nYour OTP code is: {$otpCode}\n\nBest regards,\nSomnia Social Team";

        $mail->send();
        return true;
    } catch (Exception $e) {
        // You can log $mail->ErrorInfo here if needed
        return false;
    }
}

function sendPasswordResetEmail($toEmail, $toName, $otpCode) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sanyxdegivenchy@gmail.com';
        $mail->Password   = 'shia hirh bfqk zomf';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('no-reply@somniasocial.com', 'Somnia Social');
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your Somnia Social Password Reset Code';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; padding: 20px; background: #000; color: #fff; border-radius: 8px;'>
                <h2 style='color: #00ffcc;'>Somnia Social - Password Reset</h2>
                <p>Hello <b>{$toName}</b>,</p>
                <p>We received a request to reset your password. Please use the following OTP code to proceed:</p>
                <div style='margin: 20px 0; padding: 15px; background: #222; border-left: 4px solid #00ffcc; font-size: 24px; font-weight: bold; letter-spacing: 5px; text-align: center;'>
                    {$otpCode}
                </div>
                <p>If you did not request this, please ignore this email and your password will remain unchanged.</p>
                <br>
                <p>Best regards,<br>Somnia Social Team</p>
            </div>
        ";
        $mail->AltBody = "Hello {$toName},\n\nYour Password Reset OTP code is: {$otpCode}\n\nIf you did not request this, please ignore this email.\n\nBest regards,\nSomnia Social Team";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
