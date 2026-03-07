// Follow-up Management JavaScript - index.php followup functionality

// ============ Follow-up Manager ============
async function openFollowupManager(customerId, customerName) {
    window.currentCustomerId = customerId;
    document.getElementById('followupCustomerName').textContent = customerName;
    
    try {
        const response = await fetch(`/api/followup_manager.php?customer_id=${customerId}`);
        const result = await response.json();
        
        if (result.success) {
            renderFollowupTiles(result.followups, result.customer, result.followup_dates);
            window.followupModal.show();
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
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted status-text">Status: ${statusText}</small>
                        <button class="btn btn-sm whatsapp-btn send-whatsapp-btn"
                            data-phone="${customer.phone}"
                            data-message="${encodeURIComponent(followup.message)}"
                            ${!customer.phone ? 'disabled title="No phone number available"' : ''}>
                            <i class="fab fa-whatsapp"></i> Send
                        </button>
                    </div>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-danger delete-followup-btn flex-grow-1" 
                            data-day="${followup.day}" data-status="${followup.status}"
                            title="Delete this follow-up record">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        `;
        followupDays.innerHTML += tileHtml;
    });
}

async function saveFollowupStatus(customerId, day, status) {
    try {
        const response = await fetch('/api/save_followup.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `customer_id=${customerId}&day=${day}&status=${status}`
        });
        const result = await response.json();
        
        if (result.success) {
            console.log(`Follow-up saved: Day ${day}, Status: ${status}`);
        } else {
            console.error('Error saving follow-up:', result.message);
            showNotification('Error saving follow-up status', 'error');
        }
        return result.success;
    } catch (error) {
        console.error('Error saving follow-up:', error);
        showNotification('Error saving follow-up', 'error');
        return false;
    }
}

async function deleteFollowupDay(customerId, day, status) {
    if (!confirm(`Delete the follow-up for Day ${day} (Status: ${status})? This action cannot be undone.`)) {
        return false;
    }
    
    try {
        const response = await fetch('/api/delete_followup.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `customer_id=${customerId}&day=${day}`
        });
        const result = await response.json();
        
        if (result.success) {
            console.log(`Follow-up Day ${day} deleted`);
            showNotification('Follow-up deleted successfully', 'success');
            // Reload the modal
            if (customerId) {
                await openFollowupManager(customerId, document.getElementById('followupCustomerName').textContent);
            }
            return true;
        } else {
            console.error('Error deleting follow-up:', result.message);
            showNotification('Error deleting follow-up: ' + result.message, 'error');
            return false;
        }
    } catch (error) {
        console.error('Error deleting follow-up:', error);
        showNotification('Error deleting follow-up', 'error');
        return false;
    }
}

// ============ Follow-up Modal Event Listeners ============
document.addEventListener('DOMContentLoaded', function() {
    const followupDaysContainer = document.getElementById('followupDays');
    
    if (followupDaysContainer) {
        followupDaysContainer.addEventListener('click', function(e) {
            if (e.target.closest('.followup-day-tile') && !e.target.closest('.send-whatsapp-btn')) {
                const tile = e.target.closest('.followup-day-tile');
                const currentStatus = tile.dataset.status;
                
                let newStatus = 'pending';
                if (currentStatus === 'pending') newStatus = 'sent';
                else if (currentStatus === 'sent') newStatus = 'responded';
                else if (currentStatus === 'responded') newStatus = 'pending';
                
                const day = tile.dataset.day;
                
                // Update UI immediately for feedback
                tile.className = `followup-day-tile ${newStatus}`;
                tile.dataset.status = newStatus;
                const statusText = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                tile.querySelector('.status-text').textContent = `Status: ${statusText}`;
                
                window.currentDay = day;
                
                if (window.currentCustomerId) {
                    // Save to database
                    saveFollowupStatus(window.currentCustomerId, day, newStatus).then(success => {
                        if (!success) {
                            // Revert on error
                            tile.className = `followup-day-tile ${currentStatus}`;
                            tile.dataset.status = currentStatus;
                            const prevText = currentStatus.charAt(0).toUpperCase() + currentStatus.slice(1);
                            tile.querySelector('.status-text').textContent = `Status: ${prevText}`;
                            showNotification('Failed to update follow-up status', 'error');
                        }
                    });
                }
            }

            if (e.target.closest('.send-whatsapp-btn')) {
                e.stopPropagation();
                const btn = e.target.closest('.send-whatsapp-btn');
                const message = decodeURIComponent(btn.dataset.message);
                
                const customerName = document.getElementById('followupCustomerName').textContent;
                let cleanedMessage = message;
                cleanedMessage = cleanedMessage.replace(/\*([^*]+)\*/g, '$1');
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

            if (e.target.closest('.delete-followup-btn')) {
                e.stopPropagation();
                const btn = e.target.closest('.delete-followup-btn');
                const day = btn.dataset.day;
                const status = btn.dataset.status;
                
                if (window.currentCustomerId) {
                    deleteFollowupDay(window.currentCustomerId, day, status);
                }
            }
        });
    }

    // Save follow-up notes when modal is closed
    const followupModal = document.getElementById('followupModal');
    if (followupModal) {
        followupModal.addEventListener('hidden.bs.modal', async function() {
            if (window.currentCustomerId) {
                const notes = document.getElementById('followupNotes').value;
                
                try {
                    const response = await fetch('/api/update_customer_field.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `customer_id=${window.currentCustomerId}&field=followup_notes&value=${encodeURIComponent(notes)}`
                    });
                    
                    if (response.ok) {
                        fetchCustomers();
                    }
                } catch (error) {
                    console.error('Error saving follow-up notes:', error);
                }
            }
        });
    }
});
