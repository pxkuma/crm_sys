<?php
session_start();
require_once __DIR__ . '/../config/config.php';

try {
    $pdo->query("SELECT 1");
} catch (PDOException $e) {
    die("Database connection failed. Please check your configuration.");
}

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
                                <button class="btn btn-outline-danger btn-sm" id="resetAllLeadsBtn" data-bs-toggle="modal" data-bs-target="#resetAllLeadsModal" title="Reset all leads data">
                                    <i class="fas fa-trash-restore me-1"></i> Reset Database
                                </button>
                                <button class="btn btn-outline-secondary btn-sm" id="changeCredsBtn"><i class="fas fa-key me-1"></i> Change Credentials</button>
                                <a href="/pages/logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col">
                        <div class="card">
                            <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-users me-2"></i>Customer Leads
                                    <span class="text-muted" style="font-size: 0.875rem; font-weight: normal;" id="pagingStatus"></span>
                                </h6>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <input type="text" id="globalSearchInput" class="form-control form-control-sm" placeholder="Search..." style="width: 200px;">
                                    <div id="paginationContainer" class="d-flex align-items-center gap-1"></div>
                                    <button class="btn btn-success btn-sm" id="bulkImportBtn">
                                        <i class="fas fa-file-csv me-1"></i> Bulk Import
                                    </button>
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
                                                <td colspan="7" class="text-center text-muted">Loading customer leads...</td>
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

    <!-- Add/Edit Customer Modal -->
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
    
    <!-- Edit Column Modal -->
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
                            <select class="form-select" id="columnEditDropdown" name="value" style="display: none;"></select>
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

    <!-- Follow-up Modal -->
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
                        <span class="ms-3"><span class="followup-badge followup-responded">3</span> = Got Response</span>
                    </div>
                    <div class="row" id="followupDays"></div>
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

    <!-- Change Credentials Modal -->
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

    <!-- Bulk Import CSV Modal -->
    <div class="modal fade" id="bulkImportModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-csv me-2"></i>Bulk Import from CSV</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>CSV Format Requirements:</h6>
                        <ul class="mb-0 small">
                            <li><strong>Required:</strong> Phone/Mobile number column</li>
                            <li><strong>Optional:</strong> Name (or First Name/Last Name), Email, Country</li>
                            <li><strong>Accepted Headers:</strong>
                                <ul>
                                    <li>Phone: phone, mobile, phone number, mobile number, contact</li>
                                    <li>Name: name, full name, fullname, customer name, first name, last name</li>
                                    <li>Email: email, email address, e-mail</li>
                                    <li>Country: country, nation, location</li>
                                </ul>
                            </li>
                            <li>Headers are case-insensitive</li>
                            <li>Duplicate phone numbers will be skipped</li>
                        </ul>
                    </div>

                    <div class="alert alert-warning">
                        <h6 class="alert-heading"><i class="fas fa-download me-2"></i>Sample CSV Format:</h6>
                        <pre class="mb-0 small" style="background: #fff; padding: 10px; border-radius: 4px;">Name,Phone,Email,Country
John Doe,+1234567890,john@example.com,USA
Jane Smith,+9876543210,jane@example.com,UK</pre>
                        <button class="btn btn-sm btn-outline-primary mt-2" id="downloadTemplateBtn">
                            <i class="fas fa-download me-1"></i>Download CSV Template
                        </button>
                    </div>

                    <form id="bulkImportForm">
                        <div class="mb-3">
                            <label for="csvFile" class="form-label">Select CSV File</label>
                            <input type="file" class="form-control" id="csvFile" accept=".csv" onchange="if(this.files.length > 0) document.getElementById('csvText').value = '';">
                        </div>

                        <div class="text-center my-3 position-relative">
                            <hr class="m-0">
                            <span class="position-absolute top-50 start-50 translate-middle bg-white px-2 text-muted small fw-bold">OR</span>
                        </div>

                        <div class="mb-3">
                            <label for="csvText" class="form-label">Paste CSV Content</label>
                            <textarea class="form-control" id="csvText" rows="5" placeholder="Name,Phone,Email,Country&#10;John Doe,+1234567890,john@example.com,USA&#10;Jane Smith,+9876543210,jane@example.com,UK" style="font-family: monospace; font-size: 0.875rem;" oninput="if(this.value.trim().length > 0) document.getElementById('csvFile').value = '';"></textarea>
                            <div class="form-text">Paste your CSV data directly here. Ensure headers are in the first line.</div>
                        </div>
                    </form>

                    <div id="importProgress" class="d-none">
                        <div class="progress mb-2">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%"></div>
                        </div>
                        <p class="text-center text-muted">Importing leads, please wait...</p>
                    </div>

                    <div id="importResults" class="d-none">
                        <!-- Results will be displayed here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success" id="startImportBtn">
                        <i class="fas fa-upload me-1"></i>Start Import
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset All Leads Modal -->
    <div class="modal fade" id="resetAllLeadsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i>Reset All Leads</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Warning: This action cannot be undone!</h6>
                        <p class="mb-0">This will permanently delete ALL data from:</p>
                        <ul class="mb-0">
                            <li>All customer leads</li>
                            <li>All customer notes</li>
                            <li>All follow-ups</li>
                            <li>All projects</li>
                            <li>All reminders</li>
                        </ul>
                    </div>
                    <div class="mb-3">
                        <label for="resetConfirmInput" class="form-label fw-bold">
                            Type <span class="text-danger">"reset"</span> to confirm:
                        </label>
                        <input type="text" class="form-control" id="resetConfirmInput" placeholder="Type reset here">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmResetBtn" disabled>
                        <i class="fas fa-trash-restore me-1"></i>Reset All Data
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Card -->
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script src="/js/index.js?v=<?php echo time(); ?>"></script>
    <script src="/js/index-followup.js?v=<?php echo time(); ?>"></script>
    <script src="/js/index-modals.js?v=<?php echo time(); ?>"></script>

    <?php include __DIR__ . '/../components/footer.php'; ?>
</body>
</html>
