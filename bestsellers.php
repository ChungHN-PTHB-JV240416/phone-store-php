<?php
require_once 'db_connect.php';

$bestsellers = [];
$sql = "SELECT 
            p.*, 
            SUM(oi.quantity) AS total_sold,
            AVG(r.rating) as average_rating, 
            COUNT(DISTINCT r.review_id) as review_count
        FROM products p
        LEFT JOIN order_items oi ON p.product_id = oi.product_id
        LEFT JOIN reviews r ON p.product_id = r.product_id
        WHERE oi.order_id IS NOT NULL
        GROUP BY p.product_id
        ORDER BY total_sold DESC
        LIMIT 12";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $bestsellers[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Sản phẩm Bán chạy nhất - ChungPhone</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Sản phẩm Bán chạy nhất</h1>
        <div class="product-container">
            <?php if (!empty($bestsellers)): ?>
                <?php foreach ($bestsellers as $product): ?>
                    <div class="product-card">
                        <div class="content">
                            <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            
                            <p class="product-description"><?php
                                $desc = $product['description'];
                                echo htmlspecialchars(strlen($desc) > 80 ? substr($desc, 0, 80) . '...' : $desc);
                            ?></p>
                            
                            <div class="product-rating">
                                <?php if ($product['review_count'] > 0): ?>
                                    <span class="stars"><?php echo str_repeat('★', round($product['average_rating'])) . str_repeat('☆', 5 - round($product['average_rating'])); ?></span>
                                    <span class="review-count">(<?php echo $product['review_count']; ?>)</span>
                                <?php else: ?>
                                    <span class="no-reviews">Chưa có đánh giá</span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="price-container">
                                <?php if ($product['discount_percentage'] > 0): ?>
                                    <p class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                                    <p class="sale-price"><?php echo number_format($product['price'] * (1 - $product['discount_percentage'] / 100), 0, ',', '.'); ?> VNĐ</p>
                                <?php else: ?>
                                    <p class="sale-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="product_detail.php?id=<?php echo $product['product_id']; ?>">Xem chi tiết</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="no-products" style="grid-column: 1 / -1;">Hiện tại không có dữ liệu sản phẩm bán chạy.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>