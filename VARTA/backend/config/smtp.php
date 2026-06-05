<?php
// PHPMailer SMTP Configuration
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function sendOTPEmail($to, $name, $otp) {
    $mail = new PHPMailer(true);
    
    try {
        // SMTP Configuration - Replace with your Gmail credentials
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'your-email@gmail.com';  // REPLACE WITH YOUR EMAIL
        $mail->Password   = 'your-app-password';      // REPLACE WITH APP PASSWORD
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        $mail->setFrom('noreply@varta.com', 'VARTA Team');
        $mail->addAddress($to, $name);
        
        $mail->isHTML(true);
        $mail->Subject = 'VARTA Verification Code';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 0 auto; padding: 20px;'>
                <div style='text-align: center;'>
                    <svg width='60' height='60' viewBox='0 0 100 100'>
                        <polygon points='25,25 50,75 75,25' stroke='#6366F1' stroke-width='6' fill='none'/>
                    </svg>
                    <h2 style='color: #6366F1;'>VARTA</h2>
                </div>
                <h3>Hello $name,</h3>
                <p>Your verification code is:</p>
                <div style='background: #F3F4F6; padding: 20px; text-align: center; font-size: 32px; letter-spacing: 8px; font-weight: bold; border-radius: 12px;'>
                    $otp
                </div>
                <p>This code is valid for <strong>5 minutes</strong>.</p>
                <hr style='margin: 20px 0;'>
                <p style='color: #9CA3AF; font-size: 12px;'>Regards,<br>VARTA Team</p>
            </div>
        ";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email Error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendResetPasswordEmail($to, $name, $resetToken) {
    // Similar to OTP email but for password reset
    return true;
}
?>