<?php
/**
 * Pagination Template
 * Variables available: $current_page, $total_pages
 */
if ($total_pages > 1 && isset($total_products) && $total_products > 0): ?>
<nav aria-label="Products pagination" class="mt-4">
    <ul class="pagination justify-content-center" id="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <li class="page-item <?= $i == $current_page ? 'active' : '' ?>">
            <a class="page-link" href="#" data-page="<?= $i ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
