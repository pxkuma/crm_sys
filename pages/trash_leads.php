<?php
// Start session
session_start();

// Database connection
require_once __DIR__ . '/../config/config.php';

// Check if database is connected
try {
    $pdo->query("SELECT 1");
} catch (PDOException $e) {
    die("Database connection failed. Please check your configuration.");
}

// Set page title
$pageTitle = "Trash Leads";

// Optional: Add page-specific CSS
$additionalCSS = [
    'css/common.css'
];

// Optional: Add page-specific JavaScript
$additionalJS = [];

// Optional: Add inline JavaScript
$inlineJS = '
    document.addEventListener("DOMContentLoaded", function() {
        // Load trash stats for navigation
        async function loadTrashStats() {
            try {
                const response = await fetch("/api/get_trash_stats.php");
                const result = await response.json();
                
                if (result.success) {
                    const trashCount = result.stats.total_trashed || 0;
                    
                    // Update navigation menu trash count
                    const navTrashCount = document.getElementById("navTrashCount");
                    if (navTrashCount) {
                        navTrashCount.textContent = trashCount;
                    }
                }
            } catch (error) {
                console.error("Failed to load trash stats:", error);
            }
        }
        
        // Load trash stats on page load
        setTimeout(loadTrashStats, 100);
        
        // Refresh trash count every 30 seconds
        setInterval(loadTrashStats, 30000);
        
        // Handle restore button clicks
        document.addEventListener("click", async function(e) {
            if (e.target.closest(".restore-btn")) {
                const customerId = e.target.closest(".restore-btn").dataset.customerId;
                if (confirm(`Are you sure you want to restore customer ${customerId}?`)) {
                    try {
                        const response = await fetch("/api/restore_lead.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ customer_id: customerId })
                        });
                        const result = await response.json();
                        
                        if (result.success) {
                            alert(result.message);
                            location.reload(); // Refresh the page
                        } else {
                            alert("Error: " + result.message);
                        }
                    } catch (error) {
                        alert("An error occurred while restoring the customer.");
                        console.error("Error restoring customer:", error);
                    }
                }
            }
            
            // Handle permanent delete button clicks
            if (e.target.closest(".permanent-delete-btn")) {
                const customerId = e.target.closest(".permanent-delete-btn").dataset.customerId;
                if (confirm(`Are you sure you want to PERMANENTLY DELETE customer ${customerId}? This action cannot be undone!`)) {
                    try {
                        const response = await fetch("/api/permanent_delete_lead.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ customer_id: customerId })
                        });
                        const result = await response.json();
                        
                        if (result.success) {
                            alert(result.message);
                            location.reload(); // Refresh the page
                        } else {
                            alert("Error: " + result.message);
                        }
                    } catch (error) {
                        alert("An error occurred while deleting the customer.");
                        console.error("Error deleting customer:", error);
                    }
                }
            }
            
            // Handle empty trash button
            if (e.target.closest("#emptyTrashBtn")) {
                if (confirm("Are you sure you want to PERMANENTLY DELETE ALL trashed customers? This action cannot be undone!")) {
                    try {
                        const response = await fetch("/api/empty_trash.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({})
                        });
                        const result = await response.json();
                        
                        if (result.success) {
                            alert(result.message);
                            location.reload(); // Refresh the page
                        } else {
                            alert("Error: " + result.message);
                        }
                    } catch (error) {
                        alert("An error occurred while emptying the trash.");
                        console.error("Error emptying trash:", error);
                    }
                }
            }
        });
    });
';
?>

<?php include __DIR__ . '/../components/header.php'; ?>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../components/navigation.php'; ?>

            <div id="content-wrapper" class="p-4">
                <div class="row topbar mb-4">
                    <div class="col">
                        <div class="d-flex justify-content-between align-items-center py-3">
                            <h1 class="h3 mb-0 text-gray-800">Trash Leads</h1>
                            <div class="d-flex align-items-center gap-2">
                                <button class="btn btn-outline-danger btn-sm" id="emptyTrashBtn">
                                    <i class="fas fa-trash-alt me-1"></i> Empty Trash
                                </button>
                                <a href="/pages/index.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Trash Leads Content -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6 class="m-0 font-weight-bold text-primary">
                                        <i class="fas fa-trash me-2"></i>Trashed Customer Leads
                                    </h6>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="input-group" style="width: 300px;">
                                            <input type="text" class="form-control" id="searchInput" placeholder="Search everything...">
                                            <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                                                <i class="fas fa-search"></i>
                                            </button>
                                            <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="trashLeadsContainer">
                                    <div class="text-center text-muted">
                                        <i class="fas fa-spinner fa-spin fa-2x mb-3"></i>
                                        <p>Loading trashed leads...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../components/footer.php'; ?>

    <script>
        <?php echo $inlineJS; ?>
        
        // Load trash leads
        async function loadTrashLeads(searchTerm = '') {
            const container = document.getElementById('trashLeadsContainer');
            
            try {
                const url = searchTerm ? `/api/get_trash_leads.php?search=${encodeURIComponent(searchTerm)}` : '/api/get_trash_leads.php';
                const response = await fetch(url);
                const result = await response.json();
                
                if (result.success && result.customers.length > 0) {
                    let html = '<div class="table-responsive"><table class="table table-hover">';
                    html += '<thead class="table-light"><tr>';
                    html += '<th>Customer ID</th>';
                    html += '<th>Name</th>';
                    html += '<th>Phone</th>';
                    html += '<th>Email</th>';
                    html += '<th>Project</th>';
                    html += '<th>Priority</th>';
                    html += '<th>Lead Status</th>';
                    html += '<th>Country</th>';
                    html += '<th>Trashed Date</th>';
                    html += '<th>Actions</th>';
                    html += '</tr></thead><tbody>';
                    
                    result.customers.forEach(customer => {
                        const project = customer.projects && customer.projects[0] ? customer.projects[0] : {};
                        html += '<tr>';
                        html += `<td><span class="badge bg-secondary">${customer.customer_id}</span></td>`;
                        html += `<td>${(customer.first_name || '') + ' ' + (customer.last_name || '')}</td>`;
                        html += `<td>${customer.phone || 'N/A'}</td>`;
                        html += `<td>${customer.email || 'N/A'}</td>`;
                        html += `<td>${project.project_name || 'N/A'}</td>`;
                        html += `<td><span class="badge bg-${project.priority_level === 'High' ? 'danger' : project.priority_level === 'Medium' ? 'warning' : 'info'}">${project.priority_level || 'N/A'}</span></td>`;
                        html += `<td><span class="badge bg-secondary">${customer.lead_status || 'N/A'}</span></td>`;
                        html += `<td>${customer.country || 'N/A'}</td>`;
                        html += `<td>${customer.trashed_date || 'N/A'}</td>`;
                        html += '<td>';
                        html += `<button class="btn btn-success btn-sm restore-btn me-2" data-customer-id="${customer.customer_id}">`;
                        html += '<i class="fas fa-undo me-1"></i>Restore</button>';
                        html += `<button class="btn btn-danger btn-sm permanent-delete-btn" data-customer-id="${customer.customer_id}">`;
                        html += '<i class="fas fa-trash me-1"></i>Delete</button>';
                        html += '</td>';
                        html += '</tr>';
                    });
                    
                    html += '</tbody></table></div>';
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div class="text-center text-muted py-5"><i class="fas fa-trash fa-3x mb-3"></i><h5>No trashed leads found</h5><p>The trash is empty.</p></div>';
                }
            } catch (error) {
                container.innerHTML = '<div class="alert alert-danger">Error loading trashed leads. Please try again.</div>';
                console.error('Error loading trash leads:', error);
            }
        }
        
        // Search functionality
        function setupSearchHandlers() {
            const searchInput = document.getElementById('searchInput');
            const searchBtn = document.getElementById('searchBtn');
            const clearSearchBtn = document.getElementById('clearSearchBtn');
            
            // Search button click
            searchBtn.addEventListener('click', function() {
                const searchTerm = searchInput.value.trim();
                loadTrashLeads(searchTerm);
            });
            
            // Clear search button click
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                loadTrashLeads();
            });
            
            // Enter key in search input
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    const searchTerm = searchInput.value.trim();
                    loadTrashLeads(searchTerm);
                }
            });
            
            // Real-time search as user types (with debounce)
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const searchTerm = searchInput.value.trim();
                    loadTrashLeads(searchTerm);
                }, 500); // 500ms delay
            });
        }
        
        // Load trash leads on page load
        loadTrashLeads();
        
        // Setup search handlers when DOM is ready
        document.addEventListener('DOMContentLoaded', function() {
            setupSearchHandlers();
        });
    </script>
</body>
</html>
