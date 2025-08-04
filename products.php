<?php
require_once 'config/database.php';
$page_title = 'Sản phẩm';
$success = '';
$error = '';

$pdo = getConnection();

// Lấy danh mục
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy sản phẩm với filter
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$price_filter = isset($_GET['price_range']) ? $_GET['price_range'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$sql = "SELECT p.*, c.name as category_name FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if ($category_filter) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
}

if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Price filter
if ($price_filter) {
    $price_ranges = explode('-', $price_filter);
    if (count($price_ranges) == 2) {
        $min_price = (int)$price_ranges[0];
        $max_price = (int)$price_ranges[1];
        $sql .= " AND (COALESCE(p.discount_price, p.price) BETWEEN ? AND ?)";
        $params[] = $min_price;
        $params[] = $max_price;
    }
}

// Sorting
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY COALESCE(p.discount_price, p.price) ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY COALESCE(p.discount_price, p.price) DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'featured':
        $sql .= " ORDER BY p.is_featured DESC, p.created_at DESC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
            <li class="breadcrumb-item active">Sản phẩm</li>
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
        <!-- Sidebar Filters -->
        <div class="col-lg-3 col-md-4 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header">
                    <h5 class="mb-0 text-primary">
                        <i class="fas fa-filter me-2"></i>Bộ lọc
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Search -->
                    <div class="mb-4">
                        <h6 class="mb-3">
                            <i class="fas fa-search me-2"></i>Tìm kiếm
                        </h6>
                        <form method="GET" class="search-form">
                            <?php if($category_filter): ?>
                                <input type="hidden" name="category" value="<?php echo $category_filter; ?>">
                            <?php endif; ?>
                            <?php if($price_filter): ?>
                                <input type="hidden" name="price_range" value="<?php echo $price_filter; ?>">
                            <?php endif; ?>
                            <?php if($sort): ?>
                                <input type="hidden" name="sort" value="<?php echo $sort; ?>">
                            <?php endif; ?>
                        <div class="input-group">
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Tìm kiếm sản phẩm..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        </form>
                    </div>
                    
                    <!-- Categories -->
                    <div class="mb-4">
                        <h6 class="mb-3">
                            <i class="fas fa-list me-2"></i>Danh mục
                        </h6>
                    <div class="list-group mb-4">
                            <a href="products.php<?php echo $search ? '?search=' . urlencode($search) : ''; ?>" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo !$category_filter ? 'active' : ''; ?>">
                                <span><i class="fas fa-th-large me-2"></i>Tất cả sản phẩm</span>
                                <span class="badge bg-primary rounded-pill"><?php echo count($products); ?></span>
                        </a>
                        <?php foreach($categories as $category): ?>
                            <?php
                            $cat_url = "products.php?category=" . $category['id'];
                            if($search) $cat_url .= "&search=" . urlencode($search);
                            if($price_filter) $cat_url .= "&price_range=" . urlencode($price_filter);
                            if($sort) $cat_url .= "&sort=" . urlencode($sort);
                            ?>
                            <a href="<?php echo $cat_url; ?>" 
                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo $category_filter == $category['id'] ? 'active' : ''; ?>">
                                <span>
                                    <i class="fas fa-mobile-alt me-2"></i>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-4">
                        <h6 class="mb-3">
                            <i class="fas fa-dollar-sign me-2"></i>Khoảng giá
                        </h6>
                    <div class="mb-3">
                            <?php
                            $price_ranges = [
                                '0-1000000' => 'Dưới 1 triệu',
                                '1000000-5000000' => '1 - 5 triệu', 
                                '5000000-10000000' => '5 - 10 triệu',
                                '10000000-50000000' => '10 - 50 triệu',
                                '50000000-999999999' => 'Trên 50 triệu'
                            ];
                            ?>
                            <?php foreach($price_ranges as $range => $label): ?>
                                <?php
                                $price_url = "products.php?price_range=" . $range;
                                if($category_filter) $price_url .= "&category=" . $category_filter;
                                if($search) $price_url .= "&search=" . urlencode($search);
                                if($sort) $price_url .= "&sort=" . urlencode($sort);
                                ?>
                        <div class="form-check">
                                    <input class="form-check-input" type="radio" name="price_range" 
                                           value="<?php echo $range; ?>" id="price_<?php echo $range; ?>"
                                           <?php echo $price_filter == $range ? 'checked' : ''; ?>
                                           onchange="window.location.href='<?php echo $price_url; ?>'">
                                    <label class="form-check-label" for="price_<?php echo $range; ?>">
                                        <?php echo $label; ?>
                                    </label>
                        </div>
                            <?php endforeach; ?>
                            
                            <?php if($price_filter): ?>
                                <div class="mt-2">
                                    <?php
                                    $clear_price_url = "products.php";
                                    if($category_filter) $clear_price_url .= "?category=" . $category_filter;
                                    if($search) $clear_price_url .= ($category_filter ? "&" : "?") . "search=" . urlencode($search);
                                    ?>
                                    <a href="<?php echo $clear_price_url; ?>" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-times me-1"></i>Xóa bộ lọc giá
                                    </a>
                                </div>
                            <?php endif; ?>
                    </div>
                    </div>
                    
                    <!-- Clear All Filters -->
                    <?php if($category_filter || $search || $price_filter): ?>
                        <div class="d-grid">
                            <a href="products.php" class="btn btn-outline-danger">
                                <i class="fas fa-eraser me-2"></i>Xóa tất cả bộ lọc
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Products Grid -->
        <div class="col-lg-9 col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1">
                    <?php if($category_filter): ?>
                        <?php
                        $cat_name = '';
                        foreach($categories as $cat) {
                            if($cat['id'] == $category_filter) {
                                $cat_name = $cat['name'];
                                break;
                            }
                        }
                        echo htmlspecialchars($cat_name);
                        ?>
                    <?php else: ?>
                        Tất cả sản phẩm
                    <?php endif; ?>
                        <span class="badge bg-primary ms-2"><?php echo count($products); ?> sản phẩm</span>
                    </h2>
                    <?php if($search): ?>
                        <p class="text-muted mb-0">
                            <i class="fas fa-search me-1"></i>
                            Kết quả tìm kiếm cho: "<strong><?php echo htmlspecialchars($search); ?></strong>"
                        </p>
                    <?php endif; ?>
                </div>
                
                <div class="d-flex align-items-center">
                    <label class="form-label me-2 mb-0">Sắp xếp:</label>
                    <select class="form-select" style="width: auto;" onchange="changeSorting(this.value)">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Mới nhất</option>
                        <option value="featured" <?php echo $sort == 'featured' ? 'selected' : ''; ?>>Nổi bật</option>
                        <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Giá cao đến thấp</option>
                        <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Tên A-Z</option>
                    </select>
                </div>
            </div>
            
            <!-- Active Filters Display -->
            <?php if($category_filter || $search || $price_filter): ?>
                <div class="mb-4">
                    <div class="d-flex flex-wrap gap-2">
                        <?php if($category_filter): ?>
                            <span class="badge bg-primary fs-6">
                                Danh mục: <?php echo htmlspecialchars($cat_name); ?>
                            </span>
                        <?php endif; ?>
                        <?php if($price_filter && isset($price_ranges[$price_filter])): ?>
                            <span class="badge bg-success fs-6">
                                Giá: <?php echo $price_ranges[$price_filter]; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if(empty($products)): ?>
                <!-- No Products Found -->
                <div class="text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-search fa-5x text-muted"></i>
                    </div>
                    <h4 class="text-muted mb-3">Không tìm thấy sản phẩm</h4>
                    <p class="text-muted mb-4">
                        <?php if($search): ?>
                            Không có sản phẩm nào phù hợp với từ khóa "<strong><?php echo htmlspecialchars($search); ?></strong>"
                        <?php else: ?>
                            Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm
                        <?php endif; ?>
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="products.php" class="btn btn-primary">
                            <i class="fas fa-th me-2"></i>Xem tất cả sản phẩm
                        </a>
                        <?php if($search || $category_filter || $price_filter): ?>
                            <a href="products.php" class="btn btn-outline-secondary">
                                <i class="fas fa-eraser me-2"></i>Xóa bộ lọc
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- Products Grid -->
                <div class="row">
                    <?php foreach($products as $product): ?>
                    <div class="col-lg-4 col-md-6 col-sm-6 mb-4">
                        <div class="card product-card h-100 shadow-sm border-0">
                            <div class="position-relative overflow-hidden">
                                <img src="https://images.pexels.com/photos/699122/pexels-photo-699122.jpeg" 
                                     class="card-img-top product-image" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                     style="height: 250px; object-fit: cover;">
                                
                                <!-- Badges -->
                                <div class="position-absolute top-0 end-0 m-2">
                                    <?php if($product['discount_price']): ?>
                                        <span class="badge bg-danger mb-1 d-block">
                                            -<?php echo round((($product['price'] - $product['discount_price']) / $product['price']) * 100); ?>%
                                        </span>
                                    <?php endif; ?>
                                    
                                    <?php if($product['is_featured']): ?>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-star me-1"></i>Nổi bật
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Quick Actions -->
                                <div class="position-absolute top-0 start-0 m-2">
                                    <button class="btn btn-light btn-sm rounded-circle" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#productModal<?php echo $product['id']; ?>"
                                            title="Xem nhanh">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="card-body d-flex flex-column">
                                <!-- Category -->
                                <div class="mb-2">
                                    <span class="badge bg-light text-primary border">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </span>
                                </div>
                                
                                <!-- Product Name -->
                                <h5 class="card-title mb-2">
                                    <?php echo htmlspecialchars($product['name']); ?>
                                </h5>
                                
                                <!-- Description -->
                                <p class="card-text text-muted flex-grow-1 small">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 80)) . '...'; ?>
                                </p>
                                
                                <!-- Stock Status -->
                                <div class="mb-2">
                                    <?php if($product['stock_quantity'] > 0): ?>
                                        <small class="text-success">
                                            <i class="fas fa-check-circle me-1"></i>
                                            Còn hàng (<?php echo $product['stock_quantity']; ?>)
                                        </small>
                                    <?php else: ?>
                                        <small class="text-danger">
                                            <i class="fas fa-times-circle me-1"></i>
                                            Hết hàng
                                        </small>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Price -->
                                <div class="price-section mb-3">
                                    <?php if($product['discount_price']): ?>
                                        <div class="d-flex align-items-center">
                                            <span class="price-current text-danger fw-bold fs-5 me-2">
                                                <?php echo number_format($product['discount_price']); ?>đ
                                            </span>
                                            <span class="price-old text-muted text-decoration-line-through small">
                                                <?php echo number_format($product['price']); ?>đ
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <span class="price-current text-primary fw-bold fs-5">
                                            <?php echo number_format($product['price']); ?>đ
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Actions -->
                                <div class="d-grid gap-2">
                                    <?php if($product['stock_quantity'] > 0): ?>
                                        <button class="btn btn-primary add-to-cart" 
                                                data-product-id="<?php echo $product['id']; ?>">
                                            <i class="fas fa-cart-plus me-2"></i>Thêm vào giỏ
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-secondary" disabled>
                                            <i class="fas fa-ban me-2"></i>Hết hàng
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product Detail Modal -->
                    <div class="modal fade" id="productModal<?php echo $product['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <img src="https://images.pexels.com/photos/699122/pexels-photo-699122.jpeg" 
                                                 class="img-fluid rounded shadow" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <span class="badge bg-primary fs-6">
                                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                                </span>
                                                <?php if($product['is_featured']): ?>
                                                    <span class="badge bg-warning text-dark fs-6 ms-1">
                                                        <i class="fas fa-star me-1"></i>Nổi bật
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Price -->
                                            <div class="price-section mb-3">
                                                <?php if($product['discount_price']): ?>
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="price-current text-danger fw-bold fs-3 me-3">
                                                            <?php echo number_format($product['discount_price']); ?>đ
                                                        </span>
                                                        <span class="price-old text-muted text-decoration-line-through fs-5">
                                                            <?php echo number_format($product['price']); ?>đ
                                                        </span>
                                                    </div>
                                                    <div class="text-success">
                                                        <i class="fas fa-tag me-1"></i>
                                                        Tiết kiệm: <?php echo number_format($product['price'] - $product['discount_price']); ?>đ
                                                    </div>
                                                <?php else: ?>
                                                    <span class="price-current text-primary fw-bold fs-3">
                                                        <?php echo number_format($product['price']); ?>đ
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Description -->
                                            <div class="mb-3">
                                                <h6>Mô tả sản phẩm:</h6>
                                                <p class="text-muted"><?php echo htmlspecialchars($product['description']); ?></p>
                                            </div>
                                            
                                            <!-- Stock -->
                                            <div class="mb-4">
                                                <?php if($product['stock_quantity'] > 0): ?>
                                                    <div class="text-success">
                                                        <i class="fas fa-check-circle me-1"></i>
                                                        <strong>Còn hàng</strong> - <?php echo $product['stock_quantity']; ?> sản phẩm có sẵn
                                                    </div>
                                                <?php else: ?>
                                                    <div class="text-danger">
                                                        <i class="fas fa-times-circle me-1"></i>
                                                        <strong>Hết hàng</strong> - Sẽ có hàng sớm
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Actions -->
                                            <div class="d-grid gap-2">
                                                <?php if($product['stock_quantity'] > 0): ?>
                                                    <button class="btn btn-primary btn-lg add-to-cart" 
                                                            data-product-id="<?php echo $product['id']; ?>">
                                                        <i class="fas fa-cart-plus me-2"></i>Thêm vào giỏ hàng
                                                    </button>
                                                    <button class="btn btn-outline-success">
                                                        <i class="fas fa-bolt me-2"></i>Mua ngay
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-primary" disabled>
                                                        <i class="fas fa-bell me-2"></i>Thông báo khi có hàng
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <nav class="mt-5" aria-label="Product pagination">
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled">
                            <span class="page-link">
                                <i class="fas fa-chevron-left me-1"></i>Trước
                            </span>
                        </li>
                        <li class="page-item active">
                            <span class="page-link">1</span>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="#">2</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="#">3</a>
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="#">
                                Sau<i class="fas fa-chevron-right ms-1"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function changeSorting(sortValue) {
    const url = new URL(window.location);
    url.searchParams.set('sort', sortValue);
    window.location.href = url.toString();
}
</script>

<?php include 'includes/footer.php'; ?>