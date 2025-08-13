<?php
/**
 * Product Card Template
 * Variables available: $product
 */
?>
<div class="col-lg-4 col-md-6 mb-4">
    <div class="product-card">
        <div class="product-image">
            <img src="<?= htmlspecialchars($product['image']) ?>" 
                 alt="<?= htmlspecialchars($product['name']) ?>" 
                 class="img-fluid"
                 onerror="this.src='assets/images/placeholder-product.svg'">
        </div>
        <div class="product-info">
            <h5 class="product-title"><?= htmlspecialchars($product['name']) ?></h5>
            <p class="product-category text-muted">
                <i class="fas fa-tag"></i> <?= htmlspecialchars($product['category_name']) ?>
            </p>
            <div class="product-price">
                <span class="price">$<?= number_format($product['price'], 2) ?></span>
            </div>
            <div class="product-date text-muted small">
                <i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($product['created_at'])) ?>
            </div>
            <button class="btn btn-primary btn-buy mt-2" 
                    data-product-id="<?= $product['id'] ?>"
                    data-bs-toggle="modal" 
                    data-bs-target="#productModal">
                <i class="fas fa-shopping-cart"></i> Buy
            </button>
        </div>
    </div>
</div>
