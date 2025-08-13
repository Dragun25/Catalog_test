<?php
/**
 * Category Item Template
 * Variables available: $category, $category_id (current selected)
 */
?>
<div class="category-item <?= $category_id == $category['id'] ? 'active' : '' ?>">
    <a href="?category=<?= $category['id'] ?>" class="category-link" data-category="<?= $category['id'] ?>">
        <span class="category-name"><?= htmlspecialchars($category['name']) ?></span>
        <span class="badge bg-primary"><?= $category['product_count'] ?></span>
    </a>
</div>
