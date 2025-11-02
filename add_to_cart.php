<?php
require_once 'db_connect.php';

// Bắt đầu session nếu chưa có
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Thiết lập header để trả về JSON
header('Content-Type: application/json');

// Chuẩn bị mảng phản hồi
$response = [
    'status' => 'error',
    'message' => 'Có lỗi xảy ra, vui lòng thử lại.'
];

// Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.';
    echo json_encode($response);
    exit;
}

// Kiểm tra xem có dữ liệu sản phẩm được gửi đến không
if (isset($_POST['product_id']) && isset($_POST['quantity'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);

    // Lấy thông tin sản phẩm từ CSDL
    $sql = "SELECT product_id, name, price, image_url, stock_quantity FROM products WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();

        // Kiểm tra số lượng tồn kho
        $current_quantity_in_cart = $_SESSION['cart'][$product_id]['quantity'] ?? 0;
        if (($current_quantity_in_cart + $quantity) > $product['stock_quantity']) {
            $response['message'] = 'Số lượng sản phẩm trong kho không đủ.';
            echo json_encode($response);
            exit;
        }

        // Kiểm tra xem giỏ hàng đã tồn tại trong session chưa
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        // Nếu sản phẩm đã có trong giỏ, cập nhật số lượng
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
        } else {
            // Nếu chưa, thêm sản phẩm mới vào giỏ
            $_SESSION['cart'][$product_id] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'image_url' => $product['image_url'],
                'quantity' => $quantity
            ];
        }
        
        $response['status'] = 'success';
        $response['message'] = 'Đã thêm sản phẩm vào giỏ hàng!';
    } else {
        $response['message'] = 'Sản phẩm không tồn tại.';
    }
} else {
    $response['message'] = 'Dữ liệu không hợp lệ.';
}

echo json_encode($response);
exit;
?>