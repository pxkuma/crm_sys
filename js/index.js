// Dashboard JavaScript - index.php

// ============ Global Variables ============
let searchDebounceTimeout;
let currentPage = 1;
let currentSearch = '';
let currentSortBy = 'customer_id';
let currentSortOrder = 'asc';
let paginationData = {};
let currentStatuses = []; // Selected pipeline status filters

// ============ Skeleton Loading ============
function showSkeletonLoading() {
    const customerTableBody = document.getElementById('customerTableBody');
    customerTableBody.innerHTML = '';
    
    // Create 8 skeleton rows
    for (let i = 0; i < 8; i++) {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><div class="skeleton-loader" style="height: 20px;"></div></td>
            <td><div class="skeleton-loader" style="height: 20px;"></div></td>
            <td>
                <div class="skeleton-loader" style="height: 16px; margin-bottom: 6px;"></div>
                <div class="skeleton-loader" style="height: 14px; width: 70%;"></div>
            </td>
            <td>
                <div class="skeleton-loader" style="height: 16px; margin-bottom: 6px;"></div>
                <div class="skeleton-loader" style="height: 14px; margin-bottom: 6px; width: 80%;"></div>
                <div class="skeleton-loader" style="height: 14px; width: 60%;"></div>
            </td>
            <td><div class="skeleton-loader" style="height: 20px;"></div></td>
            <td><div class="skeleton-loader" style="height: 20px; width: 90%;"></div></td>
            <td>
                <div class="skeleton-loader" style="height: 24px;"></div>
            </td>
        `;
        customerTableBody.appendChild(row);
    }
}

// ============ Loading Animation ============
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

// ============ Notification System ============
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
        notification.style.opacity = '0';
        notification.style.transition = 'opacity 0.3s ease-out';
        setTimeout(() => notification.remove(), 300);
    }, 1500);
}

// ============ Table Animations ============
function animateTableRows() {
    const rows = document.querySelectorAll('.customer-table tbody tr');
    rows.forEach((row, index) => {
        row.style.animationDelay = `${index * 0.1}s`;
        row.classList.add('fade-in-up');
    });
}

// ============ Hover Effects ============
function addPremiumHoverEffects() {
    document.querySelectorAll('.card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    document.querySelectorAll('.btn').forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        btn.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

// ============ Priority Badge Class ============
function getPriorityBadgeClass(priority) {
    switch(priority?.toLowerCase()) {
        case 'high': return 'bg-danger';
        case 'medium': return 'bg-warning';
        case 'low': return 'bg-info';
        default: return 'bg-secondary';
    }
}

// ============ Month/Year Formatting ============
function formatMonthYear(monthYearStr) {
    if (!monthYearStr || monthYearStr === 'N/A') return 'N/A';
    const parts = monthYearStr.split('-');
    if (parts.length === 2) {
        return `${parts[1]}-${parts[0]}`;
    }
    return monthYearStr;
}

// ============ Fetch Customers ============
async function fetchCustomers(page = 1, search = '', sortBy = currentSortBy, sortOrder = currentSortOrder) {
    const customerTableBody = document.getElementById('customerTableBody');
    showSkeletonLoading();
    
    currentPage = page;
    currentSearch = search;
    currentSortBy = sortBy;
    currentSortOrder = sortOrder;
    
    // Build URL with pagination and search parameters
    const params = new URLSearchParams();
    params.append('page', page);
    if (search) {
        params.append('search', search);
    }
    if (sortBy) {
        params.append('sort_by', sortBy);
        params.append('order', sortOrder);
    }
    currentStatuses.forEach(s => params.append('statuses[]', s));
    
    // Update browser URL without reloading
    const newUrl = `${window.location.pathname}?${params.toString()}`;
    window.history.pushState({page, search, sortBy, sortOrder}, '', newUrl);
    
    try {
        const response = await fetch(`/api/get_customers.php?${params.toString()}`);
        const result = await response.json();
        
        if (result.success) {
            window.allCustomers = result.customers;
            paginationData = {
                total_count: result.total_count,
                current_page: result.current_page,
                total_pages: result.total_pages,
                per_page: result.per_page,
                start_entry: result.start_entry,
                end_entry: result.end_entry
            };
            
            renderCustomers(window.allCustomers);
            renderPagination();
            updatePagingStatus();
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
    }
}

// ============ Render Pagination ============
function renderPagination() {
    const container = document.getElementById('paginationContainer');
    if (!container) return;
    
    const { current_page, total_pages } = paginationData;
    
    if (total_pages <= 1) {
        container.innerHTML = '';
        return;
    }
    
    let html = '<div class="d-flex align-items-center gap-2">';
    
    // Previous button
    if (current_page > 1) {
        html += `<button class="btn btn-sm btn-outline-secondary pagination-btn" data-page="${current_page - 1}" title="Previous (Left Arrow)">
            <i class="fas fa-chevron-left"></i>
        </button>`;
    } else {
        html += `<button class="btn btn-sm btn-outline-secondary pagination-btn" disabled>
            <i class="fas fa-chevron-left"></i>
        </button>`;
    }
    
    // Page numbers
    let startPage = Math.max(1, current_page - 2);
    let endPage = Math.min(total_pages, current_page + 2);
    
    // Always show first page
    if (startPage > 1) {
        html += `<button class="btn btn-sm btn-outline-primary pagination-btn" data-page="1">1</button>`;
        if (startPage > 2) {
            html += `<span class="px-2">...</span>`;
        }
    }
    
    // Show page numbers
    for (let i = startPage; i <= endPage; i++) {
        const isActive = i === current_page;
        html += `<button class="btn btn-sm ${isActive ? 'btn-primary' : 'btn-outline-primary'} pagination-btn" 
                    data-page="${i}" ${isActive ? 'disabled' : ''}>${i}</button>`;
    }
    
    // Always show last page
    if (endPage < total_pages) {
        if (endPage < total_pages - 1) {
            html += `<span class="px-2">...</span>`;
        }
        html += `<button class="btn btn-sm btn-outline-primary pagination-btn" data-page="${total_pages}">${total_pages}</button>`;
    }
    
    // Next button
    if (current_page < total_pages) {
        html += `<button class="btn btn-sm btn-outline-secondary pagination-btn" data-page="${current_page + 1}" title="Next (Right Arrow)">
            <i class="fas fa-chevron-right"></i>
        </button>`;
    } else {
        html += `<button class="btn btn-sm btn-outline-secondary pagination-btn" disabled>
            <i class="fas fa-chevron-right"></i>
        </button>`;
    }
    
    // Go to page input
    html += `<div class="input-group input-group-sm" style="width: 120px;">
        <input type="number" class="form-control" id="gotoPageInput" placeholder="Go to" min="1" max="${total_pages}" title="Press Enter to go to page">
    </div>`;
    
    html += '</div>';
    
    container.innerHTML = html;
    
    // Add event listeners to buttons
    container.querySelectorAll('.pagination-btn').forEach(btn => {
        btn.addEventListener('click', () => {
             const page = parseInt(btn.dataset.page);
             if (page && page !== current_page) {
                 fetchCustomers(page, currentSearch, currentSortBy, currentSortOrder);
             }
        });
    });
    
    // Add goto page handler
    const gotoInput = document.getElementById('gotoPageInput');
    if (gotoInput) {
        gotoInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                const page = parseInt(gotoInput.value);
                if (page >= 1 && page <= total_pages) {
                    fetchCustomers(page, currentSearch, currentSortBy, currentSortOrder);
                    gotoInput.value = '';
                } else {
                    showNotification(`Please enter a page between 1 and ${total_pages}`, 'error');
                }
            }
        });
    }
}

// ============ Update Paging Status ============
function updatePagingStatus() {
    const statusElement = document.getElementById('pagingStatus');
    if (!statusElement) return;
    
    const { start_entry, end_entry, total_count } = paginationData;
    
    if (total_count === 0) {
        statusElement.textContent = '';
    } else {
        statusElement.textContent = `(${start_entry}-${end_entry} of ${total_count})`;
    }
}

// ============ Render Customers ============
function renderCustomers(customers) {
    const customerTableBody = document.getElementById('customerTableBody');
    customerTableBody.innerHTML = '';
    
    if (customers.length === 0) {
        customerTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No customer leads found.</td></tr>';
        return;
    }
    
    customers.forEach(customer => {
        const project = customer.projects[0] || {};
        const priorityClass = `priority-${(project.priority_level || '').toLowerCase()}`;
        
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

// ============ Copy Buttons ============
function addCopyButtons() {
    document.querySelectorAll('.lead-info-cell').forEach(cell => {
        if (cell.querySelector('.copy-btn-container')) return;
        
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

// ============ Country Code Detection ============
function detectCountryCode(phoneNumber) {
    const cleanNumber = phoneNumber.replace(/[\s\-\(\)]/g, '');
    const countryCodes = {
        '+93': 'Afghanistan', '+355': 'Albania', '+213': 'Algeria', '+376': 'Andorra', '+244': 'Angola',
        '+54': 'Argentina', '+374': 'Armenia', '+61': 'Australia', '+43': 'Austria', '+994': 'Azerbaijan',
        '+973': 'Bahrain', '+880': 'Bangladesh', '+375': 'Belarus', '+32': 'Belgium', '+501': 'Belize',
        '+229': 'Benin', '+975': 'Bhutan', '+591': 'Bolivia', '+387': 'Bosnia', '+267': 'Botswana',
        '+55': 'Brazil', '+673': 'Brunei', '+359': 'Bulgaria', '+226': 'Burkina Faso', '+257': 'Burundi',
        '+855': 'Cambodia', '+237': 'Cameroon', '+1': 'US/Canada', '+238': 'Cape Verde', '+236': 'Central African Republic',
        '+235': 'Chad', '+56': 'Chile', '+86': 'China', '+57': 'Colombia', '+269': 'Comoros',
        '+242': 'Congo', '+506': 'Costa Rica', '+385': 'Croatia', '+53': 'Cuba', '+357': 'Cyprus',
        '+420': 'Czech Republic', '+45': 'Denmark', '+253': 'Djibouti', '+593': 'Ecuador', '+20': 'Egypt',
        '+503': 'El Salvador', '+240': 'Equatorial Guinea', '+291': 'Eritrea', '+372': 'Estonia', '+251': 'Ethiopia',
        '+679': 'Fiji', '+358': 'Finland', '+33': 'France', '+241': 'Gabon', '+220': 'Gambia',
        '+995': 'Georgia', '+49': 'Germany', '+233': 'Ghana', '+30': 'Greece', '+502': 'Guatemala',
        '+224': 'Guinea', '+245': 'Guinea-Bissau', '+592': 'Guyana', '+509': 'Haiti', '+504': 'Honduras',
        '+852': 'Hong Kong', '+36': 'Hungary', '+354': 'Iceland', '+91': 'India', '+62': 'Indonesia',
        '+98': 'Iran', '+964': 'Iraq', '+353': 'Ireland', '+972': 'Israel', '+39': 'Italy',
        '+225': 'Ivory Coast', '+81': 'Japan', '+962': 'Jordan', '+7': 'Kazakhstan', '+254': 'Kenya',
        '+965': 'Kuwait', '+996': 'Kyrgyzstan', '+856': 'Laos', '+371': 'Latvia', '+961': 'Lebanon',
        '+266': 'Lesotho', '+231': 'Liberia', '+218': 'Libya', '+423': 'Liechtenstein', '+370': 'Lithuania',
        '+352': 'Luxembourg', '+853': 'Macau', '+389': 'Macedonia', '+261': 'Madagascar', '+265': 'Malawi',
        '+60': 'Malaysia', '+960': 'Maldives', '+223': 'Mali', '+356': 'Malta', '+222': 'Mauritania',
        '+230': 'Mauritius', '+52': 'Mexico', '+373': 'Moldova', '+377': 'Monaco', '+976': 'Mongolia',
        '+382': 'Montenegro', '+212': 'Morocco', '+258': 'Mozambique', '+95': 'Myanmar', '+264': 'Namibia',
        '+977': 'Nepal', '+31': 'Netherlands', '+64': 'New Zealand', '+505': 'Nicaragua', '+227': 'Niger',
        '+234': 'Nigeria', '+47': 'Norway', '+968': 'Oman', '+92': 'Pakistan', '+507': 'Panama',
        '+675': 'Papua New Guinea', '+595': 'Paraguay', '+51': 'Peru', '+63': 'Philippines', '+48': 'Poland',
        '+351': 'Portugal', '+974': 'Qatar', '+40': 'Romania', '+7': 'Russia', '+250': 'Rwanda',
        '+966': 'Saudi Arabia', '+221': 'Senegal', '+381': 'Serbia', '+65': 'Singapore', '+421': 'Slovakia',
        '+386': 'Slovenia', '+252': 'Somalia', '+27': 'South Africa', '+82': 'South Korea', '+211': 'South Sudan',
        '+34': 'Spain', '+94': 'Sri Lanka', '+249': 'Sudan', '+597': 'Suriname', '+268': 'Swaziland',
        '+46': 'Sweden', '+41': 'Switzerland', '+963': 'Syria', '+886': 'Taiwan', '+992': 'Tajikistan',
        '+255': 'Tanzania', '+66': 'Thailand', '+228': 'Togo', '+216': 'Tunisia', '+90': 'Turkey',
        '+993': 'Turkmenistan', '+256': 'Uganda', '+380': 'Ukraine', '+971': 'UAE', '+44': 'UK',
        '+1': 'United States', '+598': 'Uruguay', '+998': 'Uzbekistan', '+58': 'Venezuela', '+84': 'Vietnam',
        '+967': 'Yemen', '+260': 'Zambia', '+263': 'Zimbabwe'
    };

    // Sort by length (longest first) to match longer codes first
    const sortedCodes = Object.keys(countryCodes).sort((a, b) => b.length - a.length);
    
    for (const code of sortedCodes) {
        if (cleanNumber.startsWith(code)) {
            return {
                countryCode: code,
                phoneNumber: cleanNumber.substring(code.length),
                countryName: countryCodes[code]
            };
        }
    }

    return {
        countryCode: '+63',
        phoneNumber: cleanNumber,
        countryName: 'Philippines'
    };
}

// ============ Inline Editing ============
function enableInlineEditing() {
    document.querySelectorAll('[data-field]').forEach(cell => {
        cell.addEventListener('dblclick', function() {
            if (this.querySelector('.edit-form')) return;
            
            const customerId = this.closest('tr').dataset.customerId;
            const field = this.dataset.field;
            let currentValue = this.textContent.trim().replace(/^Indexing: |^Intake: |^Month: /,'');
            
            // Replace N/A with empty string for editing
            if (currentValue === 'N/A') {
                currentValue = '';
            }
            
            const originalHtml = this.innerHTML;
            const dropdownFields = ['country', 'intake_source', 'indexing_type', 'lead_status', 'priority_level', 'intake_month'];
            
            let editForm = '';
            if (dropdownFields.includes(field)) {
                let options = getFieldOptions(field, currentValue);
                const needsOtherInput = (field === 'country' || field === 'intake_source' || field === 'indexing_type');
                
                // Check if current value is a custom value (not in predefined options)
                const predefinedValues = {
                    'country': ['Philippines', 'Vietnam', 'Other'],
                    'intake_source': ['Website Form', 'Referral', 'Social Media', 'Email Campaign', 'Phone Inquiry', 'Event', 'Online Ad', 'Other'],
                    'indexing_type': ['Scopus', 'WoS', 'Others']
                };
                const isCustomValue = needsOtherInput && predefinedValues[field] && 
                                    !predefinedValues[field].includes(currentValue) && 
                                    currentValue && currentValue !== '';
                
                editForm = `
                    <div class="edit-form">
                        <select class="form-select mb-2 inline-edit-select">${options}</select>
                        ${needsOtherInput ? `<input type="text" class="form-control mb-2 other-input" placeholder="Enter custom value" value="${isCustomValue ? currentValue : ''}" style="display: none;">` : ''}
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
            if (inputElement) inputElement.focus();
            
            // Handle "Other" option for dropdown fields
            const selectElement = this.querySelector('.inline-edit-select');
            const otherInput = this.querySelector('.other-input');
            if (selectElement && otherInput) {
                // Function to toggle other input visibility
                const toggleOtherInput = () => {
                    if (selectElement.value === 'Other' || selectElement.value === 'Others') {
                        otherInput.style.display = 'block';
                        otherInput.focus();
                    } else {
                        otherInput.style.display = 'none';
                    }
                };
                
                // Check initial value
                toggleOtherInput();
                
                // Listen for changes
                selectElement.addEventListener('change', toggleOtherInput);
            }

            this.querySelector('.save-edit').addEventListener('click', async (e) => {
                e.stopPropagation();
                const selectElement = this.querySelector('select');
                const textareaElement = this.querySelector('textarea');
                const otherInput = this.querySelector('.other-input');
                let newValue;
                
                if (selectElement) {
                    if ((selectElement.value === 'Other' || selectElement.value === 'Others') && otherInput) {
                        newValue = otherInput.value.trim();
                        if (!newValue) {
                            showNotification('Please enter a custom value.', 'error');
                            return;
                        }
                    } else {
                        newValue = selectElement.value;
                    }
                } else if (textareaElement) {
                    newValue = textareaElement.value;
                }
                
                // Validate email if editing email field
                if (field === 'email' && newValue) {
                    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailPattern.test(newValue)) {
                        showNotification('Please enter a valid email address.', 'error');
                        return;
                    }
                    
                    // Check for common email domains
                    const validDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'google.com', 
                                         'live.com', 'icloud.com', 'protonmail.com', 'aol.com', 'mail.com'];
                    const domain = newValue.split('@')[1]?.toLowerCase();
                    
                    if (domain && !validDomains.some(validDomain => domain.includes(validDomain))) {
                        const confirmSave = confirm(`The email domain "${domain}" is not a common provider. Do you want to save it anyway?`);
                        if (!confirmSave) {
                            return;
                        }
                    }
                }
                
                try {
                    const response = await fetch('/api/update_customer_field.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `customer_id=${customerId}&field=${field}&value=${encodeURIComponent(newValue)}`
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        fetchCustomers(currentPage, currentSearch);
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

// ============ Field Options Generator ============
function getFieldOptions(field, currentValue) {
    const currentYear = new Date().getFullYear();
    
    const optionsMap = {
        'country': [
            { value: 'Philippines', label: 'Philippines' },
            { value: 'Vietnam', label: 'Vietnam' },
            { value: 'Other', label: 'Other' }
        ],
        'intake_source': [
            { value: 'Website Form', label: 'Website Form' },
            { value: 'Referral', label: 'Referral' },
            { value: 'Social Media', label: 'Social Media' },
            { value: 'Email Campaign', label: 'Email Campaign' },
            { value: 'Phone Inquiry', label: 'Phone Inquiry' },
            { value: 'Event', label: 'Event' },
            { value: 'Online Ad', label: 'Online Ad' },
            { value: 'Other', label: 'Other' }
        ],
        'indexing_type': [
            { value: 'Scopus', label: 'Scopus' },
            { value: 'WoS', label: 'Web of Science' },
            { value: 'Others', label: 'Other' }
        ],
        'lead_status': [
            { value: 'New Lead', label: 'New Lead' },
            { value: 'Qualified', label: 'Qualified' },
            { value: 'Hot Lead', label: 'Hot Lead' },
            { value: 'Pressure Sell', label: 'Pressure Sell' },
            { value: 'Cold Lead', label: 'Cold Lead' },
            { value: 'Converted', label: 'Converted' },
            { value: 'Lost', label: 'Lost' }
        ],
        'priority_level': [
            { value: 'High', label: 'High' },
            { value: 'Medium', label: 'Medium' },
            { value: 'Low', label: 'Low' }
        ]
    };

    let options = '';
    if (field === 'intake_month') {
        for (let year = 2022; year <= currentYear; year++) {
            for (let month = 1; month <= 12; month++) {
                const monthStr = `${year}-${month.toString().padStart(2, '0')}`;
                const displayValue = `${month.toString().padStart(2, '0')}-${year}`;
                options += `<option value="${monthStr}" ${currentValue === displayValue ? 'selected' : ''}>${displayValue}</option>`;
            }
        }
    } else if (optionsMap[field]) {
        // Check if current value exists in predefined options
        const valueExists = optionsMap[field].some(opt => opt.value === currentValue);
        const isCustomValue = !valueExists && currentValue && currentValue !== 'N/A';
        
        optionsMap[field].forEach(opt => {
            const isOtherOption = (opt.value === 'Other' || opt.value === 'Others');
            const shouldSelect = isCustomValue ? isOtherOption : (currentValue === opt.value);
            options += `<option value="${opt.value}" ${shouldSelect ? 'selected' : ''}>${opt.label}</option>`;
        });
    }
    
    return options;
}

// ============ Pipeline Filter Bar ============
const PIPELINE_STAGES = [
    { id: 'New Lead',   color: '#4e73df' },
    { id: 'Qualified',  color: '#1cc88a' },
    { id: 'Hot Lead',   color: '#e74a3b' },
    { id: 'Warm Lead',  color: '#f39c12' },
    { id: 'Cold Lead',  color: '#858796' },
    { id: 'Converted',  color: '#28a745' },
    { id: 'Lost',       color: '#dc3545' }
];

async function loadPipelineFilterBar() {
    const container = document.getElementById('pipelineFilterBtns');
    if (!container) return;

    let counts = {};
    try {
        const res = await fetch('/api/get_pipeline_counts.php');
        const data = await res.json();
        if (data.success) counts = data.counts;
    } catch (e) { /* silent */ }

    container.innerHTML = '';
    PIPELINE_STAGES.forEach(stage => {
        const count = counts[stage.id] || 0;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pipeline-filter-btn btn btn-sm';
        btn.dataset.status = stage.id;
        btn.style.cssText = `border: 2px solid ${stage.color}; color: ${stage.color}; background: transparent; font-size: 0.75rem; padding: 2px 10px; border-radius: 20px; transition: all 0.15s;`;
        btn.innerHTML = `${stage.id} <span class="badge ms-1" style="background:${stage.color};color:#fff;font-size:0.7rem;">${count}</span>`;

        btn.addEventListener('click', () => {
            const s = btn.dataset.status;
            if (currentStatuses.includes(s)) {
                currentStatuses = currentStatuses.filter(x => x !== s);
                btn.style.background = 'transparent';
                btn.style.color = stage.color;
            } else {
                currentStatuses.push(s);
                btn.style.background = stage.color;
                btn.style.color = '#fff';
            }
            const clearBtn = document.getElementById('clearStatusFilter');
            if (clearBtn) clearBtn.classList.toggle('d-none', currentStatuses.length === 0);
            fetchCustomers(1, currentSearch, currentSortBy, currentSortOrder);
        });

        container.appendChild(btn);
    });

    const clearBtn = document.getElementById('clearStatusFilter');
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            currentStatuses = [];
            document.querySelectorAll('.pipeline-filter-btn').forEach(b => {
                const stage = PIPELINE_STAGES.find(s => s.id === b.dataset.status);
                if (stage) {
                    b.style.background = 'transparent';
                    b.style.color = stage.color;
                }
            });
            clearBtn.classList.add('d-none');
            fetchCustomers(1, currentSearch, currentSortBy, currentSortOrder);
        });
    }
}

function addTableControls() {
    const globalSearchInput = document.getElementById('globalSearchInput');
    
    if (globalSearchInput) {
        // Initial values from URL
        const urlParams = new URLSearchParams(window.location.search);
        const searchFromUrl = urlParams.get('search') || '';
        const sortByUrl = urlParams.get('sort_by') || 'customer_id';
        const sortOrderUrl = urlParams.get('order') || 'asc';
        
        globalSearchInput.value = searchFromUrl;
        currentSortBy = sortByUrl;
        currentSortOrder = sortOrderUrl;
        
        globalSearchInput.addEventListener('input', (event) => {
            clearTimeout(searchDebounceTimeout);
            searchDebounceTimeout = setTimeout(() => {
                const searchTerm = event.target.value.trim();
                fetchCustomers(1, searchTerm, currentSortBy, currentSortOrder); // Reset to page 1 when searching
            }, 500); // 500ms debounce for better UX
        });
    }
    
    // Set up table header sorting
    const tableHeaders = document.querySelectorAll('th[data-sort-key]');
    tableHeaders.forEach(th => {
        th.addEventListener('click', () => {
            const sortKey = th.dataset.sortKey;
            
            // Toggle order if clicking same header, otherwise default to desc
            if (sortKey === currentSortBy) {
                currentSortOrder = currentSortOrder === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortBy = sortKey;
                currentSortOrder = 'asc'; // Default to ascending for new column
            }
            
            // Update UI indicators
            updateSortIndicators(sortKey, currentSortOrder);
            
            // Fetch sorted data
            fetchCustomers(1, currentSearch, currentSortBy, currentSortOrder);
        });
    });
    
    // Initialize sort indicators
    updateSortIndicators(currentSortBy, currentSortOrder);
    
    // Set up browser back/forward button support
    window.addEventListener('popstate', (event) => {
        if (event.state) {
            const { page, search, sortBy, sortOrder } = event.state;
            currentPage = page || 1;
            currentSearch = search || '';
            currentSortBy = sortBy || 'customer_id';
            currentSortOrder = sortOrder || 'asc';
            
            if (globalSearchInput) {
                globalSearchInput.value = currentSearch;
            }
            
            updateSortIndicators(currentSortBy, currentSortOrder);
            fetchCustomers(currentPage, currentSearch, currentSortBy, currentSortOrder);
        }
    });
}

function updateSortIndicators(sortBy, sortOrder) {
    document.querySelectorAll('th[data-sort-key]').forEach(th => {
        const key = th.dataset.sortKey;
        // Reset icon
        let text = th.innerText.replace(/ ▼| ▲/g, ''); 
        th.innerText = text;
        
        if (key === sortBy) {
            th.innerText += sortOrder === 'asc' ? ' ▲' : ' ▼';
        }
    });
}

// ============ Apply Filters and Sort ============
// This function is now deprecated - pagination and search are handled server-side
// Keeping for backward compatibility if needed
/*
function applyFiltersAndSort() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const sortBy = document.getElementById('sortSelect').value;
    const filterBy = document.getElementById('filterSelect').value;
    
    let filteredCustomers = window.allCustomers.filter(customer => {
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
                matchesFilter = indexingType.includes(filterBy);
            }
        }
        return matchesSearch && matchesFilter;
    });
    
    // Sort
    const priorityOrder = { 'High': 3, 'Medium': 2, 'Low': 1 };
    
    filteredCustomers.sort((a, b) => {
        const nameA = `${a.first_name || ''} ${a.last_name || ''}`.toLowerCase();
        const nameB = `${b.first_name || ''} ${b.last_name || ''}`.toLowerCase();
        const dateA = new Date(a.created_date);
        const dateB = new Date(b.created_date);
        const projectA = a.projects[0] || {};
        const projectB = b.projects[0] || {};
        const priorityA = priorityOrder[projectA.priority_level] || 0;
        const priorityB = priorityOrder[projectB.priority_level] || 0;

        const getSortValue = (sortBy) => {
            switch (sortBy) {
                case 'date-asc': return dateA - dateB;
                case 'date-desc': return dateB - dateA;
                case 'name-asc': return nameA.localeCompare(nameB);
                case 'name-desc': return nameB.localeCompare(nameA);
                case 'priority-desc': return priorityB - priorityA;
                case 'priority-asc': return priorityA - priorityB;
                default: return dateB - dateA;
            }
        };

        if (sortBy.includes('customer_id')) {
            const numPartA = parseInt(a.customer_id.replace(/\D/g, '')) || 0;
            const numPartB = parseInt(b.customer_id.replace(/\D/g, '')) || 0;
            return sortBy === 'customer_id-asc' ? numPartA - numPartB : numPartB - numPartA;
        }

        return getSortValue(sortBy);
    });

    renderCustomers(filteredCustomers);
    addCopyButtons();
    enableInlineEditing();
}
*/

// ============ Customer Management ============
async function editCustomer(customerId) {
    try {
        const response = await fetch(`/api/edit_customer.php?customer_id=${customerId}`);
        const result = await response.json();
        
        if (result.success) {
            window.isEditMode = true;
            const customer = result.customer;
            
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
            document.getElementById('intake').value = customer.intake_source || '';
            document.getElementById('intakeMonth').value = customer.intake_month || '';
            document.getElementById('notes').value = customer.project_description || '';
            
            document.querySelector('.modal-title').textContent = 'Edit Customer';
            window.customerModal.show();
        } else {
            showNotification('Error loading customer data: ' + result.message, 'error');
        }
    } catch (error) {
        showNotification('Error loading customer data.', 'error');
        console.error('Error editing customer:', error);
    }
}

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
            fetchCustomers(currentPage, currentSearch);
            loadTrashStats();
        } else {
            showNotification('Error: ' + result.message, 'error');
        }
    } catch (error) {
        showNotification('An error occurred while moving to trash.', 'error');
        console.error('Error moving to trash:', error);
    }
}

// ============ Stats Loading ============
async function loadCustomerStats() {
    try {
        const response = await fetch('/api/get_trash_stats.php');
        const result = await response.json();
        
        if (result.success) {
            const trashCount = result.stats.total_trashed || 0;
            const totalCount = result.stats.total_customers || 0;
            
            const totalCustomersCount = document.getElementById('totalCustomersCount');
            const trashedCustomersCount = document.getElementById('trashedCustomersCount');
            
            if (totalCustomersCount) totalCustomersCount.textContent = totalCount;
            if (trashedCustomersCount) trashedCustomersCount.textContent = trashCount;
            
            return { totalCount, trashCount };
        }
    } catch (error) {
        console.error('Failed to load customer stats:', error);
    }
    return { totalCount: 0, trashCount: 0 };
}

async function loadTrashStats() {
    try {
        const response = await fetch('/api/get_trash_stats.php');
        const result = await response.json();
        
        if (result.success) {
            const trashCount = result.stats.total_trashed || 0;
            const navTrashCount = document.getElementById('navTrashCount');
            if (navTrashCount) {
                navTrashCount.textContent = trashCount;
            }
            await loadCustomerStats();
        }
    } catch (error) {
        console.error('Failed to load trash stats:', error);
    }
}

// ============ Initialize on DOM Ready ============
document.addEventListener('DOMContentLoaded', function() {
    addPremiumHoverEffects();
    
    window.customerModal = new bootstrap.Modal(document.getElementById('customerModal'));
    window.followupModal = new bootstrap.Modal(document.getElementById('followupModal'));
    window.columnEditModal = new bootstrap.Modal(document.getElementById('columnEditModal'));
    window.changeCredsModal = new bootstrap.Modal(document.getElementById('changeCredsModal'));
    
    const customerForm = document.getElementById('customerForm');
    const customerTableBody = document.getElementById('customerTableBody');
    window.isEditMode = false;

    // Phone input country code detection
    document.getElementById('phone').addEventListener('input', function(e) {
        const input = e.target;
        const value = input.value;
        
        if (value && value.startsWith('+')) {
            const detected = detectCountryCode(value);
            document.getElementById('countryCodeDisplay').textContent = detected.countryCode;
            document.getElementById('countryCode').value = detected.countryCode;
            input.value = detected.phoneNumber;
        }
    });

    // New Customer Button
    document.querySelectorAll('#newCustomerBtn, #newCustomerBtnDesktop, #addCustomerBtn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            window.isEditMode = false;
            customerForm.reset();
            document.querySelector('.modal-title').textContent = 'Add New Customer';
            document.getElementById('customerId').readOnly = false;
            document.getElementById('customCountryContainer').style.display = 'none';
            document.getElementById('customIndexingContainer').style.display = 'none';
            document.getElementById('phone').value = '';
            document.getElementById('countryCodeDisplay').textContent = '+63';
            document.getElementById('countryCode').value = '+63';
            window.customerModal.show();
        });
    });

    // Country field change
    document.getElementById('country').addEventListener('change', function() {
        document.getElementById('customCountryContainer').style.display = this.value === 'Other' ? 'block' : 'none';
    });

    document.getElementById('indexing').addEventListener('change', function() {
        document.getElementById('customIndexingContainer').style.display = this.value === 'Others' ? 'block' : 'none';
    });

    // Flatpickr initialization
    flatpickr("#intakeMonth", {
        plugins: [new monthSelectPlugin({
            shorthand: true,
            dateFormat: "Y-m",
            altFormat: "F Y"
        })]
    });

    // Form submission
    customerForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(customerForm);
        formData.set('countryCode', document.getElementById('countryCode').value);
        
        const endpoint = window.isEditMode ? '/api/edit_customer.php' : '/api/add_customer.php';
        const saveBtn = document.getElementById('saveCustomerBtn');
        
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Saving...';
        
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();
            
            if (result.success) {
                showNotification(result.message, 'success');
                window.customerModal.hide();
                fetchCustomers(currentPage, currentSearch);
            } else {
                showNotification('Error: ' + result.message, 'error');
            }
        } catch (error) {
            showNotification('An error occurred. Please try again.', 'error');
            console.error('Error saving customer:', error);
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = 'Save Customer';
        }
    });

    // Table actions delegation
    customerTableBody.addEventListener('click', async function(e) {
        if (e.target.closest('.edit-btn')) {
            const customerId = e.target.closest('.edit-btn').dataset.customerId;
            await editCustomer(customerId);
        }
        
        if (e.target.closest('.trash-btn')) {
            const customerId = e.target.closest('.trash-btn').dataset.customerId;
            if (confirm(`Are you sure you want to move customer ${customerId} to trash?`)) {
                await moveToTrash(customerId);
            }
        }
        
        if (e.target.closest('.edit-followup-btn')) {
            const customerId = e.target.closest('.edit-followup-btn').dataset.customerId;
            const customerName = e.target.closest('.edit-followup-btn').dataset.customerName;
            await openFollowupManager(customerId, customerName);
        }
    });

    // Lead status dropdown changes
    customerTableBody.addEventListener('change', async function(e) {
        if (e.target.classList.contains('lead-status-dropdown')) {
            const customerId = e.target.dataset.customerId;
            const newStatus = e.target.value;
            
            try {
                const response = await fetch('/api/update_customer_field.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `customer_id=${customerId}&field=lead_status&value=${encodeURIComponent(newStatus)}`
                });
                
                const result = await response.json();
                if (result.success) {
                    const customer = window.allCustomers.find(c => c.customer_id === customerId);
                    if (customer) customer.lead_status = newStatus;
                } else {
                    showNotification('Error updating lead status: ' + result.message, 'error');
                    e.target.value = window.allCustomers.find(c => c.customer_id === customerId)?.lead_status || 'New Lead';
                }
            } catch (error) {
                showNotification('An error occurred while updating lead status.', 'error');
                console.error('Error updating lead status:', error);
            }
        }
    });

    // Initial data load
    const urlParams = new URLSearchParams(window.location.search);
    const initialPage = parseInt(urlParams.get('page')) || 1;
    const initialSearch = urlParams.get('search') || '';
    
    fetchCustomers(initialPage, initialSearch);
    addTableControls();
    
    // Keyboard shortcuts for pagination
    document.addEventListener('keydown', (e) => {
        // Only if not typing in an input/textarea
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;
        
        const { current_page, total_pages } = paginationData;
        
        // Left arrow = previous page
        if (e.key === 'ArrowLeft' && current_page > 1) {
            e.preventDefault();
            fetchCustomers(current_page - 1, currentSearch);
        }
        
        // Right arrow = next page
        if (e.key === 'ArrowRight' && current_page < total_pages) {
            e.preventDefault();
            fetchCustomers(current_page + 1, currentSearch);
        }
        
        // Home = first page
        if (e.key === 'Home' && e.ctrlKey && current_page !== 1) {
            e.preventDefault();
            fetchCustomers(1, currentSearch);
        }
        
        // End = last page
        if (e.key === 'End' && e.ctrlKey && current_page !== total_pages) {
            e.preventDefault();
            fetchCustomers(total_pages, currentSearch);
        }
    });
    
    setTimeout(async () => {
        await loadCustomerStats();
        await loadTrashStats();
        await loadPipelineFilterBar();
    }, 100);
    
    loadTrashStats();
    
    // Refresh stats every 30 seconds
    setInterval(async () => {
        await loadCustomerStats();
        await loadTrashStats();
    }, 30000);

    // ============ Bulk Import CSV ============
    const bulkImportBtn = document.getElementById('bulkImportBtn');
    const bulkImportModalEl = document.getElementById('bulkImportModal');
    const startImportBtn = document.getElementById('startImportBtn');
    const downloadTemplateBtn = document.getElementById('downloadTemplateBtn');

    if (bulkImportBtn && bulkImportModalEl) {
        const bulkImportModal = new bootstrap.Modal(bulkImportModalEl);
        
        bulkImportBtn.addEventListener('click', () => {
            console.log('Bulk import button clicked');
            // Reset form
            document.getElementById('bulkImportForm').reset();
            document.getElementById('importProgress').classList.add('d-none');
            document.getElementById('importResults').classList.add('d-none');
            bulkImportModal.show();
        });
    } else {
        console.error('Bulk import elements not found:', { bulkImportBtn, bulkImportModalEl });
    }

    if (downloadTemplateBtn) {
        downloadTemplateBtn.addEventListener('click', () => {
            const csvContent = 'Name,Phone,Email,Country\nJohn Doe,+1234567890,john@example.com,USA\nJane Smith,+9876543210,jane@example.com,UK\n';
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'leads_import_template.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        });
    }

    if (startImportBtn) {
        startImportBtn.addEventListener('click', async () => {
            const fileInput = document.getElementById('csvFile');
            const textArea = document.getElementById('csvText');
            let file = fileInput.files[0];
            let isPasted = false;
            
            // Prioritize text area if it has content
            const textContent = textArea && textArea.value ? textArea.value.trim() : '';

            // If text area has content, use that regardless of file input
            if (textContent.length > 0) {
                file = new File([textContent], "pasted_leads.csv", { type: "text/csv" });
                isPasted = true;
            } 
            // If no text, check for file input
            else if (!file) {
                alert('Please select a CSV file or paste CSV content');
                return;
            }

            if (!isPasted && !file.name.toLowerCase().endsWith('.csv')) {
                alert('Please select a valid CSV file');
                return;
            }

            // Show progress
            document.getElementById('importProgress').classList.remove('d-none');
            document.getElementById('importResults').classList.add('d-none');
            startImportBtn.disabled = true;

            try {
                const formData = new FormData();
                formData.append('csv_file', file);

                const response = await fetch('/api/bulk_import_csv.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                // Hide progress
                document.getElementById('importProgress').classList.add('d-none');
                startImportBtn.disabled = false;

                // Show results
                const resultsDiv = document.getElementById('importResults');
                resultsDiv.classList.remove('d-none');

                if (result.success) {
                    let resultsHTML = `
                        <div class="alert alert-success">
                            <h6 class="alert-heading"><i class="fas fa-check-circle me-2"></i>Import Completed!</h6>
                            <ul class="mb-0">
                                <li><strong>Total Rows:</strong> ${result.total}</li>
                                <li><strong>Successfully Imported:</strong> ${result.imported}</li>
                                <li><strong>Skipped:</strong> ${result.skipped}</li>
                            </ul>
                        </div>
                    `;

                    if (result.errors && result.errors.length > 0) {
                        resultsHTML += `
                            <div class="alert alert-warning">
                                <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Errors/Warnings:</h6>
                                <ul class="mb-0 small" style="max-height: 200px; overflow-y: auto;">
                                    ${result.errors.map(err => `<li>${err}</li>`).join('')}
                                </ul>
                                ${result.errors.length >= 20 ? '<p class="mb-0 mt-2 small text-muted"><em>Showing first 20 errors only</em></p>' : ''}
                            </div>
                        `;
                    }

                    resultsDiv.innerHTML = resultsHTML;

                    // Refresh customer list
                    if (result.imported > 0) {
                        setTimeout(() => {
                            fetchCustomers(currentPage, currentSearch);
                            loadCustomerStats();
                        }, 1500);
                    }
                } else {
                    resultsDiv.innerHTML = `
                        <div class="alert alert-danger">
                            <h6 class="alert-heading"><i class="fas fa-times-circle me-2"></i>Import Failed</h6>
                            <p class="mb-0">${result.message}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Import error:', error);
                document.getElementById('importProgress').classList.add('d-none');
                startImportBtn.disabled = false;
                
                const resultsDiv = document.getElementById('importResults');
                resultsDiv.classList.remove('d-none');
                resultsDiv.innerHTML = `
                    <div class="alert alert-danger">
                        <h6 class="alert-heading"><i class="fas fa-times-circle me-2"></i>Import Failed</h6>
                        <p class="mb-0">An unexpected error occurred. Please try again.</p>
                    </div>
                `;
            }
        });
    }
});
