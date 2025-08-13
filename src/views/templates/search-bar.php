<?php
/**
 * Live Search Bar Template
 */
?>
<div class="search-container">
    <div class="search-wrapper">
        <div class="search-input-group">
            <i class="fas fa-search search-icon"></i>
            <input type="text" 
                   id="liveSearchInput" 
                   class="form-control search-input" 
                   placeholder="Search products..." 
                   autocomplete="off">
            <button class="btn search-clear-btn" id="clearSearchBtn" style="display: none;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <!-- Search Results Dropdown -->
        <div class="search-results" id="searchResults" style="display: none;">
            <div class="search-results-header">
                <span class="results-count" id="resultsCount">0 results</span>
                <span class="search-time" id="searchTime"></span>
            </div>
            <div class="search-results-list" id="searchResultsList">
                <!-- Results will be populated here -->
            </div>
            <div class="search-results-footer">
                <button class="btn btn-sm btn-primary" id="viewAllResultsBtn">
                    View All Results
                </button>
            </div>
        </div>
        
        <!-- Search History -->
        <div class="search-history" id="searchHistory" style="display: none;">
            <div class="search-history-header">
                <span>Recent Searches</span>
                <button class="btn btn-sm btn-link" id="clearHistoryBtn">Clear</button>
            </div>
            <div class="search-history-list" id="searchHistoryList">
                <!-- History items will be populated here -->
            </div>
        </div>
    </div>
</div>
