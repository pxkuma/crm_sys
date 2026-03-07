<?php
session_start();
require_once __DIR__ . '/../config/config.php';

$status = $_GET['status'] ?? 'New Lead';
$validStatuses = ['New Lead', 'Qualified', 'Hot Lead', 'Pressure Sell', 'Cold Lead', 'Converted', 'Lost'];

if (!in_array($status, $validStatuses)) {
    $status = 'New Lead';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($status); ?> Pipeline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/style.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/monthSelect/index.js"></script>
    <style>
        body { background-color: #f8f9fc; }
        .pipeline-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .customer-table {
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        .table th {
            background-color: #f8f9fc;
            border-top: none;
            font-weight: 600;
            color: #5a5c69;
        }
        .lead-status-dropdown {
            font-size: 0.875rem;
        }
        .followup-badge {
            display: inline-block;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            text-align: center;
            line-height: 24px;
            font-size: 0.75rem;
            font-weight: bold;
            margin: 2px;
        }
        .followup-pending { background-color: #e74a3b; color: white; }
        .followup-sent { background-color: #f39c12; color: white; }
        .followup-responded { background-color: #1cc88a; color: white; }
        
        /* Follow-up tile styles to match main dashboard */
        .followup-day-tile {
            background: white;
            border-radius: 0.5rem;
            padding: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            border-left: 4px solid #4e73df;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .followup-day-tile:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.25);
        }
        .followup-day-tile.pending {
            border-left-color: #e74a3b;
        }
        .followup-day-tile.sent {
            border-left-color: #f39c12;
        }
        .followup-day-tile.responded {
            border-left-color: #1cc88a;
        }
        .whatsapp-btn {
            background-color: #25d366;
            border-color: #25d366;
            color: white;
            font-size: 0.75rem;
        }
        .whatsapp-btn:hover {
            background-color: #128c7e;
            border-color: #128c7e;
            color: white;
        }
        .whatsapp-btn:disabled {
            background-color: #6c757d;
            border-color: #6c757d;
            opacity: 0.6;
        }
    </style>
</head>
<body>
    <div class="pipeline-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0"><?php echo htmlspecialchars($status); ?> Pipeline</h1>
                    <p class="mb-0">Customers in <?php echo htmlspecialchars($status); ?> status</p>
                </div>
                <div>
                    <a href="/pages/pipeline.php" class="btn btn-light me-2">
                        <i class="fas fa-arrow-left me-1"></i> Back to Pipeline
                    </a>
                    <a href="/pages/index.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-tachometer-alt me-1"></i> Main Dashboard
                    </a>
                    <a href="/pages/export_data.php" class="btn btn-outline-light">
                        <i class="fas fa-download me-1"></i> Export Data
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="card customer-table">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary"><?php echo htmlspecialchars($status); ?> Customers</h6>
                <span class="badge bg-primary" id="customerCount">Loading...</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover customer-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer ID</th>
                                <th>Lead Information</th>
                                <th>Project Details</th>
                                <th>Notes</th>
                                <th>Follow-up</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="customerTableBody">
                            <tr>
                                <td colspan="7" class="text-center text-muted">Loading customers...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Follow-up Management Modal -->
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
                    <div class="row" id="followupDays">
                    </div>
                    <div class="mt-3">
                        <label for="followupNotes" class="form-label">Notes:</label>
                        <textarea class="form-control" id="followupNotes" rows="3" placeholder="Add any notes about this follow-up"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveFollowupBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Customer Modal -->
    <div class="modal fade" id="customerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="customerForm">
                    <div class="modal-body">
                        <input type="hidden" id="editCustomerId" name="customerId">
                        <input type="hidden" id="editProjectId" name="projectId">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="firstName" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="firstName" name="firstName" required>
                            </div>
                            <div class="col-md-6">
                                <label for="lastName" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="lastName" name="lastName">
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email">
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone</label>
                                <div class="input-group">
                                    <select class="form-select" id="countryCode" name="countryCode" style="max-width: 120px;">
                                        <option value="+1">+1 (US)</option>
                                        <option value="+44">+44 (UK)</option>
                                        <option value="+91">+91 (India)</option>
                                        <option value="+86">+86 (China)</option>
                                        <option value="+81">+81 (Japan)</option>
                                        <option value="+49">+49 (Germany)</option>
                                        <option value="+33">+33 (France)</option>
                                        <option value="+39">+39 (Italy)</option>
                                        <option value="+34">+34 (Spain)</option>
                                        <option value="+7">+7 (Russia)</option>
                                        <option value="+55">+55 (Brazil)</option>
                                        <option value="+61">+61 (Australia)</option>
                                        <option value="+82">+82 (South Korea)</option>
                                        <option value="+63">+63 (Philippines)</option>
                                        <option value="+60">+60 (Malaysia)</option>
                                        <option value="+65">+65 (Singapore)</option>
                                        <option value="+66">+66 (Thailand)</option>
                                        <option value="+84">+84 (Vietnam)</option>
                                        <option value="+62">+62 (Indonesia)</option>
                                        <option value="+880">+880 (Bangladesh)</option>
                                        <option value="+92">+92 (Pakistan)</option>
                                        <option value="+93">+93 (Afghanistan)</option>
                                        <option value="+94">+94 (Sri Lanka)</option>
                                        <option value="+95">+95 (Myanmar)</option>
                                        <option value="+977">+977 (Nepal)</option>
                                        <option value="+975">+975 (Bhutan)</option>
                                        <option value="+960">+960 (Maldives)</option>
                                        <option value="+880">+880 (Bangladesh)</option>
                                        <option value="+92">+92 (Pakistan)</option>
                                        <option value="+93">+93 (Afghanistan)</option>
                                        <option value="+94">+94 (Sri Lanka)</option>
                                        <option value="+95">+95 (Myanmar)</option>
                                        <option value="+977">+977 (Nepal)</option>
                                        <option value="+975">+975 (Bhutan)</option>
                                        <option value="+960">+960 (Maldives)</option>
                                    </select>
                                    <input type="tel" class="form-control" id="phone" name="phone">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="country" class="form-label">Country</label>
                                <select class="form-select" id="country" name="country">
                                    <option value="">Select Country</option>
                                    <option value="United States">United States</option>
                                    <option value="United Kingdom">United Kingdom</option>
                                    <option value="Canada">Canada</option>
                                    <option value="Australia">Australia</option>
                                    <option value="Germany">Germany</option>
                                    <option value="France">France</option>
                                    <option value="Italy">Italy</option>
                                    <option value="Spain">Spain</option>
                                    <option value="Netherlands">Netherlands</option>
                                    <option value="Sweden">Sweden</option>
                                    <option value="Norway">Norway</option>
                                    <option value="Denmark">Denmark</option>
                                    <option value="Finland">Finland</option>
                                    <option value="Switzerland">Switzerland</option>
                                    <option value="Austria">Austria</option>
                                    <option value="Belgium">Belgium</option>
                                    <option value="Ireland">Ireland</option>
                                    <option value="New Zealand">New Zealand</option>
                                    <option value="Japan">Japan</option>
                                    <option value="South Korea">South Korea</option>
                                    <option value="Singapore">Singapore</option>
                                    <option value="Hong Kong">Hong Kong</option>
                                    <option value="India">India</option>
                                    <option value="China">China</option>
                                    <option value="Brazil">Brazil</option>
                                    <option value="Mexico">Mexico</option>
                                    <option value="Argentina">Argentina</option>
                                    <option value="Chile">Chile</option>
                                    <option value="Colombia">Colombia</option>
                                    <option value="Peru">Peru</option>
                                    <option value="Venezuela">Venezuela</option>
                                    <option value="Uruguay">Uruguay</option>
                                    <option value="Paraguay">Paraguay</option>
                                    <option value="Bolivia">Bolivia</option>
                                    <option value="Ecuador">Ecuador</option>
                                    <option value="Guyana">Guyana</option>
                                    <option value="Suriname">Suriname</option>
                                    <option value="French Guiana">French Guiana</option>
                                    <option value="South Africa">South Africa</option>
                                    <option value="Egypt">Egypt</option>
                                    <option value="Nigeria">Nigeria</option>
                                    <option value="Kenya">Kenya</option>
                                    <option value="Ghana">Ghana</option>
                                    <option value="Morocco">Morocco</option>
                                    <option value="Tunisia">Tunisia</option>
                                    <option value="Algeria">Algeria</option>
                                    <option value="Libya">Libya</option>
                                    <option value="Sudan">Sudan</option>
                                    <option value="Ethiopia">Ethiopia</option>
                                    <option value="Tanzania">Tanzania</option>
                                    <option value="Uganda">Uganda</option>
                                    <option value="Rwanda">Rwanda</option>
                                    <option value="Botswana">Botswana</option>
                                    <option value="Namibia">Namibia</option>
                                    <option value="Zimbabwe">Zimbabwe</option>
                                    <option value="Zambia">Zambia</option>
                                    <option value="Malawi">Malawi</option>
                                    <option value="Mozambique">Mozambique</option>
                                    <option value="Madagascar">Madagascar</option>
                                    <option value="Mauritius">Mauritius</option>
                                    <option value="Seychelles">Seychelles</option>
                                    <option value="Comoros">Comoros</option>
                                    <option value="Mayotte">Mayotte</option>
                                    <option value="Réunion">Réunion</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div id="customCountryContainer" class="mt-2" style="display: none;">
                                    <input type="text" class="form-control" id="customCountry" name="customCountry" placeholder="Enter country name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="budget" class="form-label">Budget (USD)</label>
                                <input type="number" class="form-control" id="budget" name="budget" min="0" step="0.01">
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
                                    <option value="Warm Lead">Warm Lead</option>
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
                        
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Add any additional notes about this customer"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const customerTableBody = document.getElementById('customerTableBody');
            const customerCount = document.getElementById('customerCount');
            const status = '<?php echo $status; ?>';
            let allCustomers = [];
            let currentCustomerId = null;
            let isEditMode = false;

            // Initialize modals
            const customerModal = new bootstrap.Modal(document.getElementById('customerModal'));
            const followupModal = new bootstrap.Modal(document.getElementById('followupModal'));

            // Function to get priority badge class
            function getPriorityBadgeClass(priority) {
                switch(priority) {
                    case 'High': return 'bg-danger';
                    case 'Medium': return 'bg-warning';
                    case 'Low': return 'bg-success';
                    default: return 'bg-secondary';
                }
            }

            // Function to fetch and display customer data
            async function fetchCustomers() {
                customerTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Loading customers...</td></tr>';
                try {
                    const response = await fetch(`/api/get_customers_by_status.php?status=${encodeURIComponent(status)}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        allCustomers = result.customers;
                        renderCustomers(allCustomers);
                        customerCount.textContent = allCustomers.length;
                    } else {
                        customerTableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">Error: ${result.message}</td></tr>`;
                    }
                } catch (error) {
                    customerTableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">Failed to fetch customer data. Please check your network.</td></tr>`;
                    console.error('Error fetching customers:', error);
                }
            }

            function renderCustomers(customers) {
                customerTableBody.innerHTML = '';
                if (customers.length === 0) {
                    customerTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No customers found in this pipeline status.</td></tr>';
                    return;
                }
                
                customers.forEach(customer => {
                    const project = customer.projects[0] || {};
                    const priorityClass = `priority-${(project.priority_level || '').toLowerCase()}`;
                    
                    // Create follow-up badges based on actual data
                    let followupBadges = '';
                    for (let i = 1; i <= 7; i++) {
                        const followupStatus = customer.followups && customer.followups[i] ? customer.followups[i] : 'pending';
                        followupBadges += `<span class="followup-badge followup-${followupStatus}">${i}</span>`;
                    }
                    
                    const row = document.createElement('tr');
                    row.className = priorityClass;
                    row.dataset.customerId = customer.customer_id;

                    row.innerHTML = `
                        <td data-field="created_date">
                            <div>${new Date(customer.created_date).toLocaleDateString()}</div>
                            <div class="mt-2">
                                <select class="form-select form-select-sm lead-status-dropdown" data-customer-id="${customer.customer_id}" style="max-width: 120px;">
                                    <option value="New Lead" ${customer.lead_status === 'New Lead' ? 'selected' : ''}>New Lead</option>
                                    <option value="Qualified" ${customer.lead_status === 'Qualified' ? 'selected' : ''}>Qualified</option>
                                    <option value="Hot Lead" ${customer.lead_status === 'Hot Lead' ? 'selected' : ''}>Hot Lead</option>
                                    <option value="Warm Lead" ${customer.lead_status === 'Warm Lead' ? 'selected' : ''}>Warm Lead</option>
                                    <option value="Cold Lead" ${customer.lead_status === 'Cold Lead' ? 'selected' : ''}>Cold Lead</option>
                                    <option value="Converted" ${customer.lead_status === 'Converted' ? 'selected' : ''}>Converted</option>
                                    <option value="Lost" ${customer.lead_status === 'Lost' ? 'selected' : ''}>Lost</option>
                                </select>
                            </div>
                        </td>
                        <td data-field="customer_id">
                            <div>${customer.customer_id}</div>
                            <div class="small mt-1">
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
                            <div data-field="intake_month">Month: ${project.intake_month || customer.cust_intake_month || 'N/A'}</div>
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
                                    <i class="fas fa-trash"></i> Move to Trash
                                </button>
                            </div>
                        </td>
                    `;
                    customerTableBody.appendChild(row);
                });
            }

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
                            
                            // If status changed, refresh the page to show updated pipeline
                            if (newStatus !== status) {
                                window.location.href = `/pages/pipeline_detail.php?status=${encodeURIComponent(newStatus)}`;
                            }
                        } else {
                            alert('Error updating lead status: ' + result.message);
                            // Revert the dropdown selection
                            e.target.value = customer.lead_status || 'New Lead';
                        }
                    } catch (error) {
                        console.error('Error updating lead status:', error);
                        alert('Error updating lead status. Please try again.');
                        // Revert the dropdown selection
                        e.target.value = customer.lead_status || 'New Lead';
                    }
                }
            });

            // Handle table actions using event delegation
            customerTableBody.addEventListener('click', async function(e) {
                const cell = e.target.closest('td');

                // Handle Edit Customer button
                if (e.target.closest('.edit-btn')) {
                    const customerId = e.target.closest('.edit-btn').dataset.customerId;
                    await editCustomer(customerId);
                }
                
                // Handle Delete Customer button
                else if (e.target.closest('.trash-btn')) {
                    const customerId = e.target.closest('.trash-btn').dataset.customerId;
                    if (confirm(`Are you sure you want to move customer ${customerId} to trash? You can restore it later from the Trash Leads page.`)) {
                        await moveToTrash(customerId);
                    }
                }
                
                // Handle Edit Follow-ups button
                else if (e.target.closest('.edit-followup-btn')) {
                    const customerId = e.target.closest('.edit-followup-btn').dataset.customerId;
                    const customerName = e.target.closest('.edit-followup-btn').dataset.customerName;
                    await openFollowupManager(customerId, customerName);
                }
            });

            // Edit customer function (for full edit modal)
            async function editCustomer(customerId) {
                try {
                    const response = await fetch(`/api/edit_customer.php?customer_id=${customerId}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        isEditMode = true;
                        const customer = result.customer;
                        
                        // Debug: Log the customer data to see what we're getting
                        console.log('Customer data received:', customer);
                        console.log('indexing_type:', customer.indexing_type);
                        console.log('priority_level:', customer.priority_level);
                        
                        document.getElementById('editCustomerId').value = customer.customer_id;
                        document.getElementById('editProjectId').value = customer.project_id || '';
                        document.getElementById('firstName').value = customer.first_name || '';
                        document.getElementById('lastName').value = customer.last_name || '';
                        document.getElementById('email').value = customer.email || '';
                        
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

                        document.getElementById('phone').value = customer.phone_only || '';
                        const countryCodeSelect = document.getElementById('countryCode');
                        const codeOptions = Array.from(countryCodeSelect.options).map(opt => opt.value);
                        if(codeOptions.includes(customer.country_code)) {
                            countryCodeSelect.value = customer.country_code;
                        } else {
                            countryCodeSelect.value = '+1';
                        }

                        document.getElementById('budget').value = customer.budget || '';
                        
                        // Handle indexing type dropdown
                        const indexingSelect = document.getElementById('indexing');
                        const indexingOptions = Array.from(indexingSelect.options).map(opt => opt.value);
                        if(indexingOptions.includes(customer.indexing_type)) {
                            indexingSelect.value = customer.indexing_type;
                            document.getElementById('customIndexingContainer').style.display = 'none';
                        } else {
                            indexingSelect.value = 'Others';
                            document.getElementById('customIndexing').value = customer.indexing_type || '';
                            document.getElementById('customIndexingContainer').style.display = 'block';
                        }
                        
                        document.getElementById('intake').value = customer.intake_source || '';
                        document.getElementById('intakeMonth').value = customer.intake_month || '';
                        document.getElementById('leadStatus').value = customer.lead_status || 'New Lead';
                        document.getElementById('priority').value = customer.priority_level || 'Medium';
                        document.getElementById('notes').value = customer.project_description || '';
                        
                        document.querySelector('.modal-title').textContent = 'Edit Customer';
                        customerModal.show();
                    } else {
                        alert('Error loading customer data: ' + result.message);
                    }
                } catch (error) {
                    alert('Error loading customer data.');
                    console.error('Error editing customer:', error);
                }
            }

            // Delete customer function
            async function moveToTrash(customerId) {
                try {
                    const response = await fetch('/api/move_to_trash.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ customer_id: customerId })
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        alert(result.message);
                        fetchCustomers();
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (error) {
                    alert('An error occurred while moving to trash.');
                    console.error('Error moving to trash:', error);
                }
            }

            // Follow-up Manager functions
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
                        alert('Error loading follow-up data: ' + result.message);
                    }
                } catch (error) {
                    alert('Error loading follow-up data.');
                    console.error('Error loading follow-ups:', error);
                }
            }
            
            function renderFollowupTiles(followups, customer, followup_dates) {
                const followupDays = document.getElementById('followupDays');
                followupDays.innerHTML = '';
                
                followups.forEach(followup => {
                    const statusClass = followup.status;
                    const statusText = followup.status.charAt(0).toUpperCase() + followup.status.slice(1);
                    const dateString = followup_dates[followup.day] || '';
                    
                    const tileHtml = `
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="followup-day-tile ${statusClass}" data-day="${followup.day}" data-status="${followup.status}">
                                <h6 class="fw-bold mb-2">Day ${followup.day} <small class="text-muted fw-normal">(${dateString})</small></h6>
                                <p class="small mb-3">${followup.message.substring(0, 100)}...</p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">Status: ${statusText}</small>
                                    <button class="btn btn-sm whatsapp-btn send-whatsapp-btn"
                                        data-phone="${customer.phone}"
                                        data-message="${followup.message}"
                                        ${!customer.phone ? 'disabled title="No phone number available"' : ''}>
                                        <i class="fab fa-whatsapp"></i> Send Message
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    followupDays.innerHTML += tileHtml;
                });
            }

            // Handle follow-up tile clicks for status changes
            document.getElementById('followupDays').addEventListener('click', function(e) {
                const tile = e.target.closest('.followup-day-tile');
                if (!tile) return;
                
                const currentStatus = tile.dataset.status;
                const day = tile.dataset.day;
                
                // Cycle through statuses: pending -> sent -> responded -> pending
                let newStatus;
                switch(currentStatus) {
                    case 'pending':
                        newStatus = 'sent';
                        break;
                    case 'sent':
                        newStatus = 'responded';
                        break;
                    case 'responded':
                        newStatus = 'pending';
                        break;
                    default:
                        newStatus = 'pending';
                }
                
                // Update tile appearance
                tile.className = `followup-day-tile ${newStatus}`;
                tile.dataset.status = newStatus;
                
                // Update status text
                const statusText = tile.querySelector('small.text-muted');
                if (statusText) {
                    statusText.textContent = `Status: ${newStatus.charAt(0).toUpperCase() + newStatus.slice(1)}`;
                }
            });

            // Save follow-up changes
            document.getElementById('saveFollowupBtn').addEventListener('click', async function() {
                if (!currentCustomerId) {
                    alert('No customer selected.');
                    return;
                }
                
                const tiles = document.querySelectorAll('.followup-day-tile');
                const notes = document.getElementById('followupNotes').value;
                
                for (const tile of tiles) {
                    const day = tile.dataset.day;
                    const status = tile.dataset.status;

                    try {
                        await fetch('/api/save_followup.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: `customer_id=${currentCustomerId}&day=${day}&status=${status}&notes=${encodeURIComponent(notes)}`
                        });
                    } catch (error) {
                         console.error(`Error saving follow-up for day ${day}:`, error);
                    }
                }
                
                alert('Follow-up statuses updated successfully.');
                followupModal.hide();
                fetchCustomers();
            });

            // Customer form submission
            document.getElementById('customerForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const url = isEditMode ? 'edit_customer.php' : 'add_customer.php';
                
                try {
                    const response = await fetch(url, {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        alert(result.message);
                        customerModal.hide();
                        this.reset();
                        isEditMode = false;
                        document.querySelector('.modal-title').textContent = 'Add New Customer';
                        fetchCustomers();
                    } else {
                        alert('Error: ' + result.message);
                    }
                } catch (error) {
                    alert('An error occurred while saving the customer.');
                    console.error('Error saving customer:', error);
                }
            });

            // Handle country selection change
            document.getElementById('country').addEventListener('change', function() {
                const customContainer = document.getElementById('customCountryContainer');
                if (this.value === 'Other') {
                    customContainer.style.display = 'block';
                } else {
                    customContainer.style.display = 'none';
                }
            });

            // Handle indexing selection change
            document.getElementById('indexing').addEventListener('change', function() {
                const customContainer = document.getElementById('customIndexingContainer');
                if (this.value === 'Others') {
                    customContainer.style.display = 'block';
                } else {
                    customContainer.style.display = 'none';
                }
            });

            // Initialize Flatpickr for intake month
            flatpickr("#intakeMonth", {
                plugins: [new monthSelectPlugin({
                    shorthand: true,
                    dateFormat: "Y-m",
                    altFormat: "F Y"
                })],
                altInput: true,
                allowInput: true,
                onReady: function(selectedDates, dateStr, instance) {
                    if (instance.altInput) {
                        instance.altInput.classList.add('form-control-sm');
                    }
                }
            });

            // WhatsApp functionality
            document.getElementById('followupDays').addEventListener('click', async function(e) {
                const btn = e.target.closest('.whatsapp-btn');
                if (!btn) return;
                e.preventDefault();
                
                const phone = btn.getAttribute('data-phone');
                const message = btn.getAttribute('data-message');
                
                if (!phone) {
                    alert('No phone number available for this customer.');
                    return;
                }
                
                try {
                    // Copy message to clipboard and open WhatsApp
                    navigator.clipboard.writeText(message).then(() => {
                        console.log('Message copied to clipboard');
                        const whatsappUrl = `https://wa.me/${phone}`;
                        window.open(whatsappUrl, '_blank');
                    }).catch(err => {
                        console.error('Failed to copy to clipboard:', err);
                        alert('Failed to copy message to clipboard. Please copy manually.');
                    });
                    
                    // Show feedback
                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-check"></i> Opened!';
                    btn.disabled = true;
                    setTimeout(() => {
                        btn.innerHTML = originalHtml;
                        btn.disabled = false;
                    }, 2000);
                } catch (error) {
                    console.error('WhatsApp action failed:', error);
                    // Fallback: just open WhatsApp without message
                    const whatsappUrl = `https://wa.me/${phone}`;
                    window.open(whatsappUrl, '_blank');
                }
            });

            // Initial load
            fetchCustomers();
        });
    </script>
    
    <!-- Customer Stats Component -->
    <?php include __DIR__ . '/../components/customer_stats.php'; ?>
</body>
</html>
