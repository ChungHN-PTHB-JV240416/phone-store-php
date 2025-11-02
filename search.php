<?php
require_once 'db_connect.php';

$search_query = '';
$products = [];
$message = '';

if (isset($_GET['query']) && !empty(trim($_GET['query']))) {
    $search_query = trim($_GET['query']);
    
    $sql = "SELECT 
                p.*, 
                AVG(r.rating) as average_rating, 
                COUNT(r.rating) as review_count
            FROM products p
            LEFT JOIN reviews r ON p.product_id = r.product_id
            WHERE p.name LIKE ?
            GROUP BY p.product_id
            ORDER BY p.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $search_param = '%' . $search_query . '%';
    $stmt->bind_param("s", $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    } else {
        $message = "Không tìm thấy sản phẩm nào phù hợp với từ khóa '" . htmlspecialchars($search_query) . "'.";
    }
    $stmt->close();
} else {
    header('Location: HomeUser.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kết quả tìm kiếm cho "<?php echo htmlspecialchars($search_query); ?>"</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Kết quả tìm kiếm cho: "<?php echo htmlspecialchars($search_query); ?>"</h1>
        
        <div class="product-container">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): ?>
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
                <p class="no-products" style="grid-column: 1 / -1;"><?php echo $message; ?></p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>