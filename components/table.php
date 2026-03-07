<?php
// Modern Animated Table Component
?>
<style>
/* Modern Table Styles */
.table-modern {
    width: 100%;
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    overflow: hidden;
    border-collapse: separate;
    border-spacing: 0;
    margin-bottom: 2rem;
    transition: all var(--transition-speed) ease;
}

.table-modern:hover {
    box-shadow: var(--shadow-hover);
}

.table-modern thead {
    background: linear-gradient(135deg, var(--primary-color) 0%, #667eea 100%);
    color: white;
}

.table-modern thead th {
    padding: 1.5rem 1rem;
    font-weight: 600;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border: none;
    position: relative;
    transition: all var(--transition-speed) ease;
}

.table-modern thead th:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: translateY(-2px);
}

.table-modern thead th:first-child {
    border-top-left-radius: var(--border-radius);
}

.table-modern thead th:last-child {
    border-top-right-radius: var(--border-radius);
}

.table-modern tbody tr {
    transition: all var(--transition-speed) ease;
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

.table-modern tbody tr:hover {
    background: linear-gradient(90deg, rgba(78, 115, 223, 0.05) 0%, rgba(102, 126, 234, 0.05) 100%);
    transform: scale(1.01);
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
}

.table-modern tbody tr:last-child {
    border-bottom: none;
}

.table-modern tbody tr:last-child td:first-child {
    border-bottom-left-radius: var(--border-radius);
}

.table-modern tbody tr:last-child td:last-child {
    border-bottom-right-radius: var(--border-radius);
}

.table-modern tbody td {
    padding: 1.25rem 1rem;
    border: none;
    font-size: 0.9rem;
    color: var(--dark-color);
    transition: all var(--transition-speed) ease;
    position: relative;
}

.table-modern tbody td:hover {
    color: var(--primary-color);
}

/* Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all var(--transition-speed) ease;
}

.status-badge:hover {
    transform: scale(1.05);
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
}

.status-new {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.status-qualified {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}

.status-hot {
    background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
    color: #333;
}

.status-warm {
    background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
    color: #333;
}

.status-cold {
    background: linear-gradient(135deg, #d299c2 0%, #fef9d7 100%);
    color: #333;
}

.status-converted {
    background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%);
    color: white;
}

.status-lost {
    background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
    color: #333;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.btn-action {
    padding: 0.5rem;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: var(--secondary-color);
    cursor: pointer;
    transition: all var(--transition-speed) ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
}

.btn-action:hover {
    background: var(--primary-color);
    color: white;
    transform: scale(1.1);
    box-shadow: 0 3px 10px rgba(78, 115, 223, 0.3);
}

.btn-action.edit:hover {
    background: var(--success-color);
    box-shadow: 0 3px 10px rgba(28, 200, 138, 0.3);
}

.btn-action.delete:hover {
    background: var(--danger-color);
    box-shadow: 0 3px 10px rgba(231, 74, 59, 0.3);
}

.btn-action.view:hover {
    background: var(--info-color);
    box-shadow: 0 3px 10px rgba(54, 185, 204, 0.3);
}

/* Table Loading State */
.table-loading {
    position: relative;
    overflow: hidden;
}

.table-loading::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
    animation: loading-shimmer 1.5s infinite;
}

@keyframes loading-shimmer {
    0% {
        left: -100%;
    }
    100% {
        left: 100%;
    }
}

/* Empty State */
.table-empty {
    text-align: center;
    padding: 3rem;
    color: var(--secondary-color);
}

.table-empty i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: var(--secondary-color);
    opacity: 0.5;
}

.table-empty h3 {
    margin-bottom: 0.5rem;
    color: var(--dark-color);
}

.table-empty p {
    margin: 0;
    font-size: 0.9rem;
}

/* Table Filters */
.table-filters {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    align-items: center;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.filter-group label {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--dark-color);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-input {
    padding: 0.75rem 1rem;
    border: 2px solid rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    font-size: 0.9rem;
    transition: all var(--transition-speed) ease;
    background: white;
}

.filter-input:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
    transform: translateY(-1px);
}

.filter-select {
    padding: 0.75rem 1rem;
    border: 2px solid rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    font-size: 0.9rem;
    background: white;
    cursor: pointer;
    transition: all var(--transition-speed) ease;
}

.filter-select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
}

/* Table Pagination */
.table-pagination {
    display: flex;
    justify-content: between;
    align-items: center;
    padding: 1.5rem;
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    margin-top: 1rem;
}

.pagination-info {
    color: var(--secondary-color);
    font-size: 0.9rem;
}

.pagination-controls {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.page-btn {
    padding: 0.5rem 1rem;
    border: 2px solid rgba(0, 0, 0, 0.1);
    border-radius: 8px;
    background: white;
    color: var(--dark-color);
    cursor: pointer;
    transition: all var(--transition-speed) ease;
    font-size: 0.9rem;
    font-weight: 500;
}

.page-btn:hover {
    border-color: var(--primary-color);
    color: var(--primary-color);
    transform: translateY(-1px);
}

.page-btn.active {
    background: var(--primary-color);
    border-color: var(--primary-color);
    color: white;
}

.page-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

/* Responsive Table */
@media (max-width: 768px) {
    .table-modern {
        font-size: 0.8rem;
    }
    
    .table-modern thead th,
    .table-modern tbody td {
        padding: 1rem 0.5rem;
    }
    
    .table-filters {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        width: 100%;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .btn-action {
        width: 32px;
        height: 32px;
        font-size: 0.8rem;
    }
}

/* Table Animation Classes */
.table-fade-in {
    animation: tableFadeIn 0.6s ease-out;
}

@keyframes tableFadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.table-slide-in {
    animation: tableSlideIn 0.6s ease-out;
}

@keyframes tableSlideIn {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Row Animation */
.table-row-enter {
    animation: rowEnter 0.4s ease-out;
}

@keyframes rowEnter {
    from {
        opacity: 0;
        transform: translateX(-20px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Search Highlight */
.search-highlight {
    background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
    padding: 0.2rem 0.4rem;
    border-radius: 4px;
    font-weight: 600;
}
</style>

<script>
// Modern Table JavaScript
class ModernTable {
    constructor(tableId, options = {}) {
        this.table = document.getElementById(tableId);
        this.options = {
            searchable: true,
            sortable: true,
            pagination: true,
            rowsPerPage: 10,
            animations: true,
            ...options
        };
        
        this.currentPage = 1;
        this.totalPages = 1;
        this.filteredData = [];
        this.originalData = [];
        
        this.init();
    }
    
    init() {
        if (!this.table) return;
        
        this.setupTable();
        this.addAnimations();
        this.setupEventListeners();
    }
    
    setupTable() {
        // Add modern classes
        this.table.classList.add('table-modern');
        
        // Add loading state
        if (this.options.animations) {
            this.table.classList.add('table-loading');
            setTimeout(() => {
                this.table.classList.remove('table-loading');
                this.table.classList.add('table-fade-in');
            }, 500);
        }
        
        // Setup pagination if enabled
        if (this.options.pagination) {
            this.setupPagination();
        }
    }
    
    addAnimations() {
        if (!this.options.animations) return;
        
        // Add row animations
        const rows = this.table.querySelectorAll('tbody tr');
        rows.forEach((row, index) => {
            row.style.animationDelay = `${index * 0.05}s`;
            row.classList.add('table-row-enter');
        });
        
        // Add hover effects
        rows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.01)';
            });
            
            row.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
            });
        });
    }
    
    setupEventListeners() {
        // Add click effects to buttons
        const buttons = this.table.querySelectorAll('.btn-action');
        buttons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                // Create ripple effect
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.cssText = `
                    position: absolute;
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    background: rgba(255, 255, 255, 0.3);
                    border-radius: 50%;
                    transform: scale(0);
                    animation: ripple 0.6s ease-out;
                    pointer-events: none;
                `;
                
                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
    }
    
    setupPagination() {
        // This would be implemented based on your specific needs
        console.log('Pagination setup');
    }
    
    // Public methods
    refresh() {
        this.table.classList.add('table-loading');
        setTimeout(() => {
            this.table.classList.remove('table-loading');
            this.addAnimations();
        }, 500);
    }
    
    search(query) {
        // Implement search functionality
        console.log('Searching for:', query);
    }
    
    sort(column, direction) {
        // Implement sorting functionality
        console.log('Sorting by:', column, direction);
    }
}

// Initialize tables when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Auto-initialize all tables with class 'table-modern'
    const tables = document.querySelectorAll('.table-modern');
    tables.forEach(table => {
        new ModernTable(table.id, {
            searchable: true,
            sortable: true,
            pagination: true,
            animations: true
        });
    });
});

// Add ripple animation CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>




