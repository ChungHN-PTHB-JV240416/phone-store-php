<?php
// Kết nối CSDL
require_once 'db_connect.php';

// Xử lý các yêu cầu POST từ form
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_supplier'])) {
        // Thêm nhà cung cấp mới
        $name = $_POST['name'];
        $contact_person = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];

        $sql = "INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssss", $name, $contact_person, $phone, $email, $address);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['edit_supplier'])) {
        // Sửa thông tin nhà cung cấp
        $supplier_id = $_POST['supplier_id'];
        $name = $_POST['name'];
        $contact_person = $_POST['contact_person'];
        $phone = $_POST['phone'];
        $email = $_POST['email'];
        $address = $_POST['address'];
        
        $sql = "UPDATE suppliers SET name=?, contact_person=?, phone=?, email=?, address=? WHERE supplier_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssi", $name, $contact_person, $phone, $email, $address, $supplier_id);
        $stmt->execute();
        $stmt->close();
    } elseif (isset($_POST['delete_supplier'])) {
        // Xóa nhà cung cấp
        $supplier_id = $_POST['supplier_id'];
        
        $sql = "DELETE FROM suppliers WHERE supplier_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $supplier_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: admin_suppliers.php");
    exit();
}

// Lấy danh sách nhà cung cấp để hiển thị
$sql = "SELECT * FROM suppliers ORDER BY created_at DESC";
$result = $conn->query($sql);
$suppliers = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $suppliers[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Nhà cung cấp - PhoneChung</title>
   <link rel="stylesheet" href="admin_style.css">
</head>
<body>
    <div class="sidebar">
        <h2>Admin Panel</h2>
        <nav class="sidebar-nav">
            <a href="admin_dashboard.php" class="active">Bảng điều khiển</a>
           <a href="admin_products.php" class="active">Quản lý Sản phẩm</a>
           <a href="admin_categories.php" class="active">Quản lý Danh mục</a>
           <a href="admin_vouchers.php" class="active">Quản lý Mã giảm giá</a>
           <a href="admin_orders.php" class="active">Quản lý Đơn hàng</a>
           <a href="admin_users.php" class="active">Quản lý Người dùng</a>
           <a href="admin_suppliers.php" class="active">Quản lý Nhà cung cấp</a> 
           <a href="admin_settings.php" class="active">Quản lý Giao diện</a>
           <a href="admin_reports_sales.php" class="active">Báo cáo Doanh thu</a>
           <a href="admin_reports_inventory.php" class="active">Báo cáo Tồn kho</a>
           <a href="admin_reports_bestsellers.php" class="active">Báo cáo Bán chạy</a>
                      <a href="admin_banners.php" class="active">Quản lý Banner</a>
        </nav>
        <div class="sidebar-footer">
        <a href="logout.php">Đăng xuất</a>
    </div>
    </div>
    <div class="main-content">
        <div class="container">
            <h2>Quản lý Nhà cung cấp</h2>

            <div class="form-section">
                <h3>Thêm Nhà cung cấp mới</h3>
                <form action="admin_suppliers.php" method="POST">
                    <input type="hidden" name="supplier_id" id="supplier_id">
                    <label for="name">Tên nhà cung cấp:</label>
                    <input type="text" name="name" id="name" required>
                    <label for="contact_person">Người liên hệ:</label>
                    <input type="text" name="contact_person" id="contact_person">
                    <label for="phone">Số điện thoại:</label>
                    <input type="text" name="phone" id="phone">
                    <label for="email">Email:</label>
                    <input type="email" name="email" id="email">
                    <label for="address">Địa chỉ:</label>
                    <textarea name="address" id="address"></textarea>
                    <button type="submit" name="add_supplier" id="form-button">Thêm Nhà cung cấp</button>
                </form>
            </div>
            
            <h3>Danh sách Nhà cung cấp</h3>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên</th>
                        <th>Người liên hệ</th>
                        <th>Số điện thoại</th>
                        <th>Email</th>
                        <th>Địa chỉ</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($suppliers as $supplier): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($supplier['supplier_id']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['name']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['contact_person']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['phone']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['email']); ?></td>
                        <td><?php echo htmlspecialchars($supplier['address']); ?></td>
                        <td class="action-buttons">
                            <button class="edit-btn" onclick="editSupplier(<?php echo htmlspecialchars(json_encode($supplier)); ?>)">Sửa</button>
                            <form action="admin_suppliers.php" method="POST" style="display:inline-block;">
                                <input type="hidden" name="supplier_id" value="<?php echo htmlspecialchars($supplier['supplier_id']); ?>">
                                <button type="submit" name="delete_supplier" class="delete-btn" onclick="return confirm('Bạn có chắc chắn muốn xóa nhà cung cấp này không?');">Xóa</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($suppliers)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Không có nhà cung cấp nào.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        function editSupplier(supplier) {
            document.getElementById('supplier_id').value = supplier.supplier_id;
            document.getElementById('name').value = supplier.name;
            document.getElementById('contact_person').value = supplier.contact_person;
            document.getElementById('phone').value = supplier.phone;
            document.getElementById('email').value = supplier.email;
            document.getElementById('address').value = supplier.address;
            
            document.getElementById('form-button').name = 'edit_supplier';
            document.getElementById('form-button').textContent = 'Cập nhật Nhà cung cấp';
            document.querySelector('.form-section h3').textContent = 'Sửa thông tin Nhà cung cấp';
        }
    </script>
</body>
</html>