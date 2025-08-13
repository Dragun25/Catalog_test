
class ProductCatalog {
    constructor() {
        this.currentCategory = window.appData?.currentCategory || null;
        this.currentSort = window.appData?.currentSort || 'name';
        this.currentPage = window.appData?.currentPage || 1;
        this.totalPages = window.appData?.totalPages || 1;
        this.isLoading = false;
        this.currentSearch = null; // New property
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.loadInitialState();
        
        // Load products based on initial state
        if (this.currentCategory || this.currentPage > 1 || this.currentSort !== 'name') {
            this.loadProducts(false);
        }
        
        this.bindLoadMoreButton();
    }
    
    loadInitialState() {
        // Load initial state from URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        this.currentCategory = urlParams.get('category') || null;
        this.currentSort = urlParams.get('sort') || 'name';
        this.currentPage = parseInt(urlParams.get('page')) || 1;
        this.currentSearch = urlParams.get('search') || null; // New line
        
        // Update UI to reflect current state
        this.updateActiveCategory();
        this.updateSortSelect();
        this.updateURL();
    }
    
    bindEvents() {
        // Category links
        document.querySelectorAll('.category-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const category = e.currentTarget.dataset.category;
                this.selectCategory(category);
            });
        });
        
        // Sort dropdown
        const sortSelect = document.getElementById('sortSelect');
        if (sortSelect) {
            sortSelect.addEventListener('change', (e) => {
                this.sortProducts(e.target.value);
            });
        }
        
        // Pagination links
        document.querySelectorAll('.page-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(e.currentTarget.dataset.page);
                if (page && page !== this.currentPage) {
                    this.loadPage(page);
                }
            });
        });
        
        // Buy buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-buy') || e.target.closest('.btn-buy')) {
                const button = e.target.classList.contains('btn-buy') ? e.target : e.target.closest('.btn-buy');
                const productId = button.dataset.productId;
                this.showProductModal(productId);
            }
        });
        
        // Confirm purchase button
        const confirmBtn = document.getElementById('confirmPurchase');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                this.confirmPurchase();
            });
        }
        
        // Handle browser back/forward buttons
        window.addEventListener('popstate', (e) => {
            if (e.state) {
                this.currentCategory = e.state.category;
                this.currentSort = e.state.sort;
                this.currentPage = e.state.page;
                this.currentSearch = e.state.search; // New line
                
                this.loadProducts(false);
                this.updateActiveCategory();
                this.updateSortSelect();
            }
        });
        
        // Search form submission
        const searchForm = document.getElementById('searchForm');
        if (searchForm) {
            searchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const query = searchForm.querySelector('input[name="search"]').value.trim();
                this.searchProducts(query);
            });
        }
    }
    
    selectCategory(category) {
        if (this.currentCategory === category) return;
        
        this.currentCategory = category || null;
        this.currentPage = 1; // Always reset to page 1 when changing category
        this.clearSearch(); // Clear search when changing category
        
        this.loadProducts(true);
        this.updateActiveCategory();
        this.updateURL(); // Update URL immediately
    }
    
    sortProducts(sort) {
        if (this.isLoading) return;
        
        this.currentSort = sort;
        this.currentPage = 1;
        this.loadProducts(true);
    }
    
    loadPage(page) {
        if (page === this.currentPage) return;
        
        this.currentPage = page;
        this.loadProducts(false); // Don't reset page, use the specified page
    }
    
    async loadProducts(resetPage = false) {
        if (resetPage) {
            this.currentPage = 1;
        }
        
        this.showLoading(true);
        
        try {
            const params = new URLSearchParams({
                action: 'getProducts',
                category: this.currentCategory || '',
                sort: this.currentSort,
                page: this.currentPage,
                search: this.currentSearch || '' // New line
            });
            
            const response = await fetch(`api.php?${params}`);
            const data = await response.json();
            
            if (data.success) {
                // For reset (new filter/sort), replace products
                // For pagination, this method is not used (loadMoreProducts is used instead)
                this.renderProducts(data.products);
                this.updatePagination(data.current_page, data.total_pages);
                this.updateLoadMoreButton(data.current_page, data.total_pages, data.total_products);
                this.updatePageInfo(data.total_products);
                
                // Update current page from response
                this.currentPage = data.current_page;
                
                // Update URL to reflect current state
                this.updateURL();
            } else {
                throw new Error(data.message || 'Failed to load products');
            }
        } catch (error) {
            console.error('Load products error:', error);
            this.showNotification('Failed to load products', 'error');
        } finally {
            this.showLoading(false);
        }
    }
    
    renderProducts(products) {
        const grid = document.getElementById('productsGrid');
        if (!products || products.length === 0) {
            grid.innerHTML = `
                <div class="col-12 text-center py-5">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h4 class="text-muted">No products found</h4>
                    <p class="text-muted">Try selecting a different category or check back later.</p>
                </div>
            `;
            return;
        }
        
        // Use template-like rendering in JavaScript
        let html = '';
        products.forEach(product => {
            html += this.renderProductCard(product);
        });
        
        grid.innerHTML = html;
        
        // Re-bind buy button events
        this.bindBuyButtons();
    }
    
    renderProductCard(product) {
        return `
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="product-card">
                    <div class="product-image">
                        <img src="${product.image}" 
                             alt="${this.escapeHtml(product.name)}" 
                             class="img-fluid"
                             onerror="this.src='assets/images/placeholder-product.svg'">
                    </div>
                    <div class="product-info">
                        <h5 class="product-title">${this.escapeHtml(product.name)}</h5>
                        <p class="product-category text-muted">
                            <i class="fas fa-tag"></i> ${this.escapeHtml(product.category_name)}
                        </p>
                        <div class="product-price">
                            <span class="price">$${parseFloat(product.price).toFixed(2)}</span>
                        </div>
                        <div class="product-date text-muted small">
                            <i class="fas fa-calendar"></i> ${this.formatDate(product.created_at)}
                        </div>
                        <button class="btn btn-primary btn-buy mt-2" 
                                data-product-id="${product.id}"
                                data-bs-toggle="modal" 
                                data-bs-target="#productModal">
                            <i class="fas fa-shopping-cart"></i> Buy
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
    
    bindBuyButtons() {
        document.querySelectorAll('.btn-buy').forEach(button => {
            button.addEventListener('click', (e) => {
                const productId = button.dataset.productId;
                this.showProductModal(productId);
            });
        });
    }
    
    updatePagination(currentPage, totalPages) {
        const pagination = document.getElementById('pagination');
        const paginationNav = pagination?.closest('nav');
        
        if (!pagination) return;
        
        if (totalPages <= 1) {
            if (paginationNav) paginationNav.style.display = 'none';
            return;
        }
        
        // Always show pagination if there are multiple pages
        if (paginationNav) paginationNav.style.display = 'block';
        
        let html = '';
        for (let i = 1; i <= totalPages; i++) {
            html += `
                <li class="page-item ${i === currentPage ? 'active' : ''}">
                    <a class="page-link" href="#" data-page="${i}">${i}</a>
                </li>
            `;
        }
        
        pagination.innerHTML = html;
        
        // Re-bind pagination events
        pagination.querySelectorAll('.page-link').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(e.currentTarget.dataset.page);
                if (page && page !== this.currentPage) {
                    this.loadPage(page);
                }
            });
        });
    }
    
    updateActiveCategory() {
        document.querySelectorAll('.category-item').forEach(item => {
            item.classList.remove('active');
        });
        
        const activeLink = document.querySelector(`[data-category="${this.currentCategory || ''}"]`);
        if (activeLink) {
            activeLink.closest('.category-item').classList.add('active');
        }
    }
    
    updatePageInfo(totalProducts) {
        const pageTitle = document.querySelector('.page-title');
        if (pageTitle) {
            const categoryName = this.currentCategory ? 
                document.querySelector(`[data-category="${this.currentCategory}"] .category-name`)?.textContent || 'Category' :
                'All Products';
            
            pageTitle.innerHTML = `
                ${categoryName}
                <small class="text-muted">(${totalProducts} products)</small>
            `;
        }
        
        // Update category badge for current category
        if (this.currentCategory) {
            const categoryBadge = document.querySelector(`[data-category="${this.currentCategory}"] .badge`);
            if (categoryBadge) {
                categoryBadge.textContent = totalProducts;
            }
        }
    }
    
    async searchProducts(query) {
        this.currentSearch = query;
        this.currentPage = 1;
        
        try {
            this.showLoading(true);
            
            const params = new URLSearchParams({
                action: 'getProducts',
                search: query,
                sort: this.currentSort,
                page: this.currentPage
            });
            
            const response = await fetch(`api.php?${params}`);
            const data = await response.json();
            
            if (data.success) {
                this.renderProducts(data.products);
                this.updatePagination(data.current_page, data.total_pages);
                this.updateLoadMoreButton(data.current_page, data.total_pages, data.total_products);
                this.updatePageInfo(data.total_products);
                
                this.updateURL();
            } else {
                throw new Error(data.message || 'Search failed');
            }
        } catch (error) {
            console.error('Search error:', error);
            this.showNotification('Search failed', 'error');
        } finally {
            this.showLoading(false);
        }
    }
    
    clearSearch() {
        this.currentSearch = '';
        this.currentPage = 1;
        
        // Clear live search using its own method
        if (window.liveSearch) {
            window.liveSearch.clearSearch();
        }
        
        this.loadProducts(true);
    }
    
    async showProductModal(productId) {
        const modalBody = document.getElementById('productModalBody');
        if (!modalBody) return;
        
        // Show loading
        modalBody.innerHTML = `
            <div class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `;
        
        try {
            const response = await fetch(`api.php?action=getProduct&id=${productId}`);
            const data = await response.json();
            
            if (data.success && data.product) {
                const product = data.product;
                modalBody.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <img src="${product.image}" 
                                 alt="${this.escapeHtml(product.name)}" 
                                 class="product-modal-image"
                                 onerror="this.src='assets/images/placeholder-product-large.svg'">
                        </div>
                        <div class="col-md-6">
                            <h3 class="product-modal-title">${this.escapeHtml(product.name)}</h3>
                            <div class="product-modal-price">$${parseFloat(product.price).toFixed(2)}</div>
                            <p class="product-modal-category">
                                <i class="fas fa-tag"></i> Category: ${this.escapeHtml(product.category_name)}
                            </p>
                            <p class="product-modal-date">
                                <i class="fas fa-calendar"></i> Added: ${this.formatDate(product.created_at)}
                            </p>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                Click "Confirm Purchase" to proceed with buying this product.
                            </div>
                        </div>
                    </div>
                `;
                
                // Store product ID for purchase confirmation
                document.getElementById('confirmPurchase').dataset.productId = productId;
            } else {
                modalBody.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        Failed to load product details.
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error loading product:', error);
            modalBody.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    Network error occurred.
                </div>
            `;
        }
    }
    
    confirmPurchase() {
        const productId = document.getElementById('confirmPurchase').dataset.productId;
        if (!productId) return;
        
        // Simulate purchase process
        const modal = bootstrap.Modal.getInstance(document.getElementById('productModal'));
        modal.hide();
        
        // Show success message
        this.showNotification('Purchase confirmed! Thank you for your order.', 'success');
    }
    
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
    
    updateURL() {
        const params = new URLSearchParams();
        
        if (this.currentCategory) {
            params.append('category', this.currentCategory);
        }
        
        if (this.currentSort !== 'name') {
            params.append('sort', this.currentSort);
        }
        
        if (this.currentPage > 1) {
            params.append('page', this.currentPage);
        }
        
        if (this.currentSearch) {
            params.append('search', this.currentSearch);
        }
        
        const url = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        
        // Update browser history
        const state = {
            category: this.currentCategory,
            sort: this.currentSort,
            page: this.currentPage,
            search: this.currentSearch // New line
        };
        
        history.pushState(state, '', url);
    }
    
    showLoading(show = true) {
        const indicator = document.getElementById('loadingIndicator');
        if (indicator) {
            if (show) {
                indicator.classList.remove('d-none');
            } else {
                indicator.classList.add('d-none');
            }
        }
    }
    
    hideLoading() {
        this.showLoading(false);
    }
    
    showError(message) {
        this.showNotification(message, 'danger');
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: '2-digit' 
        });
    }
    
    bindLoadMoreButton() {
        // Event binding is now handled in updateLoadMoreButton
        // This method is kept for compatibility but does nothing
        return;
    }
    
    async loadMoreProducts() {
        const loadMoreBtn = document.getElementById('loadMoreBtn');
        if (!loadMoreBtn) return;
        
        const nextPage = parseInt(loadMoreBtn.dataset.nextPage);
        if (!nextPage) return;
        
        // Show loading state
        const originalText = loadMoreBtn.innerHTML;
        loadMoreBtn.disabled = true;
        loadMoreBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Loading...';
        
        try {
            const params = new URLSearchParams({
                action: 'getProducts',
                category: this.currentCategory || '',
                sort: this.currentSort,
                page: nextPage,
                search: this.currentSearch || '' // New line
            });
            
            const response = await fetch(`api.php?${params}`);
            const data = await response.json();
            
            if (data.success && data.products) {
                // Append new products to existing grid
                this.appendProducts(data.products);
                
                // Update current page
                this.currentPage = nextPage;
                
                // Update load more button or hide it
                this.updateLoadMoreButton(nextPage, data.total_pages, data.total_products);
                
                // Update URL without reload
                this.updateURL();
            } else {
                throw new Error(data.message || 'Failed to load more products');
            }
        } catch (error) {
            console.error('Load more error:', error);
            this.showNotification('Failed to load more products', 'error');
            
            // Restore button state
            loadMoreBtn.disabled = false;
            loadMoreBtn.innerHTML = originalText;
        }
    }
    
    appendProducts(newProducts) {
        const grid = document.getElementById('productsGrid');
        if (!grid || !newProducts.length) return;
        
        // Create temporary container for new products
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = newProducts.map(product => this.renderProductCard(product)).join('');
        
        // Add fade-in animation class to new products
        tempDiv.querySelectorAll('.product-card').forEach((card, index) => {
            setTimeout(() => {
                card.classList.add('fade-in');
            }, index * 100); // Stagger animation
        });
        
        // Append new products to grid
        while (tempDiv.firstChild) {
            grid.appendChild(tempDiv.firstChild);
        }
        
        // Re-bind buy button events for new products
        this.bindBuyButtons();
    }
    
    updateLoadMoreButton(currentPage, totalPages, totalProducts) {
        console.log('updateLoadMoreButton called:', { currentPage, totalPages, totalProducts });
        
        let loadMoreContainer = document.getElementById('loadMoreContainer');
        
        // If container doesn't exist, create it
        if (!loadMoreContainer) {
            console.log('Creating new loadMoreContainer');
            const productsContainer = document.querySelector('.products-container');
            if (productsContainer) {
                loadMoreContainer = document.createElement('div');
                loadMoreContainer.id = 'loadMoreContainer';
                loadMoreContainer.className = 'text-center mt-4';
                productsContainer.parentNode.insertBefore(loadMoreContainer, productsContainer.nextSibling);
            }
        }
        
        if (!loadMoreContainer) {
            console.log('loadMoreContainer not found and could not be created');
            return;
        }
        
        if (currentPage >= totalPages || totalProducts === 0) {
            // Hide load more button when no more pages or no products
            console.log('Hiding load more button');
            loadMoreContainer.style.display = 'none';
        } else {
            // Show and update button for next page
            console.log('Showing load more button');
            loadMoreContainer.style.display = 'block';
            
            const remainingProducts = (totalPages - currentPage) * 12;
            const showingCount = Math.min(currentPage * 12, totalProducts);
            
            loadMoreContainer.innerHTML = `
                <button class="btn btn-outline-primary btn-lg" id="loadMoreBtn" data-next-page="${currentPage + 1}">
                    <i class="fas fa-plus-circle me-2"></i>
                    Load More Products
                    <span class="badge bg-primary ms-2">${remainingProducts} more</span>
                </button>
                <div class="text-muted small mt-2">
                    Page ${currentPage} of ${totalPages} • 
                    Showing ${showingCount} of ${totalProducts} products
                </div>
            `;
            
            // Re-bind event listener for the new button
            const newLoadMoreBtn = document.getElementById('loadMoreBtn');
            if (newLoadMoreBtn) {
                newLoadMoreBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.loadMoreProducts();
                });
                console.log('Event listener bound to load more button');
            }
        }
    }
    
    updateSortSelect() {
        const sortSelect = document.getElementById('sortSelect');
        if (sortSelect) {
            sortSelect.value = this.currentSort;
        }
    }
}

// Initialize application when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    const productCatalog = new ProductCatalog();
    productCatalog.init();
    
    // Make available globally for debugging
    window.productCatalog = productCatalog;
    console.log('Product Catalog initialized. Access via window.productCatalog for debugging.');
});

// Export for potential external use
window.ProductCatalog = ProductCatalog;
