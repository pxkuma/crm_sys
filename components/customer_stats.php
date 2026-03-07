<?php
// Customer Stats Component - Reusable across all pages
?>
<!-- Customer Stats Section -->
<div class="position-fixed bottom-0 start-0 p-3" style="z-index: 1000;">
    <div class="card shadow-sm" style="min-width: 200px;">
        <div class="card-body p-2">
            <h6 class="card-title mb-2 text-center text-muted small">Customer Stats</h6>
            <div class="d-flex justify-content-between align-items-center">
                <div class="text-center">
                    <div class="fw-bold text-primary" id="totalCustomersCount">0</div>
                    <small class="text-muted">Total</small>
                </div>
                <div class="text-center">
                    <div class="fw-bold text-danger" id="trashedCustomersCount">0</div>
                    <small class="text-muted">Trashed</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Customer Stats JavaScript - Load stats on page load
document.addEventListener('DOMContentLoaded', function() {
    loadCustomerStats();
    
    // Refresh stats every 30 seconds
    setInterval(loadCustomerStats, 30000);
});

async function loadCustomerStats() {
    try {
        const response = await fetch('get_trash_stats.php');
        const result = await response.json();
        
        if (result.success) {
            const trashCount = result.stats.total_trashed || 0;
            const totalCount = result.stats.total_customers || 0;
            
            // Update stats section
            const totalCustomersCount = document.getElementById('totalCustomersCount');
            const trashedCustomersCount = document.getElementById('trashedCustomersCount');
            
            if (totalCustomersCount) {
                totalCustomersCount.textContent = totalCount;
            }
            if (trashedCustomersCount) {
                trashedCustomersCount.textContent = trashCount;
            }
        }
    } catch (error) {
        console.error('Failed to load customer stats:', error);
    }
}
</script>
