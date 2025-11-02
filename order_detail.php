<?php
require_once 'db_connect.php';

$product = null;
$reviews = [];
$average_rating = 0;
$message = '';
$is_logged_in = isset($_SESSION['user_id']);

if (isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $sql_product = "SELECT * FROM products WHERE product_id = ?";
    $stmt_product = $conn->prepare($sql_product);
    $stmt_product->bind_param("i", $product_id);
    $stmt_product->execute();
    $result_product = $stmt_product->get_result();
    if ($result_product->num_rows > 0) {
        $product = $result_product->fetch_assoc();
    }
    $stmt_product->close();

    $sql_reviews_and_avg = "SELECT r.comment_text, r.rating, r.created_at, u.username, AVG(r.rating) OVER() AS average_rating_val FROM reviews r JOIN users u ON r.user_id = u.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC";
    $stmt_reviews = $conn->prepare($sql_reviews_and_avg);
    $stmt_reviews->bind_param("i", $product_id);
    $stmt_reviews->execute();
    $result_reviews = $stmt_reviews->get_result();
    
    if ($result_reviews->num_rows > 0) {
        while ($row = $result_reviews->fetch_assoc()) {
            $reviews[] = $row;
            if ($average_rating === 0) {
                $average_rating = $row['average_rating_val'];
            }
        }
    }
    $stmt_reviews->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text']) && $is_logged_in) {
    $comment_text = $_POST['comment_text'];
    $rating = $_POST['rating'];
    $user_id = $_SESSION['user_id'];
    $product_id_post = $_POST['product_id'];
    if (empty($comment_text) || empty($rating)) {
        $message = "Vui lòng nhập bình luận và đánh giá.";
    } else {
        $sql_insert = "INSERT INTO reviews (product_id, user_id, comment_text, rating) VALUES (?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($sql_insert);
        $stmt_insert->bind_param("iisi", $product_id_post, $user_id, $comment_text, $rating);
        if ($stmt_insert->execute()) {
            $message = "Bình luận của bạn đã được gửi thành công!";
            header("Location: product_detail.php?id=" . $product_id_post);
            exit;
        } else {
            $message = "Có lỗi xảy ra khi gửi bình luận.";
        }
        $stmt_insert->close();
    }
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
        <?php if ($product): ?>
        <div class="product-detail">
            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <div class="product-info">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                <div class="price-container">
                    <?php if ($product['discount_percentage'] > 0): ?>
                        <p class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                        <?php $sale_price = $product['price'] * (1 - $product['discount_percentage'] / 100); ?>
                        <p class="sale-price"><?php echo number_format($sale_price, 0, ',', '.'); ?> VNĐ</p>
                    <?php else: ?>
                        <p class="sale-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                    <?php endif; ?>
                </div>
                <p class="description"><strong>Mô tả:</strong> <?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                <p class="stock"><strong>Số lượng tồn kho:</strong> <?php echo htmlspecialchars($product['stock_quantity']); ?></p>
                
                <form class="add-to-cart-form" action="add_to_cart.php" method="post">
                    <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
                    <label for="quantity">Số lượng:</label>
                    <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo htmlspecialchars($product['stock_quantity']); ?>">
                    <button type="submit">Thêm vào giỏ hàng</button>
                </form>
            </div>
        </div>

        <div class="review-section">
            <h3>Bình luận và Đánh giá</h3>
            <?php if (!empty($reviews)): ?>
                <p><strong>Điểm trung bình:</strong> <?php echo number_format($average_rating, 1); ?> / 5 sao</p>
            <?php else: ?>
                <p>Chưa có đánh giá nào.</p>
            <?php endif; ?>

            <?php if ($is_logged_in): ?>
                <div class="review-form">
                    <h4>Viết bình luận của bạn</h4>
                    <?php if ($message): ?>
                        <p style="color: green;"><?php echo $message; ?></p>
                    <?php endif; ?>
                    <form action="product_detail.php?id=<?php echo $product_id; ?>" method="post">
                        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                        <label for="rating">Đánh giá:</label>
                        <input type="number" id="rating" name="rating" min="1" max="5" required>
                        <label for="comment_text">Bình luận:</label>
                        <textarea id="comment_text" name="comment_text" required></textarea>
                        <button type="submit">Gửi bình luận</button>
                    </form>
                </div>
            <?php else: ?>
                <p>Vui lòng <a href="login.php">đăng nhập</a> để bình luận và đánh giá.</p>
            <?php endif; ?>

            <h4>Các bình luận khác</h4>
            <?php if (!empty($reviews)): ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="review">
                        <div class="review-meta">
                            <strong><?php echo htmlspecialchars($review['username']); ?></strong>
                            <span class="review-rating">Đánh giá: <?php echo htmlspecialchars($review['rating']); ?> sao</span>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($review['comment_text'])); ?></p>
                        <small>Ngày: <?php echo htmlspecialchars($review['created_at']); ?></small>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Chưa có bình luận nào cho sản phẩm này.</p>
            <?php endif; ?>
        </div>
        <a href="HomeUser.php" class="back-link">Quay lại trang chủ</a>
        <?php else: ?>
            <p style="text-align: center;">Sản phẩm này không tồn tại.</p>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>