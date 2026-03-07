    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Common JavaScript -->
    <script>
        // Common JavaScript functions for all pages
        document.addEventListener('DOMContentLoaded', function() {
            // Load trash stats for navigation
            loadTrashStats();
            
            // Handle new customer buttons
            document.querySelectorAll('#newCustomerBtnMobile, #newCustomerBtnDesktop').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    // This will be handled by individual pages
                    if (typeof openNewCustomerModal === 'function') {
                        openNewCustomerModal();
                    }
                });
            });
        });
        
        // Load pending leads badge count
        async function loadPendingLeadsCount() {
            try {
                const res  = await fetch('/api/get_pending_leads_count.php');
                const data = await res.json();
                if (data.success) {
                    document.querySelectorAll('#navPendingCount').forEach(b => {
                        b.textContent = data.count;
                    });
                }
            } catch(_) {}
        }
        loadPendingLeadsCount();

        // Function to load trash stats
        async function loadTrashStats() {
            try {
                const response = await fetch('/api/get_trash_stats.php');
                const result = await response.json();
                if (result.success) {
                    const trashCount = result.stats.total_trashed || 0;
                    const navTrashBadges = document.querySelectorAll('#navTrashCount');
                    navTrashBadges.forEach(badge => {
                        badge.textContent = trashCount;
                    });
                }
            } catch (error) {
                console.error('Failed to load trash stats:', error);
            }
        }
    </script>
    
    <!-- Page-specific JavaScript -->
    <?php if (isset($additionalJS)): ?>
        <?php foreach ($additionalJS as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Inline JavaScript -->
    <?php if (isset($inlineJS)): ?>
        <script>
            <?php echo $inlineJS; ?>
        </script>
    <?php endif; ?>
</body>
</html>
