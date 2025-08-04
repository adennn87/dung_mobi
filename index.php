<?php
require_once 'config/database.php';
$page_title = 'Trang chủ';

// Lấy sản phẩm nổi bật
$pdo = getConnection();
$stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     WHERE p.is_featured = TRUE 
                     ORDER BY p.created_at DESC LIMIT 6");
$featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section bg-gradient text-white py-5 bg-info-subtle">
    <div class="container ">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4 text-dark">Chào mừng đến với Dũng Mobi</h1>
                <p class="lead mb-4 text-dark">Sửa chữa điện thoại lấy ngay - DỊCH VỤ CHUYỂN TIỀN - NHẬN TIỀN.</p>
                <a href="products.php" class="btn btn-light btn-lg px-5">
                    <i class="fas fa-shopping-bag me-2"></i>Mua sắm ngay
                </a>
            </div>
            <div class="col-lg-6">
                <img src="https://images.pexels.com/photos/404280/pexels-photo-404280.jpeg" class="img-fluid rounded shadow" alt="Điện thoại">
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5 bg-info-subtle">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-4 mb-4">
                <div class="feature-box p-4">
                    <i class="fas fa-shipping-fast fa-3x text-primary mb-3"></i>
                    <h4>Giao hàng nhanh</h4>
                    <p>Giao hàng tận nơi trong 24 giờ tại TP.Hà Nội</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="feature-box p-4">
                    <i class="fas fa-hand-holding-usd fa-3x text-success mb-3"></i>
                    <h4>Dịch vụ chuyển tiền</h4>
                    <p>Nhận chuyển - rút tiền.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="feature-box p-4">
                    <i class="fas fa-headset fa-3x text-info mb-3"></i>
                    <h4>Hỗ trợ 24/7</h4>
                    <p>Đội ngũ tư vấn chuyên nghiệp hỗ trợ 24/7</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section class="py-5 bg-light bg-info-subtle">
    <div class="container">
        <h2 class="text-center mb-5">Sản phẩm nổi bật</h2>
        <div class="row">
            <?php foreach($featured_products as $product): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card product-card h-100 shadow-sm">
                    <img src="https://images.pexels.com/photos/699122/pexels-photo-699122.jpeg" class="card-img-top" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                        <p class="card-text flex-grow-1"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                        <div class="price-section mb-3">
                            <?php if($product['discount_price']): ?>
                                <span class="price-current text-danger fw-bold"><?php echo number_format($product['discount_price']); ?>đ</span>
                                <span class="price-old text-muted text-decoration-line-through ms-2"><?php echo number_format($product['price']); ?>đ</span>
                            <?php else: ?>
                                <span class="price-current text-primary fw-bold"><?php echo number_format($product['price']); ?>đ</span>
                            <?php endif; ?>
                        </div>
                        <button class="btn btn-primary add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-cart-plus me-2"></i>Thêm vào giỏ
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="products.php" class="btn btn-outline-primary btn-lg">Xem tất cả sản phẩm</a>
        </div>
    </div>
</section>

<!-- Newsletter -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <h3>Đăng ký nhận tin khuyến mãi</h3>
                <p>Nhận thông tin về các sản phẩm mới và chương trình khuyến mãi đặc biệt</p>
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="Nhập email của bạn">
                            <button class="btn btn-light" type="button">Đăng ký</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>