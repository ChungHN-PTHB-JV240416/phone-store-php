<?php
// File này sẽ được server tự động chạy, không dành cho người dùng truy cập
require_once 'db_connect.php';

// --- CÁC THAM SỐ CÓ THỂ TÙY CHỈNH ---
define('SPENDING_THRESHOLD', 50000000); // 50 triệu VNĐ
define('VIP_DURATION_DAYS', 30);      // VIP có hiệu lực trong 30 ngày
// ------------------------------------

echo "Bắt đầu kiểm tra nâng hạng VIP lúc " . date('Y-m-d H:i:s') . "\n";

// 1. TÌM TẤT CẢ USER "THƯỜNG" CÓ TỔNG CHI TIÊU ĐẠT NGƯỠNG TRONG 30 NGÀY QUA
$sql_find_users = "SELECT 
                        o.user_id, 
                        SUM(o.total_amount) AS total_spending
                   FROM orders o
                   JOIN users u ON o.user_id = u.user_id
                   WHERE 
                        o.status = 'completed' AND
                        o.order_date >= NOW() - INTERVAL 30 DAY AND
                        u.user_type = 'regular'
                   GROUP BY o.user_id
                   HAVING total_spending >= ?";

$stmt_find = $conn->prepare($sql_find_users);
$threshold = SPENDING_THRESHOLD;
$stmt_find->bind_param("d", $threshold);
$stmt_find->execute();
$result = $stmt_find->get_result();

$upgraded_count = 0;
if ($result->num_rows > 0) {
    while ($user_to_upgrade = $result->fetch_assoc()) {
        $user_id = $user_to_upgrade['user_id'];
        
        // 2. NÂNG CẤP USER LÊN VIP VÀ SET NGÀY HẾT HẠN
        $expiry_date = date('Y-m-d', strtotime('+' . VIP_DURATION_DAYS . ' days'));
        
        $sql_update = "UPDATE users SET user_type = 'vip', vip_expiry_date = ? WHERE user_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("si", $expiry_date, $user_id);
        
        if ($stmt_update->execute()) {
            echo "Đã nâng cấp tài khoản ID: " . $user_id . " lên VIP. Hết hạn vào: " . $expiry_date . "\n";
            $upgraded_count++;
            
            // (Tùy chọn nâng cao: Gửi email thông báo cho khách hàng tại đây)
        }
    }
}

echo "Hoàn tất. Đã nâng cấp " . $upgraded_count . " tài khoản lên VIP.\n";

$stmt_find->close();
$conn->close();
?>