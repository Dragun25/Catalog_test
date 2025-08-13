<?php
/**
 * Load More Button Template
 * Variables available: $current_page, $total_pages, $total_products
 */
if ($current_page < $total_pages && $total_products > 0): ?>
<div class="text-center mt-4" id="loadMoreContainer">
    <button class="btn btn-outline-primary btn-lg" id="loadMoreBtn" data-next-page="<?= $current_page + 1 ?>">
        <i class="fas fa-plus-circle me-2"></i>
        Load More Products
        <span class="badge bg-primary ms-2" id="remainingCount">
            <?= ($total_pages - $current_page) * 12 ?> more
        </span>
    </button>
    <div class="text-muted small mt-2">
        Page <?= $current_page ?> of <?= $total_pages ?> • 
        Showing <?= min($current_page * 12, $total_products) ?> of <?= $total_products ?> products
    </div>
</div>
<?php endif; ?>
