<?php
require_once 'config/database.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=cart.php');
    exit;
}

$page_title = 'Giỏ hàng';
$pdo = getConnection();
$success = '';
$error = '';

// Xử lý các action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cập nhật giỏ hàng
    if (isset($_POST['update_cart']) && isset($_POST['quantities']) && is_array($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $cart_id => $quantity) {
            $cart_id = (int)$cart_id;
            $quantity = (int)$quantity;

            if ($quantity > 0) {
                $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$quantity, $cart_id, $_SESSION['user_id']]);
            } else {
                $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $stmt->execute([$cart_id, $_SESSION['user_id']]);
            }
        }
        $success = 'Cập nhật giỏ hàng thành công!';
    }
    
    // Xóa sản phẩm
    if (isset($_POST['remove_item'])) {
        $cart_id = (int)$_POST['cart_id'];
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $_SESSION['user_id']]);
        $success = 'Đã xóa sản phẩm khỏi giỏ hàng!';
    }
    
    // Xử lý thanh toán
    if (isset($_POST['checkout'])) {
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $payment_method = $_POST['payment_method'];
        $notes = trim($_POST['notes']);
        
        if (empty($full_name) || empty($phone) || empty($address)) {
            $error = 'Vui lòng điền đầy đủ thông tin giao hàng';
        } else {
            // Lấy giỏ hàng hiện tại
            $stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.discount_price, p.stock_quantity 
                                   FROM cart c 
                                   JOIN products p ON c.product_id = p.id 
                                   WHERE c.user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($cart_items)) {
                $error = 'Giỏ hàng trống';
            } else {
                // Tính tổng tiền
                $total = 0;
                foreach ($cart_items as $item) {
                    $price = $item['discount_price'] ?: $item['price'];
                    $total += $price * $item['quantity'];
                }
                
                try {
                    $pdo->beginTransaction();
                    
                    // Tạo đơn hàng
                    $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, notes, full_name, phone) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $total, $address, $payment_method, $notes, $full_name, $phone]);
                    $order_id = $pdo->lastInsertId();
                    
                    // Thêm chi tiết đơn hàng
                    foreach ($cart_items as $item) {
                        $price = $item['discount_price'] ?: $item['price'];
                        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $price]);
                        
                        // Cập nhật tồn kho
                        $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                        $stmt->execute([$item['quantity'], $item['product_id']]);
                    }
                    
                    // Xóa giỏ hàng
                    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    
                    $pdo->commit();
                    
                    // Chuyển hướng đến trang xác nhận
                    header('Location: order_success.php?order_id=' . $order_id);
                    exit;
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Có lỗi xảy ra khi đặt hàng: ' . $e->getMessage();
                }
            }
        }
    }
}

// Lấy sản phẩm trong giỏ hàng
$stmt = $pdo->prepare("SELECT c.*, p.name, p.price, p.discount_price, p.image, p.stock_quantity
                       FROM cart c 
                       JOIN products p ON c.product_id = p.id 
                       WHERE c.user_id = ? 
                       ORDER BY c.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $price = $item['discount_price'] ?: $item['price'];
    $total += $price * $item['quantity'];
    $total_items += $item['quantity'];
}

// Lấy thông tin user để điền sẵn form
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="products.php">Sản phẩm</a></li>
            <li class="breadcrumb-item active">Giỏ hàng</li>
        </ol>
    </nav>

    <!-- Alert Messages -->
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="fas fa-shopping-cart me-2 text-primary"></i>
                    Giỏ hàng của bạn
                    <?php if(!empty($cart_items)): ?>
                        <span class="badge bg-primary ms-2"><?php echo $total_items; ?> sản phẩm</span>
                    <?php endif; ?>
                </h2>
                <?php if(!empty($cart_items)): ?>
                    <a href="products.php" class="btn btn-outline-primary">
                        <i class="fas fa-plus me-2"></i>Thêm sản phẩm
                    </a>
                <?php endif; ?>
            </div>
            
            <?php if (empty($cart_items)): ?>
                <!-- Empty Cart -->
                <div class="text-center py-5">
                    <div class="empty-cart-icon mb-4">
                        <i class="fas fa-shopping-cart fa-5x text-muted"></i>
                    </div>
                    <h3 class="text-muted mb-3">Giỏ hàng trống</h3>
                    <p class="text-muted mb-4">Hãy khám phá các sản phẩm tuyệt vời của chúng tôi</p>
                    <a href="products.php" class="btn btn-primary btn-lg px-5">
                        <i class="fas fa-shopping-bag me-2"></i>Khám phá ngay
                    </a>
                </div>
            <?php else: ?>
                <!-- Cart Content -->
                <div class="row">
                    <!-- Cart Items -->
                    <div class="col-lg-8 mb-4">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white border-bottom">
                                <h5 class="mb-0 text-dark">
                                    <i class="fas fa-list me-2"></i>Sản phẩm đã chọn
                                </h5>
                            </div>
                            <div class="card-body p-0">
                                <form method="POST" id="cartForm">
                                    <?php foreach ($cart_items as $index => $item): ?>
                                        <?php $price = $item['discount_price'] ?: $item['price']; ?>
                                        <div class="cart-item p-4 <?php echo $index < count($cart_items) - 1 ? 'border-bottom' : ''; ?>">
                                            <div class="row align-items-center">
                                                <!-- Product Image & Info -->
                                                <div class="col-md-6">
                                                    <div class="d-flex align-items-center">
                                                        <div class="product-image me-3">
                                                            <img src="https://images.pexels.com/photos/699122/pexels-photo-699122.jpeg" 
                                                                 class="img-fluid rounded" 
                                                                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                                                                 style="width: 80px; height: 80px; object-fit: cover;">
                                                        </div>
                                                        <div class="product-info">
                                                            <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                            <div class="price-info">
                                                                <?php if ($item['discount_price']): ?>
                                                                    <span class="text-danger fw-bold fs-6"><?php echo number_format($price); ?>đ</span>
                                                                    <small class="text-muted text-decoration-line-through ms-2"><?php echo number_format($item['price']); ?>đ</small>
                                                                <?php else: ?>
                                                                    <span class="text-primary fw-bold fs-6"><?php echo number_format($price); ?>đ</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <small class="text-muted">
                                                                <i class="fas fa-box me-1"></i>Còn lại: <?php echo $item['stock_quantity']; ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Quantity Controls -->
                                                <div class="col-md-3">
                                                    <div class="quantity-controls">
                                                        <label class="form-label small text-muted">Số lượng</label>
                                                        <div class="input-group input-group-sm">
                                                            <button class="btn btn-outline-secondary" type="button" onclick="decreaseQuantity(<?php echo $item['id']; ?>)">
                                                                <i class="fas fa-minus"></i>
                                                            </button>
                                                            <input type="number" 
                                                                   class="form-control text-center" 
                                                                   name="quantities[<?php echo $item['id']; ?>]" 
                                                                   value="<?php echo $item['quantity']; ?>" 
                                                                   min="1" 
                                                                   max="<?php echo $item['stock_quantity']; ?>"
                                                                   id="quantity-<?php echo $item['id']; ?>"
                                                                   onchange="updateItemTotal(<?php echo $item['id']; ?>, <?php echo $price; ?>)">
                                                            <button class="btn btn-outline-secondary" type="button" onclick="increaseQuantity(<?php echo $item['id']; ?>, <?php echo $item['stock_quantity']; ?>)">
                                                                <i class="fas fa-plus"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Item Total & Remove -->
                                                <div class="col-md-3">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <small class="text-muted d-block">Thành tiền</small>
                                                            <span class="fw-bold text-primary fs-6" id="item-total-<?php echo $item['id']; ?>">
                                                                <?php echo number_format($price * $item['quantity']); ?>đ
                                                            </span>
                                                        </div>
                                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeItem(<?php echo $item['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <!-- Cart Actions -->
                                    <div class="card-footer bg-light">
                                        <div class="d-flex justify-content-between">
                                            <button type="submit" name="update_cart" class="btn btn-secondary">
                                                <i class="fas fa-sync me-2"></i>Cập nhật giỏ hàng
                                            </button>
                                            <a href="products.php" class="btn btn-outline-primary">
                                                <i class="fas fa-arrow-left me-2"></i>Tiếp tục mua sắm
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Order Summary & Checkout -->
                    <div class="col-lg-4">
                        <div class="sticky-top" style="top: 20px;">
                            <!-- Order Summary -->
                            <div class="card shadow-sm border-0 mb-4">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">
                                        <i class="fas fa-receipt me-2"></i>Tóm tắt đơn hàng
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="order-summary">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Tạm tính (<?php echo $total_items; ?> sản phẩm):</span>
                                            <span id="subtotal"><?php echo number_format($total); ?>đ</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Phí vận chuyển:</span>
                                            <span class="text-success fw-bold">Miễn phí</span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-3">
                                            <span>Giảm giá:</span>
                                            <span class="text-success" id="discount">0đ</span>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between mb-4">
                                            <strong class="fs-5">Tổng cộng:</strong>
                                            <strong class="text-primary fs-5" id="total"><?php echo number_format($total); ?>đ</strong>
                                        </div>
                                        
                                        <button class="btn btn-success w-100 btn-lg mb-3" data-bs-toggle="modal" data-bs-target="#checkoutModal">
                                            <i class="fas fa-credit-card me-2"></i>Tiến hành thanh toán
                                        </button>
                                        
                                        <div class="text-center">
                                            <small class="text-muted">
                                                <i class="fas fa-shield-alt me-1"></i>
                                                Thanh toán an toàn và bảo mật 100%
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Voucher -->
                            <div class="card shadow-sm border-0">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">
                                        <i class="fas fa-ticket-alt me-2"></i>Mã giảm giá
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="input-group">
                                        <input type="text" class="form-control" placeholder="Nhập mã giảm giá" id="voucherCode">
                                        <button class="btn btn-outline-primary" type="button" onclick="applyVoucher()">
                                            <i class="fas fa-check me-1"></i>Áp dụng
                                        </button>
                                    </div>
                                    <small class="text-muted mt-2 d-block">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Nhập mã để được giảm giá đặc biệt
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Checkout Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="checkoutModalLabel">
                    <i class="fas fa-credit-card me-2"></i>Thông tin thanh toán
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="checkoutForm">
                <div class="modal-body">
                    <div class="row">
                        <!-- Shipping Information -->
                        <div class="col-md-8">
                            <h6 class="mb-3 text-primary">
                                <i class="fas fa-shipping-fast me-2"></i>Thông tin giao hàng
                            </h6>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Họ và tên <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="full_name" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Số điện thoại <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control" name="phone" 
                                           value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Địa chỉ giao hàng <span class="text-danger">*</span></label>
                                <textarea class="form-control" name="address" rows="3" required 
                                          placeholder="Nhập địa chỉ chi tiết (số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố)"><?php echo htmlspecialchars($user['address']); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Ghi chú đơn hàng</label>
                                <textarea class="form-control" name="notes" rows="2" 
                                          placeholder="Ghi chú thêm về đơn hàng (tùy chọn)"></textarea>
                            </div>
                        </div>
                        
                        <!-- Order Summary -->
                        <div class="col-md-4">
                            <h6 class="mb-3 text-primary">
                                <i class="fas fa-receipt me-2"></i>Đơn hàng của bạn
                            </h6>
                            
                            <div class="checkout-summary p-3 bg-light rounded">
                                <?php foreach ($cart_items as $item): ?>
                                    <?php $price = $item['discount_price'] ?: $item['price']; ?>
                                    <div class="d-flex justify-content-between mb-2 small">
                                        <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                                        <span><?php echo number_format($price * $item['quantity']); ?>đ</span>
                                    </div>
                                <?php endforeach; ?>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between fw-bold">
                                    <span>Tổng cộng:</span>
                                    <span class="text-primary"><?php echo number_format($total); ?>đ</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Payment Methods -->
                    <div class="mt-4">
                        <h6 class="mb-3 text-primary">
                            <i class="fas fa-credit-card me-2"></i>Phương thức thanh toán
                        </h6>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-check payment-option">
                                    <input class="form-check-input" type="radio" name="payment_method" value="cod" id="cod" checked>
                                    <label class="form-check-label w-100" for="cod">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-money-bill-wave text-success me-3 fs-4"></i>
                                            <div>
                                                <strong>Thanh toán khi nhận hàng (COD)</strong>
                                                <small class="d-block text-muted">Thanh toán bằng tiền mặt khi nhận hàng</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <div class="form-check payment-option">
                                    <input class="form-check-input" type="radio" name="payment_method" value="bank" id="bank">
                                    <label class="form-check-label w-100" for="bank">
                                        <div class="d-flex align-items-center">
                                            <i class="fas fa-university text-primary me-3 fs-4"></i>
                                            <div>
                                                <strong>Chuyển khoản ngân hàng</strong>
                                                <small class="d-block text-muted">Chuyển khoản trước khi giao hàng</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Bank Info (hidden by default) -->
                        <div id="bankInfo" class="alert alert-info" style="display: none;">
                            <h6><i class="fas fa-info-circle me-2"></i>Thông tin chuyển khoản:</h6>
                            <p class="mb-1"><strong>Ngân hàng:</strong> Techcombank</p>
                            <p class="mb-1"><strong>Số tài khoản:</strong> 1234567890</p>
                            <p class="mb-1"><strong>Chủ tài khoản:</strong> DUNG MOBI</p>
                            <p class="mb-0"><strong>Nội dung:</strong> Thanh toan don hang [Mã đơn hàng]</p>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Hủy
                    </button>
                    <button type="submit" name="checkout" class="btn btn-success btn-lg">
                        <i class="fas fa-check me-2"></i>Xác nhận đặt hàng
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Remove Item Modal -->
<div class="modal fade" id="removeItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Bạn có chắc chắn muốn xóa sản phẩm này khỏi giỏ hàng?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="cart_id" id="removeItemId">
                    <button type="submit" name="remove_item" class="btn btn-danger">Xóa</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>