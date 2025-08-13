
class LiveSearch {
    constructor() {
        this.searchInput = document.getElementById('liveSearchInput');
        this.searchResults = document.getElementById('searchResults');
        this.searchResultsList = document.getElementById('searchResultsList');
        this.searchHistoryElement = document.getElementById('searchHistory');
        this.searchHistoryList = document.getElementById('searchHistoryList');
        this.clearSearchBtn = document.getElementById('clearSearchBtn');
        this.resultsCount = document.getElementById('resultsCount');
        this.searchTime = document.getElementById('searchTime');
        this.searchResultsInfo = document.getElementById('searchResultsInfo');
        this.searchResultsText = document.getElementById('searchResultsText');
        
        this.debounceTimer = null;
        this.currentQuery = '';
        this.searchHistoryData = this.loadSearchHistory();
        this.isSearchActive = false;
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.renderSearchHistory();
    }
    
    bindEvents() {
        // Search input events
        if (this.searchInput) {
            this.searchInput.addEventListener('input', (e) => {
                this.handleSearchInput(e.target.value);
            });
            
            this.searchInput.addEventListener('focus', () => {
                this.handleSearchFocus();
            });
        }
        
        // Clear search button
        if (this.clearSearchBtn) {
            this.clearSearchBtn.addEventListener('click', () => {
                this.clearSearch();
            });
        }
        
        // Clear search results
        const clearSearchResultsBtn = document.getElementById('clearSearchResultsBtn');
        if (clearSearchResultsBtn) {
            clearSearchResultsBtn.addEventListener('click', () => {
                this.clearSearchResults();
            });
        }
        
        // View all results button
        const viewAllResultsBtn = document.getElementById('viewAllResultsBtn');
        if (viewAllResultsBtn) {
            viewAllResultsBtn.addEventListener('click', () => {
                this.viewAllResults();
            });
        }
        
        // Clear history button
        const clearHistoryBtn = document.getElementById('clearHistoryBtn');
        if (clearHistoryBtn) {
            clearHistoryBtn.addEventListener('click', () => {
                this.clearSearchHistoryStorage();
            });
        }
        
        // Click outside to close
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-container')) {
                this.hideSearchDropdowns();
            }
        });
        
        // Keyboard navigation
        if (this.searchInput) {
            this.searchInput.addEventListener('keydown', (e) => {
                this.handleKeyboardNavigation(e);
            });
        }
    }
    
    handleSearchInput(query) {
        this.currentQuery = query.trim();
        
        // Show/hide clear button
        if (this.clearSearchBtn) {
            this.clearSearchBtn.style.display = query ? 'flex' : 'none';
        }
        
        // Clear previous timer
        if (this.debounceTimer) {
            clearTimeout(this.debounceTimer);
        }
        
        if (this.currentQuery.length === 0) {
            this.hideSearchResults();
            this.showSearchHistory();
            return;
        }
        
        if (this.currentQuery.length < 2) {
            this.hideSearchDropdowns();
            return;
        }
        
        // Debounce search
        this.debounceTimer = setTimeout(() => {
            this.performSearch(this.currentQuery);
        }, 300);
    }
    
    handleSearchFocus() {
        if (this.currentQuery.length === 0) {
            this.showSearchHistory();
        } else if (this.currentQuery.length >= 2) {
            this.showSearchResults();
        }
    }
    
    async performSearch(query) {
        const startTime = performance.now();
        
        try {
            this.showSearchLoading();
            
            const params = new URLSearchParams({
                action: 'searchProducts',
                query: query,
                limit: 8
            });
            
            const response = await fetch(`api.php?${params}`);
            const data = await response.json();
            
            const endTime = performance.now();
            const searchTime = ((endTime - startTime) / 1000).toFixed(3);
            
            if (data.success) {
                this.renderSearchResults(data.products, data.total_found, searchTime);
                this.addToSearchHistory(query);
            } else {
                this.showNoResults();
            }
        } catch (error) {
            console.error('Search error:', error);
            this.showSearchError();
        }
    }
    
    renderSearchResults(products, totalFound, searchTime) {
        this.hideSearchHistory();
        
        // Update results count and time
        if (this.resultsCount) {
            this.resultsCount.textContent = `${totalFound} result${totalFound !== 1 ? 's' : ''}`;
        }
        if (this.searchTime) {
            this.searchTime.textContent = `${searchTime}s`;
        }
        
        if (products.length === 0) {
            this.showNoResults();
            return;
        }
        
        const html = products.map(product => this.renderSearchResultItem(product)).join('');
        if (this.searchResultsList) {
            this.searchResultsList.innerHTML = html;
        }
        
        this.showSearchResults();
        this.bindSearchResultEvents();
    }
    
    renderSearchResultItem(product) {
        const highlightedName = this.highlightSearchTerm(product.name, this.currentQuery);
        
        return `
            <div class="search-result-item" data-product-id="${product.id}">
                <img src="${product.image}" alt="${product.name}" class="search-result-image">
                <div class="search-result-info">
                    <div class="search-result-name">${highlightedName}</div>
                    <div class="search-result-category">${product.category_name}</div>
                    <div class="search-result-price">$${parseFloat(product.price).toFixed(2)}</div>
                </div>
            </div>
        `;
    }
    
    highlightSearchTerm(text, term) {
        if (!term) return text;
        
        const regex = new RegExp(`(${term})`, 'gi');
        return text.replace(regex, '<span class="search-highlight">$1</span>');
    }
    
    bindSearchResultEvents() {
        const resultItems = this.searchResultsList?.querySelectorAll('.search-result-item');
        if (resultItems) {
            resultItems.forEach(item => {
                item.addEventListener('click', () => {
                    const productId = item.dataset.productId;
                    this.selectSearchResult(productId);
                });
            });
        }
    }
    
    selectSearchResult(productId) {
        // Show product modal
        if (window.productCatalog) {
            window.productCatalog.showProductModal(productId);
        }
        
        // Hide search dropdown
        this.hideSearchDropdowns();
        
        // Show search results info
        this.showSearchResultsInfo();
    }
    
    viewAllResults() {
        // Filter products by search query
        if (window.productCatalog) {
            window.productCatalog.searchProducts(this.currentQuery);
        }
        
        this.hideSearchDropdowns();
        this.showSearchResultsInfo();
    }
    
    showSearchResultsInfo() {
        if (this.searchResultsText) {
            this.searchResultsText.textContent = `Search results for "${this.currentQuery}"`;
        }
        if (this.searchResultsInfo) {
            this.searchResultsInfo.style.display = 'flex';
        }
    }
    
    clearSearchResults() {
        // Clear search and reload all products
        if (window.productCatalog) {
            window.productCatalog.clearSearch();
        }
        
        if (this.searchResultsInfo) {
            this.searchResultsInfo.style.display = 'none';
        }
    }
    
    showSearchLoading() {
        if (this.searchResultsList) {
            this.searchResultsList.innerHTML = `
                <div class="search-loading">
                    <i class="fas fa-spinner fa-spin"></i>
                    Searching...
                </div>
            `;
        }
        this.showSearchResults();
    }
    
    showNoResults() {
        if (this.searchResultsList) {
            this.searchResultsList.innerHTML = `
                <div class="search-no-results">
                    <i class="fas fa-search"></i>
                    <div>No products found for "${this.currentQuery}"</div>
                    <small>Try different keywords or check spelling</small>
                </div>
            `;
        }
        if (this.resultsCount) {
            this.resultsCount.textContent = '0 results';
        }
        this.showSearchResults();
    }
    
    showSearchError() {
        if (this.searchResultsList) {
            this.searchResultsList.innerHTML = `
                <div class="search-no-results">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>Search error occurred</div>
                    <small>Please try again</small>
                </div>
            `;
        }
        this.showSearchResults();
    }
    
    showSearchResults() {
        this.hideSearchHistory();
        if (this.searchResults) {
            this.searchResults.style.display = 'block';
        }
    }
    
    hideSearchResults() {
        if (this.searchResults) {
            this.searchResults.style.display = 'none';
        }
    }
    
    showSearchHistory() {
        if (this.searchHistoryData.length === 0) return;
        
        this.hideSearchResults();
        this.renderSearchHistory();
        if (this.searchHistoryElement) {
            this.searchHistoryElement.style.display = 'block';
        }
    }
    
    hideSearchHistory() {
        if (this.searchHistoryElement) {
            this.searchHistoryElement.style.display = 'none';
        }
    }
    
    hideSearchDropdowns() {
        this.hideSearchResults();
        this.hideSearchHistory();
    }
    
    renderSearchHistory() {
        if (this.searchHistoryData.length === 0) {
            if (this.searchHistoryList) {
                this.searchHistoryList.innerHTML = `
                    <div class="search-history-item">
                        <i class="fas fa-info-circle"></i>
                        Your recent searches will appear here
                    </div>
                `;
            }
            return;
        }
        
        const html = this.searchHistoryData.map(term => `
            <div class="search-history-item" data-term="${term}">
                <i class="fas fa-history"></i>
                ${term}
            </div>
        `).join('');
        
        if (this.searchHistoryList) {
            this.searchHistoryList.innerHTML = html;
        }
        this.bindSearchHistoryEvents();
    }
    
    bindSearchHistoryEvents() {
        const historyItems = this.searchHistoryList?.querySelectorAll('.search-history-item[data-term]');
        if (historyItems) {
            historyItems.forEach(item => {
                item.addEventListener('click', () => {
                    const term = item.dataset.term;
                    this.searchInput.value = term;
                    this.handleSearchInput(term);
                });
            });
        }
    }
    
    addToSearchHistory(query) {
        // Remove if already exists
        this.searchHistoryData = this.searchHistoryData.filter(term => term !== query);
        
        // Add to beginning
        this.searchHistoryData.unshift(query);
        
        // Keep only last 10 searches
        this.searchHistoryData = this.searchHistoryData.slice(0, 10);
        
        // Save to localStorage
        this.saveSearchHistory();
    }
    
    loadSearchHistory() {
        try {
            const history = localStorage.getItem('productSearchHistory');
            return history ? JSON.parse(history) : [];
        } catch (error) {
            console.error('Error loading search history:', error);
            return [];
        }
    }
    
    saveSearchHistory() {
        try {
            localStorage.setItem('productSearchHistory', JSON.stringify(this.searchHistoryData));
        } catch (error) {
            console.error('Error saving search history:', error);
        }
    }
    
    clearSearchHistoryStorage() {
        this.searchHistoryData = [];
        this.saveSearchHistory();
        this.renderSearchHistory();
    }
    
    clearSearch() {
        if (this.searchInput) {
            this.searchInput.value = '';
        }
        this.currentQuery = '';
        if (this.clearSearchBtn) {
            this.clearSearchBtn.style.display = 'none';
        }
        this.hideSearchDropdowns();
        if (this.searchResultsInfo) {
            this.searchResultsInfo.style.display = 'none';
        }
    }
    
    handleKeyboardNavigation(e) {
        // Implement keyboard navigation for search results
        const visibleItems = this.searchResultsList?.querySelectorAll('.search-result-item');
        
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            // TODO: Implement arrow key navigation
        } else if (e.key === 'Enter') {
            e.preventDefault();
            // TODO: Select first result or perform search
        } else if (e.key === 'Escape') {
            this.hideSearchDropdowns();
        }
    }
}

// Initialize live search when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.liveSearch = new LiveSearch();
    console.log('🔍 Live Search initialized');
});
