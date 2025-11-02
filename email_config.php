<?php
// Nạp các thư viện từ Composer
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_email($to_email, $to_name, $subject, $body) {
    $mail = new PHPMailer(true);

    try {
        // --- CẤU HÌNH SERVER GỬI MAIL (SMTP) ---
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        // === THAY THÔNG TIN CỦA BẠN VÀO ĐÂY ===
        $mail->Username   = 'nguyenhuuchung274@gmail.com'; // << THAY BẰNG EMAIL GMAIL CỦA BẠN
        $mail->Password   = 'grea kyrk bcsw locj';    // << THAY BẰNG MẬT KHẨU ỨNG DỤNG 16 KÝ TỰ
        // =====================================
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        // --- NGƯỜI GỬI VÀ NGƯỜI NHẬN ---
        $mail->setFrom('nguyenhuuchung274@gmail.com', 'ChungPhone Store'); // Tên cửa hàng của bạn
        $mail->addAddress($to_email, $to_name);

        // --- NỘI DUNG EMAIL ---
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Ghi lại lỗi nếu cần, ví dụ: error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
?>