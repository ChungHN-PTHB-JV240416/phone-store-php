<?php
if (!isset($conn)) {
    require_once 'db_connect.php';
}

$footer_info = [];
$sql_footer = "SELECT setting_key, setting_value FROM settings 
               WHERE setting_key IN ('footer_address', 'footer_phone', 'footer_text')";
$result_footer = $conn->query($sql_footer);
while ($row = $result_footer->fetch_assoc()) {
    $footer_info[$row['setting_key']] = $row['setting_value'];
}
?>

<link rel="stylesheet" href="User.css">

<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-section about">
            <h3>Về ChungPhone</h3>
            <p><?php echo htmlspecialchars($footer_info['footer_text'] ?? 'Chuyên cung cấp các sản phẩm điện thoại di động chính hãng, giá cả phải chăng, chất lượng hàng đầu.'); ?></p>
        </div>
        <div class="footer-section contact">
            <h3>Liên hệ</h3>
            <p><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($footer_info['footer_address'] ?? '123 Đường ABC, Hà Nội, Việt Nam'); ?></p>
            <p><strong>Điện thoại:</strong> <?php echo htmlspecialchars($footer_info['footer_phone'] ?? '(+84) 123 456 789'); ?></p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>Bản quyền &copy; <?php echo date("Y"); ?> Cửa hàng ChungPhone. Mọi quyền được bảo lưu.</p>
    </div>
</footer>