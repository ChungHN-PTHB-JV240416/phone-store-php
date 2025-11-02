<?php
require_once 'db_connect.php';

$categories_list = [];
$sql_categories = "SELECT category_id, name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories) {
    while ($row = $result_categories->fetch_assoc()) {
        $categories_list[] = $row;
    }
}

$price_ranges = [];
$sql_ranges = "SELECT * FROM price_ranges ORDER BY range_order ASC";
$result_ranges = $conn->query($sql_ranges);
if ($result_ranges) {
    while ($row = $result_ranges->fetch_assoc()) {
        $price_ranges[] = $row;
    }
}

$sql = "SELECT 
            p.*, 
            c.name AS category_name,
            AVG(r.rating) as average_rating, 
            COUNT(r.rating) as review_count
        FROM products p 
        JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN reviews r ON p.product_id = r.product_id
        WHERE 1=1";

$params = [];
$types = "";

if (isset($_GET['category_id']) && $_GET['category_id'] !== '' && ctype_digit($_GET['category_id'])) {
    $sql .= " AND p.category_id = ?";
    $params[] = intval($_GET['category_id']);
    $types .= "i";
}

if (isset($_GET['price_range_id']) && $_GET['price_range_id'] !== '' && ctype_digit($_GET['price_range_id'])) {
    $price_range_id = intval($_GET['price_range_id']);
    $sql_range = "SELECT min_price, max_price FROM price_ranges WHERE range_id = ?";
    $stmt_range = $conn->prepare($sql_range);
    $stmt_range->bind_param("i", $price_range_id);
    $stmt_range->execute();
    $result_range = $stmt_range->get_result();
    if ($result_range && $result_range->num_rows > 0) {
        $range = $result_range->fetch_assoc();
        $sql .= " AND p.price >= ? AND p.price <= ?";
        $params[] = floatval($range['min_price']);
        $params[] = floatval($range['max_price']);
        $types .= "dd";
    }
    $stmt_range->close();
}

$sql .= " GROUP BY p.product_id ORDER BY p.category_id, p.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($types)) {
    $stmt->bind_param($types, ...$params);
}

$products_by_category = [];
if ($stmt && $stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $category_name = $row['category_name'];
        if (!isset($products_by_category[$category_name])) {
            $products_by_category[$category_name] = [];
        }
        $products_by_category[$category_name][] = $row;
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lọc sản phẩm</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Kết quả lọc sản phẩm</h1>

        <div class="filter-section">
            <form action="price_filter.php" method="get">
                <label for="category_id">Thương hiệu:</label>
                <select name="category_id" id="category_id">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($categories_list as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" <?php echo (isset($_GET['category_id']) && $_GET['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="price_range_id">Khoảng giá:</label>
                <select name="price_range_id" id="price_range_id">
                    <option value="">-- Tất cả --</option>
                    <?php foreach ($price_ranges as $range): ?>
                        <option value="<?php echo $range['range_id']; ?>" <?php echo (isset($_GET['price_range_id']) && $_GET['price_range_id'] == $range['range_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($range['range_label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Lọc</button>
            </form>
        </div>

        <?php if (!empty($products_by_category)): ?>
            <?php foreach ($products_by_category as $category_name => $products): ?>
                <div class="category-section">
                    <h2><?php echo htmlspecialchars($category_name); ?></h2>
                    <div class="product-container">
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
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-products">Không có sản phẩm nào phù hợp với tiêu chí lọc.</p>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>