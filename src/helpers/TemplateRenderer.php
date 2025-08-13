<?php

/**
 * Template Renderer Helper
 * Provides methods for rendering template partials
 */
class TemplateRenderer {
    
    private static $templatePath = __DIR__ . '/../views/templates/';
    
    /**
     * Render a template with given data
     */
    public static function render($template, $data = []) {
        $templateFile = self::$templatePath . $template . '.php';
        
        if (!file_exists($templateFile)) {
            throw new Exception("Template not found: $template");
        }
        
        // Extract data to variables
        extract($data);
        
        // Start output buffering
        ob_start();
        
        // Include template
        include $templateFile;
        
        // Return rendered content
        return ob_get_clean();
    }
    
    /**
     * Render product card
     */
    public static function productCard($product) {
        return self::render('product-card', ['product' => $product]);
    }
    
    /**
     * Render category item
     */
    public static function categoryItem($category, $currentCategoryId = null) {
        return self::render('category-item', [
            'category' => $category,
            'category_id' => $currentCategoryId
        ]);
    }
    
    /**
     * Render pagination
     */
    public static function pagination($currentPage, $totalPages, $totalProducts = 0) {
        return self::render('pagination', [
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'total_products' => $totalProducts
        ]);
    }
    
    /**
     * Render multiple product cards
     */
    public static function productGrid($products) {
        $html = '';
        foreach ($products as $product) {
            $html .= self::productCard($product);
        }
        return $html;
    }
    
    /**
     * Render multiple category items
     */
    public static function categoryList($categories, $currentCategoryId = null) {
        $html = '';
        foreach ($categories as $category) {
            $html .= self::categoryItem($category, $currentCategoryId);
        }
        return $html;
    }
    
    /**
     * Render load more button
     */
    public static function loadMore($currentPage, $totalPages, $totalProducts = 0) {
        return self::render('load-more', [
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'total_products' => $totalProducts
        ]);
    }
    
    /**
     * Render pagination controls (both pagination and load more)
     */
    public static function paginationControls($currentPage, $totalPages, $totalProducts = 0, $showLoadMore = true) {
        $html = '';
        
        // Add load more button if enabled and there are more pages
        if ($showLoadMore && $currentPage < $totalPages) {
            $html .= self::loadMore($currentPage, $totalPages, $totalProducts);
        }
        
        // Add traditional pagination
        if ($totalPages > 1) {
            $html .= '<div class="mt-3">' . self::pagination($currentPage, $totalPages, $totalProducts) . '</div>';
        }
        
        return $html;
    }
}
