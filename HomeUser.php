<?php
require_once 'db_connect.php';

// Lấy cài đặt số cột từ CSDL
$products_per_row = 4; // Giá trị mặc định
$sql_layout = "SELECT setting_value FROM settings WHERE setting_key = 'products_per_row'";
$result_layout = $conn->query($sql_layout);
if ($result_layout && $result_layout->num_rows > 0) {
    $row = $result_layout->fetch_assoc();
    $products_per_row = intval($row['setting_value']);
}

// Lấy danh sách banner đang hoạt động
$banners = [];
$sql_banners = "SELECT * FROM banners WHERE is_active = 1 ORDER BY display_order ASC";
$result_banners = $conn->query($sql_banners);
if ($result_banners) {
    while($row = $result_banners->fetch_assoc()) {
        $banners[] = $row;
    }
}

// Lấy tất cả các danh mục
$categories_list = [];
$sql_categories = "SELECT category_id, name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories->num_rows > 0) {
    while($row = $result_categories->fetch_assoc()) {
        $categories_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang chủ - Cửa hàng ChungPhone</title>
    <link rel="stylesheet" href="User.css">
</head>
<body>
    <?php include 'header.php'; ?>

    <?php if (!empty($banners)): ?>
    <div class="slider-container">
        <div class="slider-wrapper">
            <?php foreach ($banners as $banner): 
                $final_link = '#';
                switch ($banner['link_type']) {
                    case 'product':
                        if (!empty($banner['link_id'])) $final_link = 'product_detail.php?id=' . $banner['link_id'];
                        break;
                    case 'category':
                        if (!empty($banner['link_id'])) $final_link = 'category.php?id=' . $banner['link_id'];
                        break;
                    case 'custom':
                        $final_link = $banner['link_url'];
                        break;
                }
            ?>
                <div class="slide">
                    <?php if ($banner['link_type'] !== 'none' && $final_link !== '#'): ?>
                        <a href="<?php echo htmlspecialchars($final_link); ?>">
                            <img src="<?php echo htmlspecialchars($banner['image_url']); ?>" alt="<?php echo htmlspecialchars($banner['title']); ?>">
                        </a>
                    <?php else: ?>
                        <img src="<?php echo htmlspecialchars($banner['image_url']); ?>" alt="<?php echo htmlspecialchars($banner['title']); ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="slider-btn prev-btn">&#10094;</button>
        <button class="slider-btn next-btn">&#10095;</button>
        <div class="slider-dots"></div>
    </div>
    <?php endif; ?>

    <div class="container">
        <?php
        if (!empty($categories_list)) {
            foreach ($categories_list as $category) {
                $sql_products = "SELECT 
                                    p.*, 
                                    AVG(r.rating) as average_rating, 
                                    COUNT(r.rating) as review_count
                                 FROM products p
                                 LEFT JOIN reviews r ON p.product_id = r.product_id
                                 WHERE p.category_id = ?
                                 GROUP BY p.product_id
                                 ORDER BY p.created_at DESC 
                                 LIMIT 6";

                $stmt_products = $conn->prepare($sql_products);
                $stmt_products->bind_param("i", $category['category_id']);
                $stmt_products->execute();
                $result_products = $stmt_products->get_result();

                if ($result_products->num_rows > 0) {
                    echo '<div class="category-section">';
                    echo '<h2>' . htmlspecialchars($category['name']) . '</h2>';
                    
                    echo '<div class="product-container" style="grid-template-columns: repeat(' . $products_per_row . ', 1fr);">';

                    while($product = $result_products->fetch_assoc()) {
                        ?>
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
                                        <?php $sale_price = $product['price'] * (1 - $product['discount_percentage'] / 100); ?>
                                        <p class="sale-price"><?php echo number_format($sale_price, 0, ',', '.'); ?> VNĐ</p>
                                    <?php else: ?>
                                        <p class="sale-price"><?php echo number_format($product['price'], 0, ',', '.'); ?> VNĐ</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <a href="product_detail.php?id=<?php echo $product['product_id']; ?>">Xem chi tiết</a>
                        </div>
                        <?php
                    }
                    echo '</div>'; 
                    echo '<div class="view-all-container">';
                    echo '  <a href="category.php?id=' . $category['category_id'] . '" class="view-all-btn">';
                    echo '      Xem tất cả sản phẩm ' . htmlspecialchars($category['name']);
                    echo '  </a>';
                    echo '</div>';
                    echo '</div>';
                }
                $stmt_products->close();
            }
        } else {
            echo "<p style='text-align: center;'>Hiện tại không có danh mục nào để hiển thị.</p>";
        }
        ?>
    </div>

    <?php include 'footer.php'; ?>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const sliderContainer = document.querySelector('.slider-container');
        if (!sliderContainer) return;

        const sliderWrapper = sliderContainer.querySelector('.slider-wrapper');
        const slides = sliderContainer.querySelectorAll('.slide');
        const prevBtn = sliderContainer.querySelector('.prev-btn');
        const nextBtn = sliderContainer.querySelector('.next-btn');
        const dotsContainer = sliderContainer.querySelector('.slider-dots');
        let currentIndex = 0;
        let slideInterval;

        const totalSlides = slides.length;
        if (totalSlides <= 1) {
            if(prevBtn) prevBtn.style.display = 'none';
            if(nextBtn) nextBtn.style.display = 'none';
            if(dotsContainer) dotsContainer.style.display = 'none';
            return;
        }
        
        for (let i = 0; i < totalSlides; i++) {
            const dot = document.createElement('span');
            dot.classList.add('dot');
            dot.addEventListener('click', () => { goToSlide(i); });
            dotsContainer.appendChild(dot);
        }
        const dots = dotsContainer.querySelectorAll('.dot');

        function goToSlide(index) {
            sliderWrapper.style.transform = `translateX(-${index * 100}%)`;
            currentIndex = index;
            updateDots();
            resetInterval();
        }

        function updateDots() {
            dots.forEach((dot, index) => {
                dot.classList.toggle('active', index === currentIndex);
            });
        }

        function showNextSlide() {
            currentIndex = (currentIndex + 1) % totalSlides;
            goToSlide(currentIndex);
        }

        function showPrevSlide() {
            currentIndex = (currentIndex - 1 + totalSlides) % totalSlides;
            goToSlide(currentIndex);
        }

        function startInterval() {
            slideInterval = setInterval(showNextSlide, 5000);
        }

        function resetInterval() {
            clearInterval(slideInterval);
            startInterval();
        }

        nextBtn.addEventListener('click', showNextSlide);
        prevBtn.addEventListener('click', showPrevSlide);

        goToSlide(0);
        startInterval();
    });
    </script>
</body>
</html>
<?php
$conn->close();
?>