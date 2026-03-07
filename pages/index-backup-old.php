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
$pageTitle = "Dashboard";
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
                            <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
                            <div class="d-flex align-items-center gap-2">
                                <button class="btn btn-outline-secondary btn-sm" id="changeCredsBtn"><i class="fas fa-key me-1"></i> Change Credentials</button>
                                <a href="logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="row mb-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-users me-2"></i>Customer Leads
                                </h6>
                                <div class="d-flex align-items-center gap-2">
                                    <button class="btn btn-primary btn-sm" id="addCustomerBtn">
                                        <i class="fas fa-plus me-1"></i> Add Customer
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover customer-table">
                                        <thead>
                                            <tr>
                                                <th data-sort-key="date" class="sortable" style="cursor: pointer;">Date</th>
                                                <th data-sort-key="customer_id" class="sortable" style="cursor: pointer;">ID</th>
                                                <th data-sort-key="name" class="sortable" style="cursor: pointer;">Lead Information</th>
                                                <th data-sort-key="priority" class="sortable" style="cursor: pointer;">Project Details</th>
                                                <th>Notes</th>
                                                <th>Follow-up</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="customerTableBody">
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">Loading customer leads...
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="customerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="customerForm">
                        <input type="hidden" id="editCustomerId" name="customer_id">
                        <input type="hidden" id="editProjectId" name="project_id">

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="firstName" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="firstName" name="firstName">
                            </div>
                            <div class="col-md-6">
                                <label for="lastName" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="lastName" name="lastName">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="country" class="form-label">Country</label>
                                <select class="form-select" id="country" name="country" required>
                                    <option value="">Select Country</option>
                                    <option value="Philippines">Philippines</option>
                                    <option value="Vietnam">Vietnam</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div id="customCountryContainer" class="mt-2" style="display: none;">
                                    <input type="text" class="form-control" id="customCountry" name="customCountry" placeholder="Enter country name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="customerId" class="form-label">Customer ID (Auto-generated if blank)</label>
                                <input type="text" class="form-control" id="customerId" name="customerId">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone *</label>
                                <div class="phone-input-container">
                                    <div class="country-code-display" id="countryCodeDisplay">+63</div>
                                    <input type="tel" class="form-control phone-input" id="phone" name="phone" placeholder="9171234567" required>
                                    <input type="hidden" id="countryCode" name="countryCode" value="+63">
                                </div>
                                <small class="text-muted">Enter full number with country code (e.g., +639171234567)</small>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                             <div class="col-12">
                                <label for="subject" class="form-label">Project Subject</label>
                                <input type="text" class="form-control" id="subject" name="subject">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label for="indexing" class="form-label">Indexing Type</label>
                                <select class="form-select" id="indexing" name="indexing">
                                    <option value="">Select Indexing</option>
                                    <option value="Scopus">Scopus</option>
                                    <option value="WoS">Web of Science</option>
                                    <option value="Others">Other</option>
                                </select>
                                <div id="customIndexingContainer" class="mt-2" style="display: none;">
                                    <input type="text" class="form-control" id="customIndexing" name="customIndexing" placeholder="Enter indexing type">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="intake" class="form-label">Intake Source</label>
                                <select class="form-select" id="intake" name="intake">
                                    <option value="">Select Source</option>
                                    <option value="Website Form">Website Form</option>
                                    <option value="Referral">Referral</option>
                                    <option value="Social Media">Social Media</option>
                                    <option value="Email Campaign">Email Campaign</option>
                                    <option value="Phone Inquiry">Phone Inquiry</option>
                                    <option value="Event">Event</option>
                                    <option value="Online Ad">Online Ad</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="intakeMonth" class="form-label">Intake Month</label>
                                <input type="text" class="form-control form-control-sm" id="intakeMonth" name="intakeMonth" placeholder="Select month and year">
                            </div>
                            <div class="col-md-3">
                                <label for="leadStatus" class="form-label">Lead Status</label>
                                <select class="form-select" id="leadStatus" name="leadStatus">
                                    <option value="New Lead">New Lead</option>
                                    <option value="Qualified">Qualified</option>
                                    <option value="Hot Lead">Hot Lead</option>
                                    <option value="Pressure Sell">Pressure Sell</option>
                                    <option value="Cold Lead">Cold Lead</option>
                                    <option value="Converted">Converted</option>
                                    <option value="Lost">Lost</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label for="priority" class="form-label">Priority Level</label>
                                <select class="form-select" id="priority" name="priority">
                                    <option value="High">High</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="Low">Low</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveCustomerBtn" form="customerForm">Save Customer</button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="columnEditModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Customer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="columnEditForm">
                        <input type="hidden" id="editColumnCustomerId" name="customer_id">
                        <input type="hidden" id="editColumnField" name="field">
                        
                        <div class="mb-3">
                            <label id="columnEditLabel" class="form-label">Value</label>
                            <textarea class="form-control" id="columnEditValue" name="value" rows="4"></textarea>
                            <select class="form-select" id="columnEditDropdown" name="value" style="display: none;">
                                <!-- Options will be populated dynamically -->
                            </select>
                            <div id="columnEditOtherContainer" class="mt-2" style="display: none;">
                                <input type="text" class="form-control" id="columnEditOtherInput" placeholder="Enter custom value">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveColumnEditBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="followupModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Follow-up Management - <span id="followupCustomerName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Legend:</strong>
                        <span class="ms-3"><span class="followup-badge followup-pending">1</span> = Pending</span>
                        <span class="ms-3"><span class="followup-badge followup-sent">2</span> = Message Sent</span>
                        <span class="ms-3"><span class="followup-badge followup-responded">3</span> = Got
                        Response</span>
                    </div>
                    <div class="row" id="followupDays">
                        </div>
                    <div class="mt-3">
                        <label for="followupNotes" class="form-label">Notes:</label>
                        <textarea class="form-control" id="followupNotes" rows="3" placeholder="Add any notes about this follow-up"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="changeCredsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Change Credentials</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="changeCredsForm">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Username</label>
                            <input type="text" class="form-control" id="new_username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_password" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveCredsBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Left Stats Section -->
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


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        // Premium Loading Animation
        function showLoading() {
            const overlay = document.createElement('div');
            overlay.className = 'loading-overlay';
            overlay.innerHTML = '<div class="loading-spinner"></div>';
            document.body.appendChild(overlay);
            return overlay;
        }

        function hideLoading(overlay) {
            if (overlay) {
                overlay.remove();
            }
        }

        // Premium Notification System
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'} me-2"></i>
                    <span>${message}</span>
                </div>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideInLeft 0.5s ease-out reverse';
                setTimeout(() => notification.remove(), 500);
            }, 3000);
        }

        // Premium Table Row Animation
        function animateTableRows() {
            const rows = document.querySelectorAll('.customer-table tbody tr');
            rows.forEach((row, index) => {
                row.style.animationDelay = `${index * 0.1}s`;
                row.classList.add('fade-in-up');
            });
        }

        // Premium Hover Effects
        function addPremiumHoverEffects() {
            // Add hover effects to cards
            document.querySelectorAll('.card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Add hover effects to buttons
            document.querySelectorAll('.btn').forEach(btn => {
                btn.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                });
                btn.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize premium effects
            addPremiumHoverEffects();
            
            const customerModal = new bootstrap.Modal(document.getElementById('customerModal'));
            const followupModal = new bootstrap.Modal(document.getElementById('followupModal'));
            const columnEditModal = new bootstrap.Modal(document.getElementById('columnEditModal'));
            const changeCredsModal = new bootstrap.Modal(document.getElementById('changeCredsModal'));
            const customerForm = document.getElementById('customerForm');
            const customerTableBody = document.getElementById('customerTableBody');
            
            let isEditMode = false;
            let currentCustomerId = null;
            let currentDay = null;
            let allCustomers = [];

            // Function to get priority badge class
            function getPriorityBadgeClass(priority) {
                switch(priority?.toLowerCase()) {
                    case 'high': return 'bg-danger';
                    case 'medium': return 'bg-warning';
                    case 'low': return 'bg-info';
                    default: return 'bg-secondary';
                }
            }

            // Function to format month-year display (2025-11 -> 11-2025)
            function formatMonthYear(monthYearStr) {
                if (!monthYearStr || monthYearStr === 'N/A') return 'N/A';
                const parts = monthYearStr.split('-');
                if (parts.length === 2) {
                    return `${parts[1]}-${parts[0]}`;
                }
                return monthYearStr;
            }

            // Function to fetch and display customer data
            async function fetchCustomers() {
                const loadingOverlay = showLoading();
                customerTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted loading-shimmer">Loading customer leads...</td></tr>';
                try {
                    const response = await fetch('get_customers.php');
                    const result = await response.json();
                    
                    if (result.success) {
                        allCustomers = result.customers;
                        renderCustomers(allCustomers);
                        addCopyButtons();
                        enableInlineEditing();
                        animateTableRows();
                        showNotification('Customer data loaded successfully!', 'success');
                    } else {
                        customerTableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">Error: ${result.message}</td></tr>`;
                        showNotification('Error loading customer data', 'error');
                    }
                } catch (error) {
                    customerTableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">Failed to fetch customer data. Please check your network.</td></tr>`;
                    console.error('Error fetching customers:', error);
                    showNotification('Network error. Please try again.', 'error');
                } finally {
                    hideLoading(loadingOverlay);
                }
            }

            function renderCustomers(customers) {
                customerTableBody.innerHTML = '';
                if (customers.length === 0) {
                    customerTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No customer leads found.</td></tr>';
                    return;
                }
                
                customers.forEach(customer => {
                    const project = customer.projects[0] || {};
                    const priorityClass = `priority-${(project.priority_level || '').toLowerCase()}`;
                    
                    // Create follow-up badges based on actual data
                    let followupBadges = '';
                    for (let i = 1; i <= 7; i++) {
                        const status = customer.followups && customer.followups[i] ? customer.followups[i] : 'pending';
                        followupBadges += `<span class="followup-badge followup-${status}">${i}</span>`;
                    }
                    
                    const row = document.createElement('tr');
                    row.className = priorityClass;
                    row.dataset.customerId = customer.customer_id;

                    row.innerHTML = `
                        <td data-field="created_date">
                            <div>${new Date(customer.created_date).toLocaleDateString()}</div>
                            <div class="mt-2">
                                <select class="form-select form-select-sm lead-status-dropdown" data-customer-id="${customer.customer_id}">
                                    <option value="New Lead" ${customer.lead_status === 'New Lead' ? 'selected' : ''}>New Lead</option>
                                    <option value="Qualified" ${customer.lead_status === 'Qualified' ? 'selected' : ''}>Qualified</option>
                                    <option value="Hot Lead" ${customer.lead_status === 'Hot Lead' ? 'selected' : ''}>Hot Lead</option>
                                    <option value="Pressure Sell" ${customer.lead_status === 'Pressure Sell' ? 'selected' : ''}>Pressure Sell</option>
                                    <option value="Cold Lead" ${customer.lead_status === 'Cold Lead' ? 'selected' : ''}>Cold Lead</option>
                                    <option value="Converted" ${customer.lead_status === 'Converted' ? 'selected' : ''}>Converted</option>
                                    <option value="Lost" ${customer.lead_status === 'Lost' ? 'selected' : ''}>Lost</option>
                                </select>
                            </div>
                        </td>
                        <td data-field="customer_id">
                            <div>${customer.customer_id}</div>
                            <div class="mt-1">
                                <span class="badge ${getPriorityBadgeClass(project.priority_level)}">${project.priority_level || 'Medium'}</span>
                            </div>
                        </td>
                        <td class="lead-info-cell">
                            <div class="fw-bold lead-name" data-field="full_name">${(customer.first_name || '') + ' ' + (customer.last_name || '')}</div>
                            <div class="lead-phone" data-field="phone">${customer.phone || 'N/A'}</div>
                            <div class="lead-email" data-field="email">${customer.email || 'N/A'}</div>
                            <div class="lead-country" data-field="country">${customer.country || 'N/A'}</div>
                        </td>
                        <td class="project-details-cell">
                            <div class="fw-bold" data-field="project_name">${project.project_name || 'N/A'}</div>
                            <div data-field="indexing_type">Indexing: ${project.indexing_type || 'N/A'}</div>
                            <div data-field="intake_source">Intake: ${project.intake_source || 'N/A'}</div>
                            <div data-field="intake_month">Month: ${formatMonthYear(project.intake_month) || 'N/A'}</div>
                        </td>
                        <td data-field="project_description">${project.project_description || 'N/A'}</td>
                        <td class="followup-cell" data-customer-id="${customer.customer_id}">
                            <div class="d-flex flex-wrap">
                                ${followupBadges}
                            </div>
                            <button class="btn btn-sm btn-outline-primary mt-2 edit-followup-btn" data-customer-id="${customer.customer_id}" data-customer-name="${(customer.first_name || '') + ' ' + (customer.last_name || '')}">
                                <i class="fas fa-edit"></i> Edit Follow-ups
                            </button>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-sm btn-outline-primary edit-btn" data-customer-id="${customer.customer_id}">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="btn btn-sm btn-outline-warning trash-btn" data-customer-id="${customer.customer_id}">
                                    <i class="fas fa-trash"></i> Trash
                                </button>
                            </div>
                        </td>
                    `;
                    customerTableBody.appendChild(row);
                });
            }
            
            function addCopyButtons() {
                document.querySelectorAll('.lead-info-cell').forEach(cell => {
                    if (cell.querySelector('.copy-btn-container')) return; // Avoid adding multiple times
                    
                    const phone = cell.querySelector('.lead-phone').textContent;
                    const email = cell.querySelector('.lead-email').textContent;
                    
                    const copyButtons = `
                        <div class="mt-1 copy-btn-container">
                            <button class="btn btn-xs btn-outline-secondary copy-btn me-1" data-text="${phone}">
                                <i class="fas fa-copy"></i> Phone
                            </button>
                            <button class="btn btn-xs btn-outline-secondary copy-btn" data-text="${email}">
                                <i class="fas fa-copy"></i> Email
                            </button>
                        </div>
                    `;
                    cell.insertAdjacentHTML('beforeend', copyButtons);
                });

                document.querySelectorAll('.copy-btn').forEach(btn => {
                    btn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const text = this.dataset.text;
                        navigator.clipboard.writeText(text).then(() => {
                            const originalHtml = this.innerHTML;
                            this.innerHTML = '<i class="fas fa-check"></i> Copied!';
                            this.disabled = true;
                            setTimeout(() => {
                                this.innerHTML = originalHtml;
                                this.disabled = false;
                            }, 2000);
                        });
                    });
                });
            }


            // Show modal for new customer
            document.querySelectorAll('#newCustomerBtn, #newCustomerBtnDesktop, #addCustomerBtn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    isEditMode = false;
                    customerForm.reset();
                    document.querySelector('.modal-title').textContent = 'Add New Customer';
                    document.getElementById('customerId').readOnly = false;
                    document.getElementById('customCountryContainer').style.display = 'none';
                    document.getElementById('customIndexingContainer').style.display = 'none';
                    // Reset phone input and country code display
                    document.getElementById('phone').value = '';
                    document.getElementById('countryCodeDisplay').textContent = '+63';
                    document.getElementById('countryCode').value = '+63';
                    customerModal.show();
                });
            });
            
            // Add event listeners for custom fields in modal
            document.getElementById('country').addEventListener('change', function() {
                document.getElementById('customCountryContainer').style.display = this.value === 'Other' ? 'block' : 'none';
            });
            document.getElementById('indexing').addEventListener('change', function() {
                document.getElementById('customIndexingContainer').style.display = this.value === 'Others' ? 'block' : 'none';
            });
            
            // Initialize Flatpickr for intake month
            flatpickr("#intakeMonth", {
                plugins: [new monthSelectPlugin({
                    shorthand: true,
                    dateFormat: "Y-m",
                    altFormat: "F Y"
                })]
            });
            
            // Change Credentials functionality
            document.getElementById('changeCredsBtn').addEventListener('click', function() {
                changeCredsModal.show();
            });
            
            document.getElementById('saveCredsBtn').addEventListener('click', async function() {
                const currentPassword = document.getElementById('current_password').value;
                const newUsername = document.getElementById('new_username').value;
                const newPassword = document.getElementById('new_password').value;
                const confirmPassword = document.getElementById('confirm_password').value;
                
                console.log('Change credentials form submitted');
                console.log('Current password length:', currentPassword.length);
                console.log('New username:', newUsername);
                console.log('New password length:', newPassword.length);
                console.log('Confirm password length:', confirmPassword.length);
                
                if (newPassword !== confirmPassword) {
                    showNotification('New passwords do not match.', 'error');
                    return;
                }
                
                if (!currentPassword || !newUsername || !newPassword) {
                    showNotification('All fields are required.', 'error');
                    return;
                }
                
                try {
                    const requestBody = `current_password=${encodeURIComponent(currentPassword)}&new_username=${encodeURIComponent(newUsername)}&new_password=${encodeURIComponent(newPassword)}`;
                    console.log('Request body:', requestBody);
                    
                    const response = await fetch('change_credentials.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: requestBody
                    });
                    
                    console.log('Response status:', response.status);
                    const result = await response.json();
                    console.log('Response result:', result);
                    
                    if (result.success) {
                        showNotification('Credentials updated successfully.', 'success');
                        changeCredsModal.hide();
                        document.getElementById('changeCredsForm').reset();
                    } else {
                        showNotification('Error: ' + result.message, 'error');
                    }
                } catch (error) {
                    showNotification('An error occurred while updating credentials.', 'error');
                    console.error('Error updating credentials:', error);
                }
            });
            
            // Column Edit functionality
            // Add event listener for dropdown change to show/hide "Other" text input
            document.getElementById('columnEditDropdown').addEventListener('change', function() {
                const otherContainer = document.getElementById('columnEditOtherContainer');
                if (this.value === 'Other' || this.value === 'Others') {
                    otherContainer.style.display = 'block';
                    document.getElementById('columnEditOtherInput').value = '';
                } else {
                    otherContainer.style.display = 'none';
                }
            });
            
            document.getElementById('saveColumnEditBtn').addEventListener('click', async function() {
                const customerId = document.getElementById('editColumnCustomerId').value;
                const field = document.getElementById('editColumnField').value;
                let value;
                
                if (document.getElementById('columnEditDropdown').style.display !== 'none') {
                    const dropdownValue = document.getElementById('columnEditDropdown').value;
                    if (dropdownValue === 'Other' || dropdownValue === 'Others') {
                        value = document.getElementById('columnEditOtherInput').value;
                    } else {
                        value = dropdownValue;
                    }
                } else {
                    value = document.getElementById('columnEditValue').value;
                }
                
                try {
                    let requestBody;
                    
                    // Special handling for full_name field
                    if (field === 'full_name') {
                        const nameParts = value.trim().split(' ');
                        const firstName = nameParts[0] || '';
                        const lastName = nameParts.slice(1).join(' ') || '';
                        
                        // Update both first_name and last_name
                        const response1 = await fetch('/api/update_customer_field.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `customer_id=${customerId}&field=first_name&value=${encodeURIComponent(firstName)}`
                        });
                        
                        const response2 = await fetch('/api/update_customer_field.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `customer_id=${customerId}&field=last_name&value=${encodeURIComponent(lastName)}`
                        });
                        
                        const result1 = await response1.json();
                        const result2 = await response2.json();
                        
                        if (result1.success && result2.success) {
                            showNotification('Name updated successfully.', 'success');
                            columnEditModal.hide();
                            fetchCustomers();
                        } else {
                            showNotification('Error updating name: ' + (result1.message || result2.message), 'error');
                        }
                        return;
                    }
                    
                    // Regular field update
                    requestBody = `customer_id=${customerId}&field=${field}&value=${encodeURIComponent(value)}`;
                    
                    const response = await fetch('/api/update_customer_field.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: requestBody
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        showNotification('Field updated successfully.', 'success');
                        columnEditModal.hide();
                        fetchCustomers();
                    } else {
                        showNotification('Error: ' + result.message, 'error');
                    }
                } catch (error) {
                    showNotification('An error occurred while updating the field.', 'error');
                    console.error('Error updating field:', error);
                }
            });
            
            function getCountryCode() {
                return document.getElementById('countryCode').value;
            }

            // Phone number auto-detection functionality
            function detectCountryCode(phoneNumber) {
                // Remove any spaces, dashes, or parentheses
                const cleanNumber = phoneNumber.replace(/[\s\-\(\)]/g, '');
                
                // Country code patterns (most common ones)
                const countryCodes = {
                    '+91': { code: '+91', name: 'India', pattern: /^\+91/ },
                    '+1': { code: '+1', name: 'US/Canada', pattern: /^\+1/ },
                    '+44': { code: '+44', name: 'UK', pattern: /^\+44/ },
                    '+86': { code: '+86', name: 'China', pattern: /^\+86/ },
                    '+63': { code: '+63', name: 'Philippines', pattern: /^\+63/ },
                    '+84': { code: '+84', name: 'Vietnam', pattern: /^\+84/ },
                    '+33': { code: '+33', name: 'France', pattern: /^\+33/ },
                    '+49': { code: '+49', name: 'Germany', pattern: /^\+49/ },
                    '+81': { code: '+81', name: 'Japan', pattern: /^\+81/ },
                    '+82': { code: '+82', name: 'South Korea', pattern: /^\+82/ },
                    '+61': { code: '+61', name: 'Australia', pattern: /^\+61/ },
                    '+55': { code: '+55', name: 'Brazil', pattern: /^\+55/ },
                    '+7': { code: '+7', name: 'Russia', pattern: /^\+7/ },
                    '+39': { code: '+39', name: 'Italy', pattern: /^\+39/ },
                    '+34': { code: '+34', name: 'Spain', pattern: /^\+34/ },
                    '+31': { code: '+31', name: 'Netherlands', pattern: /^\+31/ },
                    '+46': { code: '+46', name: 'Sweden', pattern: /^\+46/ },
                    '+47': { code: '+47', name: 'Norway', pattern: /^\+47/ },
                    '+45': { code: '+45', name: 'Denmark', pattern: /^\+45/ },
                    '+41': { code: '+41', name: 'Switzerland', pattern: /^\+41/ },
                    '+43': { code: '+43', name: 'Austria', pattern: /^\+43/ },
                    '+32': { code: '+32', name: 'Belgium', pattern: /^\+32/ },
                    '+351': { code: '+351', name: 'Portugal', pattern: /^\+351/ },
                    '+30': { code: '+30', name: 'Greece', pattern: /^\+30/ },
                    '+48': { code: '+48', name: 'Poland', pattern: /^\+48/ },
                    '+420': { code: '+420', name: 'Czech Republic', pattern: /^\+420/ },
                    '+36': { code: '+36', name: 'Hungary', pattern: /^\+36/ },
                    '+40': { code: '+40', name: 'Romania', pattern: /^\+40/ },
                    '+359': { code: '+359', name: 'Bulgaria', pattern: /^\+359/ },
                    '+385': { code: '+385', name: 'Croatia', pattern: /^\+385/ },
                    '+386': { code: '+386', name: 'Slovenia', pattern: /^\+386/ },
                    '+421': { code: '+421', name: 'Slovakia', pattern: /^\+421/ },
                    '+370': { code: '+370', name: 'Lithuania', pattern: /^\+370/ },
                    '+371': { code: '+371', name: 'Latvia', pattern: /^\+371/ },
                    '+372': { code: '+372', name: 'Estonia', pattern: /^\+372/ },
                    '+353': { code: '+353', name: 'Ireland', pattern: /^\+353/ },
                    '+358': { code: '+358', name: 'Finland', pattern: /^\+358/ },
                    '+354': { code: '+354', name: 'Iceland', pattern: /^\+354/ },
                    '+352': { code: '+352', name: 'Luxembourg', pattern: /^\+352/ },
                    '+356': { code: '+356', name: 'Malta', pattern: /^\+356/ },
                    '+357': { code: '+357', name: 'Cyprus', pattern: /^\+357/ },
                    '+90': { code: '+90', name: 'Turkey', pattern: /^\+90/ },
                    '+966': { code: '+966', name: 'Saudi Arabia', pattern: /^\+966/ },
                    '+971': { code: '+971', name: 'UAE', pattern: /^\+971/ },
                    '+965': { code: '+965', name: 'Kuwait', pattern: /^\+965/ },
                    '+973': { code: '+973', name: 'Bahrain', pattern: /^\+973/ },
                    '+974': { code: '+974', name: 'Qatar', pattern: /^\+974/ },
                    '+968': { code: '+968', name: 'Oman', pattern: /^\+968/ },
                    '+20': { code: '+20', name: 'Egypt', pattern: /^\+20/ },
                    '+27': { code: '+27', name: 'South Africa', pattern: /^\+27/ },
                    '+234': { code: '+234', name: 'Nigeria', pattern: /^\+234/ },
                    '+254': { code: '+254', name: 'Kenya', pattern: /^\+254/ },
                    '+233': { code: '+233', name: 'Ghana', pattern: /^\+233/ },
                    '+212': { code: '+212', name: 'Morocco', pattern: /^\+212/ },
                    '+213': { code: '+213', name: 'Algeria', pattern: /^\+213/ },
                    '+216': { code: '+216', name: 'Tunisia', pattern: /^\+216/ },
                    '+218': { code: '+218', name: 'Libya', pattern: /^\+218/ },
                    '+220': { code: '+220', name: 'Gambia', pattern: /^\+220/ },
                    '+221': { code: '+221', name: 'Senegal', pattern: /^\+221/ },
                    '+222': { code: '+222', name: 'Mauritania', pattern: /^\+222/ },
                    '+223': { code: '+223', name: 'Mali', pattern: /^\+223/ },
                    '+224': { code: '+224', name: 'Guinea', pattern: /^\+224/ },
                    '+225': { code: '+225', name: 'Ivory Coast', pattern: /^\+225/ },
                    '+226': { code: '+226', name: 'Burkina Faso', pattern: /^\+226/ },
                    '+227': { code: '+227', name: 'Niger', pattern: /^\+227/ },
                    '+228': { code: '+228', name: 'Togo', pattern: /^\+228/ },
                    '+229': { code: '+229', name: 'Benin', pattern: /^\+229/ },
                    '+230': { code: '+230', name: 'Mauritius', pattern: /^\+230/ },
                    '+231': { code: '+231', name: 'Liberia', pattern: /^\+231/ },
                    '+232': { code: '+232', name: 'Sierra Leone', pattern: /^\+232/ },
                    '+235': { code: '+235', name: 'Chad', pattern: /^\+235/ },
                    '+236': { code: '+236', name: 'Central African Republic', pattern: /^\+236/ },
                    '+237': { code: '+237', name: 'Cameroon', pattern: /^\+237/ },
                    '+238': { code: '+238', name: 'Cape Verde', pattern: /^\+238/ },
                    '+239': { code: '+239', name: 'São Tomé and Príncipe', pattern: /^\+239/ },
                    '+240': { code: '+240', name: 'Equatorial Guinea', pattern: /^\+240/ },
                    '+241': { code: '+241', name: 'Gabon', pattern: /^\+241/ },
                    '+242': { code: '+242', name: 'Republic of the Congo', pattern: /^\+242/ },
                    '+243': { code: '+243', name: 'Democratic Republic of the Congo', pattern: /^\+243/ },
                    '+244': { code: '+244', name: 'Angola', pattern: /^\+244/ },
                    '+245': { code: '+245', name: 'Guinea-Bissau', pattern: /^\+245/ },
                    '+246': { code: '+246', name: 'British Indian Ocean Territory', pattern: /^\+246/ },
                    '+248': { code: '+248', name: 'Seychelles', pattern: /^\+248/ },
                    '+249': { code: '+249', name: 'Sudan', pattern: /^\+249/ },
                    '+250': { code: '+250', name: 'Rwanda', pattern: /^\+250/ },
                    '+251': { code: '+251', name: 'Ethiopia', pattern: /^\+251/ },
                    '+252': { code: '+252', name: 'Somalia', pattern: /^\+252/ },
                    '+253': { code: '+253', name: 'Djibouti', pattern: /^\+253/ },
                    '+255': { code: '+255', name: 'Tanzania', pattern: /^\+255/ },
                    '+256': { code: '+256', name: 'Uganda', pattern: /^\+256/ },
                    '+257': { code: '+257', name: 'Burundi', pattern: /^\+257/ },
                    '+258': { code: '+258', name: 'Mozambique', pattern: /^\+258/ },
                    '+260': { code: '+260', name: 'Zambia', pattern: /^\+260/ },
                    '+261': { code: '+261', name: 'Madagascar', pattern: /^\+261/ },
                    '+262': { code: '+262', name: 'Réunion', pattern: /^\+262/ },
                    '+263': { code: '+263', name: 'Zimbabwe', pattern: /^\+263/ },
                    '+264': { code: '+264', name: 'Namibia', pattern: /^\+264/ },
                    '+265': { code: '+265', name: 'Malawi', pattern: /^\+265/ },
                    '+266': { code: '+266', name: 'Lesotho', pattern: /^\+266/ },
                    '+267': { code: '+267', name: 'Botswana', pattern: /^\+267/ },
                    '+268': { code: '+268', name: 'Swaziland', pattern: /^\+268/ },
                    '+269': { code: '+269', name: 'Comoros', pattern: /^\+269/ },
                    '+290': { code: '+290', name: 'Saint Helena', pattern: /^\+290/ },
                    '+291': { code: '+291', name: 'Eritrea', pattern: /^\+291/ },
                    '+297': { code: '+297', name: 'Aruba', pattern: /^\+297/ },
                    '+298': { code: '+298', name: 'Faroe Islands', pattern: /^\+298/ },
                    '+299': { code: '+299', name: 'Greenland', pattern: /^\+299/ }
                };

                // Check if the number starts with +
                if (cleanNumber.startsWith('+')) {
                    // Find matching country code
                    for (const [code, info] of Object.entries(countryCodes)) {
                        if (info.pattern.test(cleanNumber)) {
                            return {
                                countryCode: code,
                                phoneNumber: cleanNumber.substring(code.length),
                                countryName: info.name
                            };
                        }
                    }
                }

                // Default to +63 if no country code detected
                return {
                    countryCode: '+63',
                    phoneNumber: cleanNumber,
                    countryName: 'Philippines'
                };
            }

            // Add event listener to phone input
            document.getElementById('phone').addEventListener('input', function(e) {
                const input = e.target;
                const value = input.value;
                
                if (value && value.startsWith('+')) {
                    const detected = detectCountryCode(value);
                    
                    // Update country code display and hidden input
                    document.getElementById('countryCodeDisplay').textContent = detected.countryCode;
                    document.getElementById('countryCode').value = detected.countryCode;
                    
                    // Update phone input with just the number part
                    input.value = detected.phoneNumber;
                }
            });

            // Handle form submission
            customerForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(customerForm);
                const countryCodeValue = getCountryCode();
                formData.set('countryCode', countryCodeValue); 
                
                const endpoint = isEditMode ? 'edit_customer.php' : 'add_customer.php';
                
                document.getElementById('saveCustomerBtn').disabled = true;
                document.getElementById('saveCustomerBtn').innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
                
                try {
                    const response = await fetch(endpoint, {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        showNotification(result.message, 'success');
                        customerModal.hide();
                        fetchCustomers();
                    } else {
                        showNotification('Error: ' + result.message, 'error');
                    }
                } catch (error) {
                    showNotification('An error occurred. Please try again.', 'error');
                    console.error('Error saving customer:', error);
                } finally {
                    document.getElementById('saveCustomerBtn').disabled = false;
                    document.getElementById('saveCustomerBtn').innerHTML = 'Save Customer';
                }
            });

            // Handle table actions using event delegation
            customerTableBody.addEventListener('click', async function(e) {
                // Handle Edit Customer
                if (e.target.closest('.edit-btn')) {
                    const customerId = e.target.closest('.edit-btn').dataset.customerId;
                    await editCustomer(customerId);
                }
                
                // Handle Move to Trash
                if (e.target.closest('.trash-btn')) {
                    const customerId = e.target.closest('.trash-btn').dataset.customerId;
                    if (confirm(`Are you sure you want to move customer ${customerId} to trash? You can restore it later from the Trash Leads page.`)) {
                        await moveToTrash(customerId);
                    }
                }
                
                // Handle Edit Follow-ups
                if (e.target.closest('.edit-followup-btn')) {
                    const customerId = e.target.closest('.edit-followup-btn').dataset.customerId;
                    const customerName = e.target.closest('.edit-followup-btn').dataset.customerName;
                    await openFollowupManager(customerId, customerName);
                }

                // Handle Column Edit Popup (supports inner elements with data-field inside a cell)
                const fieldEl = e.target.closest('[data-field]');
                if (fieldEl && fieldEl.closest('tr')) {
                    const customerId = fieldEl.closest('tr').dataset.customerId;
                    const field = fieldEl.dataset.field;
                    
                    // Skip inline editing for created_date and customer_id
                    if (field === 'created_date' || field === 'customer_id') {
                        return;
                    }
                    
                    let currentValue = fieldEl.textContent.trim();
                    if (field === 'priority_level') {
                        // Extract priority value from badge text in customer ID cell
                        const badgeText = fieldEl.querySelector('.badge')?.textContent || '';
                        currentValue = badgeText || 'Medium';
                    } else if (field === 'indexing_type') {
                        currentValue = currentValue.replace(/^Indexing: /, '');
                    } else if (field === 'intake_source') {
                        currentValue = currentValue.replace(/^Intake: /, '');
                    } else if (field === 'full_name') {
                        // Handle full name - keep as is for display, but we'll need to split it
                        currentValue = currentValue;
                    } else if (field === 'phone' || field === 'email') {
                        // Handle N/A values for phone and email
                        currentValue = currentValue === 'N/A' ? '' : currentValue;
                    }
                    
                    document.getElementById('editColumnCustomerId').value = customerId;
                    document.getElementById('editColumnField').value = field;
                    
                    const labelMap = {
                        'full_name': 'Customer Name',
                        'phone': 'Phone Number',
                        'email': 'Email Address',
                        'country': 'Country',
                        'project_name': 'Project Name',
                        'priority_level': 'Priority Level',
                        'intake_source': 'Intake Source',
                        'indexing_type': 'Indexing Type',
                        'lead_status': 'Lead Status',
                        'intake_month': 'Intake Month',
                        'project_description': 'Project Notes'
                    };
                    
                    document.getElementById('columnEditLabel').textContent = labelMap[field] || 'Value';

                    // Show dropdown for specific fields, textarea for others
                    const dropdown = document.getElementById('columnEditDropdown');
                    const textarea = document.getElementById('columnEditValue');
                    
                    if (['priority_level', 'intake_source', 'indexing_type', 'country', 'lead_status', 'intake_month'].includes(field)) {
                        dropdown.style.display = 'block';
                        textarea.style.display = 'none';
                        
                        // Populate dropdown options
                        dropdown.innerHTML = '';
                        if (field === 'priority_level') {
                            dropdown.innerHTML = `
                                <option value="High" ${currentValue === 'High' ? 'selected' : ''}>High</option>
                                <option value="Medium" ${currentValue === 'Medium' ? 'selected' : ''}>Medium</option>
                                <option value="Low" ${currentValue === 'Low' ? 'selected' : ''}>Low</option>
                            `;
                        } else if (field === 'intake_source') {
                            dropdown.innerHTML = `
                                <option value="">Select Source</option>
                                <option value="Website Form" ${currentValue === 'Website Form' ? 'selected' : ''}>Website Form</option>
                                <option value="Referral" ${currentValue === 'Referral' ? 'selected' : ''}>Referral</option>
                                <option value="Social Media" ${currentValue === 'Social Media' ? 'selected' : ''}>Social Media</option>
                                <option value="Email Campaign" ${currentValue === 'Email Campaign' ? 'selected' : ''}>Email Campaign</option>
                                <option value="Phone Inquiry" ${currentValue === 'Phone Inquiry' ? 'selected' : ''}>Phone Inquiry</option>
                                <option value="Event" ${currentValue === 'Event' ? 'selected' : ''}>Event</option>
                                <option value="Online Ad" ${currentValue === 'Online Ad' ? 'selected' : ''}>Online Ad</option>
                                <option value="Other" ${currentValue === 'Other' ? 'selected' : ''}>Other</option>
                            `;
                        } else if (field === 'indexing_type') {
                            dropdown.innerHTML = `
                                <option value="Scopus" ${currentValue === 'Scopus' ? 'selected' : ''}>Scopus</option>
                                <option value="WoS" ${currentValue === 'WoS' ? 'selected' : ''}>Web of Science</option>
                                <option value="Others" ${currentValue === 'Others' ? 'selected' : ''}>Other</option>
                            `;
                        } else if (field === 'country') {
                            dropdown.innerHTML = `
                                <option value="Philippines" ${currentValue === 'Philippines' ? 'selected' : ''}>Philippines</option>
                                <option value="Vietnam" ${currentValue === 'Vietnam' ? 'selected' : ''}>Vietnam</option>
                                <option value="Other" ${currentValue === 'Other' ? 'selected' : ''}>Other</option>
                            `;
                        } else if (field === 'lead_status') {
                            dropdown.innerHTML = `
                                <option value="New Lead" ${currentValue === 'New Lead' ? 'selected' : ''}>New Lead</option>
                                <option value="Qualified" ${currentValue === 'Qualified' ? 'selected' : ''}>Qualified</option>
                                <option value="Hot Lead" ${currentValue === 'Hot Lead' ? 'selected' : ''}>Hot Lead</option>
                                <option value="Pressure Sell" ${currentValue === 'Pressure Sell' ? 'selected' : ''}>Pressure Sell</option>
                                <option value="Cold Lead" ${currentValue === 'Cold Lead' ? 'selected' : ''}>Cold Lead</option>
                                <option value="Converted" ${currentValue === 'Converted' ? 'selected' : ''}>Converted</option>
                                <option value="Lost" ${currentValue === 'Lost' ? 'selected' : ''}>Lost</option>
                                <option value="Other" ${currentValue === 'Other' ? 'selected' : ''}>Other</option>
                            `;
                        } else if (field === 'intake_month') {
                            // Generate month options for 2022-2024
                            const currentYear = new Date().getFullYear();
                            for (let year = 2022; year <= currentYear; year++) {
                                for (let month = 1; month <= 12; month++) {
                                    const monthStr = `${year}-${month.toString().padStart(2, '0')}`;
                                    const displayValue = `${month.toString().padStart(2, '0')}-${year}`;
                                    dropdown.innerHTML += `<option value="${monthStr}" ${currentValue === displayValue ? 'selected' : ''}>${displayValue}</option>`;
                                }
                            }
                        }
                        
                        // Check if current value is a custom "Other" value and show text input
                        const predefinedValues = {
                            'priority_level': ['High', 'Medium', 'Low'],
                            'intake_source': ['Website Form', 'Referral', 'Social Media', 'Email Campaign', 'Phone Inquiry', 'Event', 'Online Ad', 'Other'],
                            'indexing_type': ['Scopus', 'WoS', 'Others'],
                            'country': ['Philippines', 'Vietnam', 'Other'],
                             'lead_status': ['New Lead', 'Qualified', 'Hot Lead', 'Pressure Sell', 'Cold Lead', 'Converted', 'Lost', 'Other']
                        };
                        
                        const isCustomValue = field !== 'intake_month' && !predefinedValues[field].includes(currentValue) && currentValue !== '';
                        
                        // Show "Other" text input if current value is custom
                        const otherContainer = document.getElementById('columnEditOtherContainer');
                        if (isCustomValue) {
                            otherContainer.style.display = 'block';
                            document.getElementById('columnEditOtherInput').value = currentValue;
                            // Set dropdown to "Other" or "Others"
                            if (field === 'indexing_type') {
                                dropdown.value = 'Others';
                            } else {
                                dropdown.value = 'Other';
                            }
                        } else {
                            otherContainer.style.display = 'none';
                        }
                    } else {
                        dropdown.style.display = 'none';
                        textarea.style.display = 'block';
                        textarea.value = currentValue;
                    }
                    
                    columnEditModal.show();
                }
            });

            // Handle lead status dropdown changes
            customerTableBody.addEventListener('change', async function(e) {
                if (e.target.classList.contains('lead-status-dropdown')) {
                    const customerId = e.target.dataset.customerId;
                    const newStatus = e.target.value;
                    
                    try {
                        const response = await fetch('/api/update_customer_field.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: `customer_id=${customerId}&field=lead_status&value=${encodeURIComponent(newStatus)}`
                        });
                        
                        const result = await response.json();
                        if (result.success) {
                            // Update the customer data in memory
                            const customer = allCustomers.find(c => c.customer_id === customerId);
                            if (customer) {
                                customer.lead_status = newStatus;
                            }
                        } else {
                            showNotification('Error updating lead status: ' + result.message, 'error');
                            // Revert the dropdown selection
                            e.target.value = customer.lead_status || 'New Lead';
                        }
                    } catch (error) {
                        showNotification('An error occurred while updating lead status.', 'error');
                        console.error('Error updating lead status:', error);
                        // Revert the dropdown selection
                        const customer = allCustomers.find(c => c.customer_id === customerId);
                        e.target.value = customer ? customer.lead_status || 'New Lead' : 'New Lead';
                    }
                }
            });

            // Edit customer function
            async function editCustomer(customerId) {
                try {
                    const response = await fetch(`/api/edit_customer.php?customer_id=${customerId}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        isEditMode = true;
                        const customer = result.customer;
                        
                        // Populate form with customer data
                        document.getElementById('editCustomerId').value = customer.customer_id;
                        document.getElementById('editProjectId').value = customer.project_id || '';
                        document.getElementById('firstName').value = customer.first_name || '';
                        document.getElementById('lastName').value = customer.last_name || '';
                        document.getElementById('email').value = customer.email || '';
                        
                        // Handle country
                        const countrySelect = document.getElementById('country');
                        const countryOptions = Array.from(countrySelect.options).map(opt => opt.value);
                        if (countryOptions.includes(customer.country)) {
                            countrySelect.value = customer.country;
                             document.getElementById('customCountryContainer').style.display = 'none';
                        } else {
                            countrySelect.value = 'Other';
                            document.getElementById('customCountry').value = customer.country || '';
                            document.getElementById('customCountryContainer').style.display = 'block';
                        }

                        // Handle phone and country code
                        // Set country code and phone number for edit mode
                        if (customer.phone && customer.phone.startsWith('+')) {
                            const detected = detectCountryCode(customer.phone);
                            document.getElementById('countryCodeDisplay').textContent = detected.countryCode;
                            document.getElementById('countryCode').value = detected.countryCode;
                            document.getElementById('phone').value = detected.phoneNumber;
                        } else {
                            document.getElementById('countryCodeDisplay').textContent = '+63';
                            document.getElementById('countryCode').value = '+63';
                            document.getElementById('phone').value = customer.phone || '';
                        }
                        
                        document.getElementById('customerId').value = customer.customer_id;
                        document.getElementById('customerId').readOnly = true;
                        document.getElementById('subject').value = customer.project_name || '';
                        
                        // Handle indexing
                        const indexingSelect = document.getElementById('indexing');
                        const indexingOptions = Array.from(indexingSelect.options).map(opt => opt.value);
                        if(indexingOptions.includes(customer.priority_level)) {
                            indexingSelect.value = customer.priority_level;
                            document.getElementById('customIndexingContainer').style.display = 'none';
                        } else {
                            indexingSelect.value = 'Others';
                            document.getElementById('customIndexing').value = customer.priority_level || '';
                            document.getElementById('customIndexingContainer').style.display = 'block';
                        }

                        document.getElementById('intake').value = customer.intake_source || '';
                        document.getElementById('intakeMonth').value = customer.intake_month || '';
                        document.getElementById('notes').value = customer.project_description || '';
                        
                        document.querySelector('.modal-title').textContent = 'Edit Customer';
                        customerModal.show();
                    } else {
                        showNotification('Error loading customer data: ' + result.message, 'error');
                    }
                } catch (error) {
                    showNotification('Error loading customer data.', 'error');
                    console.error('Error editing customer:', error);
                }
            }

            // Move to trash function
            async function moveToTrash(customerId) {
                try {
                    const response = await fetch('/api/move_to_trash.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ customer_id: customerId })
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        showNotification(result.message, 'success');
                        fetchCustomers();
                        loadTrashStats(); // Update trash count in navigation
                    } else {
                        showNotification('Error: ' + result.message, 'error');
                    }
                } catch (error) {
                    showNotification('An error occurred while moving to trash.', 'error');
                    console.error('Error moving to trash:', error);
                }
            }
            
             // --- Search, Sort, Filter ---
            function addTableControls() {
                const tableControls = `
                    <div class="row mb-3 table-controls">
                        <div class="col-md-5">
                            <input type="text" id="searchInput" class="form-control" placeholder="Search customers, phone, email, project, notes...">
                        </div>
                        <div class="col-md-2">
                            <select id="sortSelect" class="form-select">
                                <option value="customer_id-asc">Customer ID (Asc)</option>
                                <option value="customer_id-desc">Customer ID (Desc)</option>
                                <option value="date-desc">Date (Newest First)</option>
                                <option value="date-asc">Date (Oldest First)</option>
                                <option value="name-asc">Name (A-Z)</option>
                                <option value="name-desc">Name (Z-A)</option>
                                <option value="priority-desc">Priority (High to Low)</option>
                                <option value="priority-asc">Priority (Low to High)</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="filterSelect" class="form-select">
                                <option value="all">All Customers</option>
                                <option value="philippines">Philippines</option>
                                <option value="vietnam">Vietnam</option>
                                <option value="scopus">Scopus</option>
                                <option value="wos">WoS</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button id="applyFiltersBtn" class="btn btn-primary w-100">Apply</button>
                        </div>
                        <div class="col-md-1">
                            <button id="resetSortBtn" class="btn btn-outline-secondary btn-sm" title="Reset Sort">
                                <i class="fas fa-undo"></i>
                            </button>
                        </div>
                    </div>
                `;
                document.querySelector('.card-body').insertAdjacentHTML('afterbegin', tableControls);
                
                document.getElementById('applyFiltersBtn').addEventListener('click', applyFiltersAndSort);
                document.getElementById('searchInput').addEventListener('keyup', (event) => {
                    if (event.key === 'Enter') applyFiltersAndSort();
                });
                
                // Reset sort button
                document.getElementById('resetSortBtn').addEventListener('click', () => {
                    document.getElementById('sortSelect').value = 'date-desc';
                    document.getElementById('searchInput').value = '';
                    document.getElementById('filterSelect').value = 'all';
                    applyFiltersAndSort();
                });
                
                // Column header click sorting
                document.querySelectorAll('.sortable').forEach(header => {
                    header.addEventListener('click', () => {
                        const key = header.getAttribute('data-sort-key');
                        const currentSort = document.getElementById('sortSelect').value;
                        let newSort;
                        
                        if (currentSort.startsWith(key + '-asc')) {
                            newSort = `${key}-desc`;
                        } else {
                            newSort = `${key}-asc`;
                        }
                        
                        document.getElementById('sortSelect').value = newSort;
                        applyFiltersAndSort();
                    });
                });
            }

            function applyFiltersAndSort() {
                const searchTerm = document.getElementById('searchInput').value.toLowerCase();
                const sortBy = document.getElementById('sortSelect').value;
                const filterBy = document.getElementById('filterSelect').value;
                
                let filteredCustomers = allCustomers.filter(customer => {
                    const project = customer.projects[0] || {};
                    const name = `${customer.first_name || ''} ${customer.last_name || ''}`.toLowerCase();
                    const email = (customer.email || '').toLowerCase();
                    const phone = (customer.phone || '').toLowerCase();
                    const country = (customer.country || '').toLowerCase();
                    const projectName = (project.project_name || '').toLowerCase();
                    const projectDescription = (project.project_description || '').toLowerCase();
                    const indexingType = (project.indexing_type || '').toLowerCase();
                    const intakeSource = (project.intake_source || '').toLowerCase();
                    const priorityLevel = (project.priority_level || '').toLowerCase();
                    const customerId = (customer.customer_id || '').toLowerCase();

                    const matchesSearch = searchTerm === '' || 
                        name.includes(searchTerm) || 
                        email.includes(searchTerm) || 
                        phone.includes(searchTerm) ||
                        country.includes(searchTerm) ||
                        projectName.includes(searchTerm) ||
                        projectDescription.includes(searchTerm) ||
                        indexingType.includes(searchTerm) ||
                        intakeSource.includes(searchTerm) ||
                        priorityLevel.includes(searchTerm) ||
                        customerId.includes(searchTerm);
                    
                    let matchesFilter = true;
                    if (filterBy !== 'all') {
                        if (['philippines', 'vietnam'].includes(filterBy)) {
                            matchesFilter = country.includes(filterBy);
                        } else if (['scopus', 'wos'].includes(filterBy)) {
                            matchesFilter = indexing.includes(filterBy);
                        }
                    }
                    return matchesSearch && matchesFilter;
                });
                
                // Sort
                filteredCustomers.sort((a, b) => {
                    const nameA = `${a.first_name || ''} ${a.last_name || ''}`.toLowerCase();
                    const nameB = `${b.first_name || ''} ${b.last_name || ''}`.toLowerCase();
                    const dateA = new Date(a.created_date);
                    const dateB = new Date(b.created_date);
                    
                    // Priority sorting: High=3, Medium=2, Low=1
                    const priorityOrder = { 'High': 3, 'Medium': 2, 'Low': 1 };
                    const projectA = a.projects[0] || {};
                    const projectB = b.projects[0] || {};
                    const priorityA = priorityOrder[projectA.priority_level] || 0;
                    const priorityB = priorityOrder[projectB.priority_level] || 0;

                    switch (sortBy) {
                        case 'customer_id-asc': 
                            // Handle customer IDs like "CU0001", "CU0002", etc.
                            const idA = a.customer_id || '';
                            const idB = b.customer_id || '';
                            
                            // Extract numeric part from customer ID (e.g., "CU0001" -> "0001")
                            const numPartA = idA.replace(/\D/g, '');
                            const numPartB = idB.replace(/\D/g, '');
                            
                            // Convert to numbers for comparison
                            const numA = parseInt(numPartA) || 0;
                            const numB = parseInt(numPartB) || 0;
                            
                            if (numA !== numB) {
                                return numA - numB;
                            }
                            
                            // If numeric parts are equal, sort by full string
                            return idA.localeCompare(idB);
                            
                        case 'customer_id-desc': 
                            // Handle customer IDs like "CU0001", "CU0002", etc.
                            const idA_desc = a.customer_id || '';
                            const idB_desc = b.customer_id || '';
                            
                            // Extract numeric part from customer ID
                            const numPartA_desc = idA_desc.replace(/\D/g, '');
                            const numPartB_desc = idB_desc.replace(/\D/g, '');
                            
                            // Convert to numbers for comparison
                            const numA_desc = parseInt(numPartA_desc) || 0;
                            const numB_desc = parseInt(numPartB_desc) || 0;
                            
                            if (numA_desc !== numB_desc) {
                                return numB_desc - numA_desc;
                            }
                            
                            // If numeric parts are equal, sort by full string (descending)
                            return idB_desc.localeCompare(idA_desc);
                        case 'date-asc': return dateA - dateB;
                        case 'date-desc': return dateB - dateA;
                        case 'name-asc': return nameA.localeCompare(nameB);
                        case 'name-desc': return nameB.localeCompare(nameA);
                        case 'priority-desc': return priorityB - priorityA; // High to Low
                        case 'priority-asc': return priorityA - priorityB;  // Low to High
                        default:
                            return dateB - dateA;
                    }
                });

                renderCustomers(filteredCustomers);
                addCopyButtons();
                enableInlineEditing();
            }


            // --- Follow-up Manager ---
            async function openFollowupManager(customerId, customerName) {
                currentCustomerId = customerId;
                document.getElementById('followupCustomerName').textContent = customerName;
                
                try {
                    const response = await fetch(`/api/followup_manager.php?customer_id=${customerId}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        renderFollowupTiles(result.followups, result.customer, result.followup_dates);
                        followupModal.show();
                    } else {
                        showNotification('Error loading follow-up data: ' + result.message, 'error');
                    }
                } catch (error) {
                    showNotification('Error loading follow-up data.', 'error');
                    console.error('Error loading follow-ups:', error);
                }
            }
            
            function renderFollowupTiles(followups, customer, followupDates) {
                const followupDays = document.getElementById('followupDays');
                followupDays.innerHTML = '';
                
                followups.forEach(followup => {
                    const statusClass = followup.status;
                    const statusText = followup.status.charAt(0).toUpperCase() + followup.status.slice(1);
                    
                    // Format the date for display (convert YYYY-MM-DD to DD-MM-YYYY)
                    let displayDate = 'N/A';
                    if (followupDates && followupDates[followup.day]) {
                        const dateStr = followupDates[followup.day];
                        const dateParts = dateStr.split('-');
                        if (dateParts.length === 3) {
                            displayDate = `${dateParts[2]}-${dateParts[1]}-${dateParts[0]}`;
                        }
                    }
                    
                    const tileHtml = `
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="followup-day-tile ${statusClass}" data-day="${followup.day}" data-status="${followup.status}">
                                <h6 class="fw-bold mb-2">Day ${followup.day}</h6>
                                <small class="text-muted mb-2 d-block">Date: ${displayDate}</small>
                                <p class="small mb-3">${followup.message.substring(0, 100)}...</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Status: ${statusText}</small>
                                    <button class="btn btn-sm whatsapp-btn send-whatsapp-btn"
                                        data-phone="${customer.phone}"
                                        data-message="${encodeURIComponent(followup.message)}"
                                        ${!customer.phone ? 'disabled title="No phone number available"' : ''}>
                                        <i class="fab fa-whatsapp"></i> Copy & Send
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    followupDays.innerHTML += tileHtml;
                });
            }
            
            // Function to save individual follow-up status
            async function saveFollowupStatus(customerId, day, status) {
                try {
                    const response = await fetch('/api/save_followup.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `customer_id=${customerId}&day=${day}&status=${status}`
                    });
                    const result = await response.json();
                    
                    if (!result.success) {
                        console.error('Error saving follow-up:', result.message);
                        // Optionally show a subtle error message
                    }
                } catch (error) {
                    console.error('Error saving follow-up:', error);
                }
            }

            document.getElementById('followupDays').addEventListener('click', function(e) {
                if (e.target.closest('.followup-day-tile') && !e.target.closest('.send-whatsapp-btn')) {
                    const tile = e.target.closest('.followup-day-tile');
                    const currentStatus = tile.dataset.status;
                    
                    let newStatus = 'pending';
                    if (currentStatus === 'pending') newStatus = 'sent';
                    else if (currentStatus === 'sent') newStatus = 'responded';
                    else if (currentStatus === 'responded') newStatus = 'pending';
                    
                    // Update visual state immediately
                    tile.className = `followup-day-tile ${newStatus}`;
                    tile.dataset.status = newStatus;
                    tile.querySelector('.text-muted').textContent = `Status: ${newStatus.charAt(0).toUpperCase() + newStatus.slice(1)}`;
                    currentDay = tile.dataset.day;
                    
                    // Auto-save the change
                    if (currentCustomerId) {
                        saveFollowupStatus(currentCustomerId, tile.dataset.day, newStatus);
                    }
                }

                if (e.target.closest('.send-whatsapp-btn')) {
                    e.stopPropagation();
                    const btn = e.target.closest('.send-whatsapp-btn');
                    const message = decodeURIComponent(btn.dataset.message);
                    
                    // Get customer name from the followup modal title
                    const customerName = document.getElementById('followupCustomerName').textContent;
                    
                    // Clean up the message - remove asterisks and extra Hello
                    let cleanedMessage = message;
                    
                    // Remove asterisks around names (e.g., "*Nulla*" -> "Nulla")
                    cleanedMessage = cleanedMessage.replace(/\*([^*]+)\*/g, '$1');
                    
                    // Remove extra "Hello" if it appears after the name
                    cleanedMessage = cleanedMessage.replace(/^([A-Za-z\s]+),\s*Hello\s+\1,/i, '$1,');
                    
                    const formattedMessage = cleanedMessage;

                    navigator.clipboard.writeText(formattedMessage).then(() => {
                        const originalHtml = btn.innerHTML;
                        btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                        btn.disabled = true;
                        setTimeout(() => {
                            btn.innerHTML = originalHtml;
                            btn.disabled = false;
                        }, 2000);
                        
                        const phone = btn.dataset.phone;
                        if (phone) {
                            const whatsappUrl = `https://wa.me/${phone}`;
                            window.open(whatsappUrl, '_blank');
                        }
                    });
                }
            });
            
            // Save follow-up notes when modal is closed
            document.getElementById('followupModal').addEventListener('hidden.bs.modal', async function() {
                if (currentCustomerId) {
                    const notes = document.getElementById('followupNotes').value;
                    
                    // Save notes to database (update customer notes field)
                    try {
                        const response = await fetch('/api/update_customer_field.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `customer_id=${currentCustomerId}&field=followup_notes&value=${encodeURIComponent(notes)}`
                        });
                        
                        if (response.ok) {
                            // Refresh the customer data to show updated notes
                            fetchCustomers();
                        }
                    } catch (error) {
                        console.error('Error saving follow-up notes:', error);
                    }
                }
            });
            
            // --- Inline Editing ---
            function enableInlineEditing() {
                document.querySelectorAll('[data-field]').forEach(cell => {
                    cell.addEventListener('dblclick', function() {
                        if (this.querySelector('.edit-form')) return; // Already in edit mode
                        
                        const customerId = this.closest('tr').dataset.customerId;
                        const field = this.dataset.field;
                        const currentValue = this.textContent.trim().replace(/^Indexing: |^Intake: /,'');
                        
                        const originalHtml = this.innerHTML;

                        // Check if this field should use a dropdown
                        const dropdownFields = ['country', 'intake_source', 'indexing_type', 'lead_status', 'priority_level', 'intake_month'];
                        let editForm = '';
                        
                        if (dropdownFields.includes(field)) {
                            let options = '';
                            if (field === 'country') {
                                options = `
                                    <option value="Philippines" ${currentValue === 'Philippines' ? 'selected' : ''}>Philippines</option>
                                    <option value="Vietnam" ${currentValue === 'Vietnam' ? 'selected' : ''}>Vietnam</option>
                                    <option value="Other" ${currentValue === 'Other' ? 'selected' : ''}>Other</option>
                                `;
                            } else if (field === 'intake_source') {
                                options = `
                                    <option value="Website Form" ${currentValue === 'Website Form' ? 'selected' : ''}>Website Form</option>
                                    <option value="Referral" ${currentValue === 'Referral' ? 'selected' : ''}>Referral</option>
                                    <option value="Social Media" ${currentValue === 'Social Media' ? 'selected' : ''}>Social Media</option>
                                    <option value="Email Campaign" ${currentValue === 'Email Campaign' ? 'selected' : ''}>Email Campaign</option>
                                    <option value="Phone Inquiry" ${currentValue === 'Phone Inquiry' ? 'selected' : ''}>Phone Inquiry</option>
                                    <option value="Event" ${currentValue === 'Event' ? 'selected' : ''}>Event</option>
                                    <option value="Online Ad" ${currentValue === 'Online Ad' ? 'selected' : ''}>Online Ad</option>
                                    <option value="Other" ${currentValue === 'Other' ? 'selected' : ''}>Other</option>
                                `;
                            } else if (field === 'indexing_type') {
                                options = `
                                    <option value="Scopus" ${currentValue === 'Scopus' ? 'selected' : ''}>Scopus</option>
                                    <option value="WoS" ${currentValue === 'WoS' ? 'selected' : ''}>Web of Science</option>
                                    <option value="Others" ${currentValue === 'Others' ? 'selected' : ''}>Other</option>
                                `;
                            } else if (field === 'lead_status') {
                                options = `
                                    <option value="New Lead" ${currentValue === 'New Lead' ? 'selected' : ''}>New Lead</option>
                                    <option value="Qualified" ${currentValue === 'Qualified' ? 'selected' : ''}>Qualified</option>
                                    <option value="Hot Lead" ${currentValue === 'Hot Lead' ? 'selected' : ''}>Hot Lead</option>
                                    <option value="Pressure Sell" ${currentValue === 'Pressure Sell' ? 'selected' : ''}>Pressure Sell</option>
                                    <option value="Cold Lead" ${currentValue === 'Cold Lead' ? 'selected' : ''}>Cold Lead</option>
                                    <option value="Converted" ${currentValue === 'Converted' ? 'selected' : ''}>Converted</option>
                                    <option value="Lost" ${currentValue === 'Lost' ? 'selected' : ''}>Lost</option>
                                `;
                            } else if (field === 'priority_level') {
                                options = `
                                    <option value="High" ${currentValue === 'High' ? 'selected' : ''}>High</option>
                                    <option value="Medium" ${currentValue === 'Medium' ? 'selected' : ''}>Medium</option>
                                    <option value="Low" ${currentValue === 'Low' ? 'selected' : ''}>Low</option>
                                `;
                            } else if (field === 'intake_month') {
                                // Generate month options for 2022-2024
                                const currentYear = new Date().getFullYear();
                                for (let year = 2022; year <= currentYear; year++) {
                                    for (let month = 1; month <= 12; month++) {
                                        const monthStr = `${year}-${month.toString().padStart(2, '0')}`;
                                        const displayValue = `${month.toString().padStart(2, '0')}-${year}`;
                                        options += `<option value="${monthStr}" ${currentValue === displayValue ? 'selected' : ''}>${displayValue}</option>`;
                                    }
                                }
                            }
                            
                            editForm = `
                                <div class="edit-form">
                                    <select class="form-select mb-2">${options}</select>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-primary save-edit">Save</button>
                                        <button class="btn btn-sm btn-secondary cancel-edit">Cancel</button>
                                    </div>
                                </div>
                            `;
                        } else {
                            editForm = `
                                <div class="edit-form">
                                    <textarea class="form-control mb-2">${currentValue}</textarea>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-primary save-edit">Save</button>
                                        <button class="btn btn-sm btn-secondary cancel-edit">Cancel</button>
                                    </div>
                                </div>
                            `;
                        }
                        
                        this.innerHTML = editForm;
                        const inputElement = this.querySelector('textarea, select');
                        if (inputElement) {
                            inputElement.focus();
                        }

                        this.querySelector('.save-edit').addEventListener('click', async (e) => {
                            e.stopPropagation();
                            const inputElement = this.querySelector('textarea, select');
                            const newValue = inputElement.value;
                            
                            try {
                                const response = await fetch('/api/update_customer_field.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: `customer_id=${customerId}&field=${field}&value=${encodeURIComponent(newValue)}`
                                });
                                const result = await response.json();
                                
                                if (result.success) {
                                    fetchCustomers(); // Easiest way to refresh all data
                                } else {
                                    showNotification('Error: ' + result.message, 'error');
                                    this.innerHTML = originalHtml;
                                }
                            } catch (error) {
                                showNotification('An error occurred while updating.', 'error');
                                this.innerHTML = originalHtml;
                            }
                        });

                        this.querySelector('.cancel-edit').addEventListener('click', (e) => {
                            e.stopPropagation();
                            this.innerHTML = originalHtml;
                        });
                    });
                });
            }
            
            // Load customer stats (total and trashed)
            async function loadCustomerStats() {
                try {
                    const response = await fetch('/api/get_trash_stats.php');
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
                        
                        return { totalCount, trashCount };
                    }
                } catch (error) {
                    console.error('Failed to load customer stats:', error);
                }
                return { totalCount: 0, trashCount: 0 };
            }
            
            // Load trash stats
            async function loadTrashStats() {
                try {
                    const response = await fetch('/api/get_trash_stats.php');
                    const result = await response.json();
                    
                    if (result.success) {
                        const trashCount = result.stats.total_trashed || 0;
                        console.log('Trash count loaded:', trashCount);
                        
                        // Update navigation menu trash count
                        const navTrashCount = document.getElementById('navTrashCount');
                        if (navTrashCount) {
                            navTrashCount.textContent = trashCount;
                            console.log('Trash count updated in navigation:', trashCount);
                        } else {
                            console.log('navTrashCount element not found, retrying...');
                            // If element not found, try again after a short delay
                            setTimeout(() => {
                                const retryNavTrashCount = document.getElementById('navTrashCount');
                                if (retryNavTrashCount) {
                                    retryNavTrashCount.textContent = trashCount;
                                    console.log('Trash count updated on retry:', trashCount);
                                } else {
                                    console.log('navTrashCount element still not found after retry');
                                }
                            }, 500);
                        }
                        
                        // Also update the stats section
                        await loadCustomerStats();
                    }
                } catch (error) {
                    console.error('Failed to load trash stats:', error);
                }
            }
            
            // Initial data load
            fetchCustomers();
            addTableControls();
            
            // Load customer stats and trash stats with a small delay to ensure navigation is loaded
            setTimeout(async () => {
                await loadCustomerStats();
                await loadTrashStats();
            }, 100);
            
            // Also load trash stats immediately on page load
            loadTrashStats();
            
            // Test if badge element exists
            setTimeout(() => {
                const testBadge = document.getElementById('navTrashCount');
                if (testBadge) {
                    console.log('Badge element found:', testBadge);
                    console.log('Badge text:', testBadge.textContent);
                    console.log('Badge styles:', window.getComputedStyle(testBadge));
                } else {
                    console.log('Badge element not found');
                }
            }, 1000);
            
            // Refresh stats every 30 seconds to keep them updated
            setInterval(async () => {
                await loadCustomerStats();
                await loadTrashStats();
            }, 30000);

        });
    </script>
</body>

</html>