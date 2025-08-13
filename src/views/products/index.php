<?php
// Include template renderer
require_once __DIR__ . '/../../helpers/TemplateRenderer.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $selected_category ? $selected_category->getName() : 'All Products' ?> - Product Catalog</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 sidebar-wrapper">
                <div class="sidebar sticky-sidebar">
                    <div class="sidebar-header">
                        <h4><i class="fas fa-list"></i> Categories</h4>
                    </div>
                    
                    <div class="category-list">
                        <!-- All Products -->
                        <div class="category-item <?= !$category_id ? 'active' : '' ?>">
                            <a href="?category=" class="category-link" data-category="">
                                <span class="category-name">All Products</span>
                                <span class="badge bg-primary"><?= $total_all_products ?></span>
                            </a>
                        </div>
                        
                        <!-- Categories using template -->
                        <?= TemplateRenderer::categoryList($categories, $category_id) ?>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 main-content">
                <!-- Header -->
                <div class="content-header">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h2 class="page-title">
                                <?= $selected_category ? htmlspecialchars($selected_category->getName()) : 'All Products' ?>
                                <small class="text-muted">(<?= $total_products ?> products)</small>
                            </h2>
                        </div>
                        <div class="col-md-6">
                            <!-- Live Search Bar -->
                            <?php include __DIR__ . '/../templates/search-bar.php'; ?>
                        </div>
                    </div>
                    
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <!-- Search results info will be shown here -->
                            <div id="searchResultsInfo" class="search-results-info" style="display: none;">
                                <i class="fas fa-search me-2"></i>
                                <span id="searchResultsText">Search results</span>
                                <button class="btn btn-sm btn-link" id="clearSearchResultsBtn">
                                    <i class="fas fa-times me-1"></i>Clear
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="sort-controls">
                                <label for="sortSelect" class="form-label">Sort by:</label>
                                <select class="form-select" id="sortSelect">
                                    <option value="name" <?= $current_sort == 'name' ? 'selected' : '' ?>>Alphabetically</option>
                                    <option value="price_asc" <?= $current_sort == 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                                    <option value="price_desc" <?= $current_sort == 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                                    <option value="newest" <?= $current_sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Products Grid -->
                <div class="products-container">
                    <div class="row" id="productsGrid">
                        <!-- Products using template -->
                        <?= TemplateRenderer::productGrid($products) ?>
                    </div>
                    
                    <!-- Loading indicator -->
                    <div class="text-center d-none" id="loadingIndicator">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    
                    <!-- No products message -->
                    <?php if (empty($products)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No products found</h4>
                        <p class="text-muted">Try selecting a different category or check back later.</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Pagination Controls (Load More + Traditional Pagination) -->
                <?= TemplateRenderer::paginationControls($current_page, $total_pages, $total_products, true) ?>
            </div>
        </div>
    </div>
    
    <!-- Product Modal -->
    <div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="productModalLabel">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="productModalBody">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success" id="confirmPurchase">
                        <i class="fas fa-check"></i> Confirm Purchase
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="assets/js/app.js"></script>
    <script src="assets/js/live-search.js"></script>
    
    <script>
        // Pass PHP data to JavaScript
        window.appData = {
            currentCategory: <?= json_encode($category_id) ?>,
            currentSort: <?= json_encode($current_sort) ?>,
            currentPage: <?= json_encode($current_page) ?>,
            totalPages: <?= json_encode($total_pages) ?>
        };
    </script>
</body>
</html>
