<?php
require_once 'db_connect.php';

$product = null;
$reviews = [];
$average_rating = 0;
$review_count = 0;
$message = '';
$is_logged_in = isset($_SESSION['user_id']);
$user_type = $_SESSION['user_type'] ?? 'regular';
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Xử lý khi người dùng gửi bình luận (đặt lên đầu để xử lý trước)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text']) && $is_logged_in) {
    $comment_text = trim($_POST['comment_text']);
    $rating = intval($_POST['rating']);
    $user_id = $_SESSION['user_id'];
    $product_id_post = intval($_POST['product_id']);

    if (!empty($comment_text) && $rating >= 1 && $rating <= 5) {
        $sql_insert = "INSERT INTO reviews (product_id, user_id, comment_text, rating) VALUES (?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iisi", $product_id_post, $user_id, $comment_text, $rating);
        if ($stmt_insert->execute()) {
            // Chuyển hướng người dùng quay lại đúng trang này để thấy bình luận mới
            header("Location: product_detail.php?id=" . $product_id_post);
            exit;
        } else {
            $message = "Có lỗi xảy ra khi gửi bình luận.";
        }
        $stmt_insert->close();
    }
}

// Lấy thông tin sản phẩm và bình luận để hiển thị
if ($product_id > 0) {
    $sql_product = "SELECT * FROM products WHERE product_id = ?";
    $stmt_product = $conn->prepare($sql_product);
    $stmt_product->bind_param("i", $product_id);
    $stmt_product->execute();
    $result_product = $stmt_product->get_result();
    if ($result_product->num_rows > 0) {
        $product = $result_product->fetch_assoc();
    }
    $stmt_product->close();

    // Lấy first_name và tính toán đánh giá
    $sql_reviews = "SELECT r.comment_text, r.rating, r.created_at, u.first_name 
                    FROM reviews r JOIN users u ON r.user_id = u.user_id 
                    WHERE r.product_id = ? ORDER BY r.created_at DESC";
    $stmt_reviews = $conn->prepare($sql_reviews);
    $stmt_reviews->bind_param("i", $product_id);
    $stmt_reviews->execute();
    $result_reviews = $stmt_reviews->get_result();
    
    $total_rating = 0;
    if ($result_reviews->num_rows > 0) {
        $review_count = $result_reviews->num_rows;
        while ($row = $result_reviews->fetch_assoc()) {
            $reviews[] = $row;
            $total_rating += $row['rating'];
        }
        $average_rating = $total_rating / $review_count;
    }
    $stmt_reviews->close();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?php echo $product ? htmlspecialchars($product['name']) : 'Sản phẩm không tồn tại'; ?></title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <a href="HomeUser.php" class="back-link">← Quay lại</a>

        <?php if ($product): ?>
        <div class="product-detail">
            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <div class="product-info">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="price-container">
                    <?php 
                    $is_vip = ($user_type === 'vip');
                    $has_vip_price = isset($product['vip_price']) && $product['vip_price'] > 0;
                    
                    if ($is_vip && $has_vip_price) {
                        // HIỂN THỊ GIÁ VIP
                        echo '<p class="original-price">Giá gốc: ' . number_format($product['price'], 0, ',', '.') . ' VNĐ</p>';
                        echo '<p class="sale-price vip-price">👑 Giá VIP: ' . number_format($product['vip_price'], 0, ',', '.') . ' VNĐ</p>';
                    } elseif ($product['discount_percentage'] > 0) {
                        // HIỂN THỊ GIÁ SALE
                        $sale_price = $product['price'] * (1 - $product['discount_percentage'] / 100);
                        echo '<p class="original-price">' . number_format($product['price'], 0, ',', '.') . ' VNĐ</p>';
                        echo '<p class="sale-price" style="font-size: 1.8em;">' . number_format($sale_price, 0, ',', '.') . ' VNĐ</p>';
                    } else {
                        // HIỂN THỊ GIÁ GỐC
                        echo '<p class="sale-price" style="font-size: 1.8em;">' . number_format($product['price'], 0, ',', '.') . ' VNĐ</p>';
                    }
                    ?>
                </div>

                <p class="description"><strong>Mô tả:</strong><br><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                <p class="stock"><strong>Số lượng tồn kho:</strong> <?php echo htmlspecialchars($product['stock_quantity']); ?></p>
                
                <form class="add-to-cart-form" id="add-to-cart-form">
                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
                    <label for="quantity">Số lượng:</label>
                    <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo htmlspecialchars($product['stock_quantity']); ?>">
                    <button type="submit">Thêm vào giỏ hàng</button>
                </form>
            </div>
        </div>

        <div class="review-section">
            <h3>Đánh giá & Bình luận</h3>
            
            <div class="review-summary">
                <div class="average-rating"><?php echo number_format($average_rating, 1); ?></div>
                <div class="rating-text">
                    <div class="stars"><?php echo str_repeat('★', round($average_rating)) . str_repeat('☆', 5 - round($average_rating)); ?></div>
                    <p>Dựa trên <?php echo $review_count; ?> đánh giá</p>
                </div>
            </div>

            <?php if ($is_logged_in): ?>
                <div class="review-form">
                    <h4>Để lại đánh giá của bạn</h4>
                    <?php if ($message): ?><p style="color: red;"><?php echo $message; ?></p><?php endif; ?>
                    <form action="product_detail.php?id=<?php echo $product_id; ?>" method="post">
                        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                        <label for="rating">Đánh giá (từ 1 đến 5 sao):</label>
                        <input type="number" id="rating" name="rating" min="1" max="5" required>
                        <label for="comment_text">Bình luận:</label>
                        <textarea id="comment_text" name="comment_text" required placeholder="Sản phẩm này tuyệt vời..."></textarea>
                        <button type="submit">Gửi bình luận</button>
                    </form>
                </div>
            <?php else: ?>
                <p>Vui lòng <a href="login.php">đăng nhập</a> để bình luận và đánh giá.</p>
            <?php endif; ?>

            <div class="review-list">
                <h4>Tất cả bình luận</h4>
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-card">
                            <div class="review-meta">
                                <span class="review-author"><?php echo htmlspecialchars($review['first_name']); ?></span>
                                <span class="review-rating"><?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?></span>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($review['comment_text'])); ?></p>
                            <div class="review-date"><?php echo date('d/m/Y', strtotime($review['created_at'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Chưa có bình luận nào cho sản phẩm này.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php else: ?>
            <p style="text-align: center;">Sản phẩm này không tồn tại hoặc đã bị xóa.</p>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const addToCartForm = document.getElementById('add-to-cart-form');

        if (addToCartForm) {
            addToCartForm.addEventListener('submit', function(event) {
                event.preventDefault();

                const formData = new FormData(this);

                fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    showToast(data.message, data.status);
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Có lỗi xảy ra, vui lòng thử lại.', 'error');
                });
            });
        }

        function showToast(message, status = 'success') {
            const oldToast = document.querySelector('.toast-notification');
            if (oldToast) {
                oldToast.remove();
            }

            const toast = document.createElement('div');
            toast.className = `toast-notification ${status}`;
            toast.textContent = message;
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.classList.add('show');
            }, 100);

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 3000);
        }
    });
    </script>
</body>
</html>