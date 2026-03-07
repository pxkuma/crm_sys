// Modal Management JavaScript - index.php modals

document.addEventListener('DOMContentLoaded', function() {
    // ============ Column Edit Modal ============
    const columnEditDropdown = document.getElementById('columnEditDropdown');
    
    if (columnEditDropdown) {
        columnEditDropdown.addEventListener('change', function() {
            const otherContainer = document.getElementById('columnEditOtherContainer');
            if (this.value === 'Other' || this.value === 'Others') {
                otherContainer.style.display = 'block';
                document.getElementById('columnEditOtherInput').value = '';
            } else {
                otherContainer.style.display = 'none';
            }
        });
    }

    // Save column edit
    const saveColumnEditBtn = document.getElementById('saveColumnEditBtn');
    if (saveColumnEditBtn) {
        saveColumnEditBtn.addEventListener('click', async function() {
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
                
                if (field === 'full_name') {
                    const nameParts = value.trim().split(' ');
                    const firstName = nameParts[0] || '';
                    const lastName = nameParts.slice(1).join(' ') || '';
                    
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
                        window.columnEditModal.hide();
                        fetchCustomers();
                    } else {
                        showNotification('Error updating name: ' + (result1.message || result2.message), 'error');
                    }
                    return;
                }
                
                requestBody = `customer_id=${customerId}&field=${field}&value=${encodeURIComponent(value)}`;
                
                const response = await fetch('/api/update_customer_field.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: requestBody
                });
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Field updated successfully.', 'success');
                    window.columnEditModal.hide();
                    fetchCustomers();
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (error) {
                showNotification('An error occurred while updating the field.', 'error');
                console.error('Error updating field:', error);
            }
        });
    }

    // ============ Change Credentials Modal ============
    const changeCredsBtn = document.getElementById('changeCredsBtn');
    if (changeCredsBtn) {
        changeCredsBtn.addEventListener('click', function() {
            window.changeCredsModal.show();
        });
    }

    const saveCredsBtn = document.getElementById('saveCredsBtn');
    if (saveCredsBtn) {
        saveCredsBtn.addEventListener('click', async function() {
            const currentPassword = document.getElementById('current_password').value;
            const newUsername = document.getElementById('new_username').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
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
                
                const response = await fetch('/api/change_credentials.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: requestBody
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showNotification('Credentials updated successfully.', 'success');
                    window.changeCredsModal.hide();
                    document.getElementById('changeCredsForm').reset();
                } else {
                    showNotification('Error: ' + result.message, 'error');
                }
            } catch (error) {
                showNotification('An error occurred while updating credentials.', 'error');
                console.error('Error updating credentials:', error);
            }
        });
    }

    // ============ Reset All Leads Modal ============
    const resetAllLeadsModal = document.getElementById('resetAllLeadsModal');
    const resetConfirmInput = document.getElementById('resetConfirmInput');
    const confirmResetBtn = document.getElementById('confirmResetBtn');

    // Clear input when modal opens
    if (resetAllLeadsModal) {
        resetAllLeadsModal.addEventListener('show.bs.modal', function() {
            console.log('Reset modal opening');
            if (resetConfirmInput) {
                resetConfirmInput.value = '';
            }
            if (confirmResetBtn) {
                confirmResetBtn.disabled = true;
                confirmResetBtn.classList.add('disabled');
            }
        });
    }

    // Enable/disable confirm button based on input
    if (resetConfirmInput) {
        console.log('Reset confirm input found, adding event listener');
        resetConfirmInput.addEventListener('input', function() {
            // Trim whitespace and check value
            const typedValue = this.value.trim().toLowerCase();
            console.log('Input value (trimmed):', typedValue);
            
            if (typedValue === 'reset') {
                console.log('Enabling button');
                if (confirmResetBtn) {
                    confirmResetBtn.disabled = false;
                    confirmResetBtn.classList.remove('disabled');
                    confirmResetBtn.removeAttribute('disabled');
                }
            } else {
                console.log('Disabling button');
                if (confirmResetBtn) {
                    confirmResetBtn.disabled = true;
                    confirmResetBtn.classList.add('disabled');
                    confirmResetBtn.setAttribute('disabled', 'disabled');
                }
            }
        });
    } else {
        console.error('Reset confirm input not found');
    }

    // Confirm reset action
    if (confirmResetBtn) {
        confirmResetBtn.addEventListener('click', async function() {
            const confirmation = resetConfirmInput.value.trim();
            
            if (confirmation.toLowerCase() !== 'reset') {
                showNotification('Please type "reset" to confirm.', 'error');
                return;
            }

            // Disable button to prevent multiple clicks
            confirmResetBtn.disabled = true;
            confirmResetBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Resetting...';

            try {
                const response = await fetch('/api/reset_all_leads.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ confirmation: confirmation })
                });

                const result = await response.json();

                if (result.success) {
                    showNotification(result.message, 'success');
                    // Close modal
                    bootstrap.Modal.getInstance(document.getElementById('resetAllLeadsModal')).hide();
                    // Reload page to show empty data
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showNotification('Error: ' + result.message, 'error');
                    confirmResetBtn.disabled = false;
                    confirmResetBtn.innerHTML = '<i class="fas fa-trash-restore me-1"></i>Reset All Data';
                }
            } catch (error) {
                showNotification('An error occurred while resetting the database.', 'error');
                console.error('Error resetting database:', error);
                confirmResetBtn.disabled = false;
                confirmResetBtn.innerHTML = '<i class="fas fa-trash-restore me-1"></i>Reset All Data';
            }
        });
    }
});
