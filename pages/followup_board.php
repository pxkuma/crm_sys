<?php
require_once __DIR__ . '/../config/config.php';

// Set page title
$pageTitle = "Follow-up Board";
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
                            <h1 class="h3 mb-0 text-gray-800">Follow-up Board</h1>
                            <div class="d-flex align-items-center gap-2">
                                <a href="/pages/index.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Follow-up Board Content -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-calendar-check me-2"></i>Pending Follow-ups
                                </h6>
                            </div>
                            <div class="card-body">
                                <div id="followupBoardContainer">
                                    <div class="text-center text-muted">
                                        <i class="fas fa-spinner fa-spin fa-2x mb-3"></i>
                                        <p>Loading follow-up data...</p>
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
            
            // Load follow-up data
            loadFollowupData();
        });
        
        async function loadFollowupData() {
            try {
                const response = await fetch("/api/get_pending_followups.php");
                const result = await response.json();
                
                if (result.success) {
                    updateFollowupBoard(result.tasks);
                } else {
                    console.error("Failed to load follow-up data:", result.message);
                }
            } catch (error) {
                console.error("Error loading follow-up data:", error);
            }
        }
        
        function updateFollowupBoard(tasks) {
            const container = document.getElementById("followupBoardContainer");
            if (!container) return;
            
            if (tasks.length === 0) {
                container.innerHTML = '<div class="text-center text-muted py-5">' +
                    '<i class="fas fa-calendar-check fa-3x mb-3"></i>' +
                    '<h5>No pending follow-ups</h5>' +
                    '<p>All follow-ups are up to date!</p>' +
                '</div>';
                return;
            }
            
            // Group tasks by customer and get the latest follow-up day for each
            const customerLatestFollowups = {};
            tasks.forEach(task => {
                const customerId = task.customer_id;
                if (!customerLatestFollowups[customerId] || task.follow_up_number > customerLatestFollowups[customerId].follow_up_number) {
                    customerLatestFollowups[customerId] = task;
                }
            });
            
            // Convert to array and sort by due date
            const latestTasks = Object.values(customerLatestFollowups).sort((a, b) => {
                return new Date(a.due_date) - new Date(b.due_date);
            });
            
            let html = '<div class="table-responsive"><table class="table table-hover">';
            html += '<thead class="table-light"><tr>';
            html += '<th>Customer</th>';
            html += '<th>Phone</th>';
            html += '<th>Latest Follow-up Day</th>';
            html += '<th>Due Date</th>';
            html += '<th>Status</th>';
            html += '<th>Actions</th>';
            html += '</tr></thead><tbody>';
            
            latestTasks.forEach(task => {
                const dueDate = new Date(task.due_date);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const isOverdue = dueDate < today;
                const statusClass = isOverdue ? "danger" : "warning";
                const statusText = isOverdue ? "Overdue" : "Pending";
                
                html += '<tr class="' + (isOverdue ? "table-danger" : "") + '">';
                html += '<td><strong>' + (task.first_name || '') + ' ' + (task.last_name || '') + '</strong></td>';
                html += '<td>' + (task.phone || 'N/A') + '</td>';
                html += '<td>Day ' + task.follow_up_number + '</td>';
                html += '<td>' + task.due_date + '</td>';
                html += '<td><span class="badge bg-' + statusClass + '">' + statusText + '</span></td>';
                html += '<td>';
                html += '<button class="btn btn-success btn-sm me-2" onclick="sendWhatsAppMessage(\'' + task.customer_id + '\', ' + task.follow_up_number + ')">';
                html += '<i class="fab fa-whatsapp me-1"></i> Send WhatsApp';
                html += '</button>';
                html += '<button class="btn btn-primary btn-sm me-2" onclick="markAsSent(\'' + task.customer_id + '\', ' + task.follow_up_number + ')">';
                html += '<i class="fas fa-paper-plane me-1"></i> Mark Sent';
                html += '</button>';
                html += '<button class="btn btn-info btn-sm" onclick="markAsResponded(\'' + task.customer_id + '\', ' + task.follow_up_number + ')">';
                html += '<i class="fas fa-reply me-1"></i> Mark Responded';
                html += '</button>';
                html += '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        }
        
        async function sendWhatsAppMessage(customerId, followUpDay) {
            try {
                // Get customer details and follow-up message
                const response = await fetch('/api/followup_manager.php?customer_id=' + customerId);
                const result = await response.json();
                
                if (result.success && result.followups) {
                    const followup = result.followups.find(f => f.day === followUpDay);
                    if (followup && followup.message) {
                        const customer = result.customer;
                        const phone = customer.phone;
                        
                        if (!phone) {
                            alert('No phone number available for this customer.');
                            return;
                        }
                        
                        // Clean the message (remove extra formatting)
                        let message = followup.message;
                        message = message.replace(/\*nulla\*/gi, '');
                        message = message.replace(/Hello\s+\*\w+\*\s+Hello\s+\w+/gi, (match) => {
                            const nameMatch = match.match(/\*(\w+)\*/);
                            return nameMatch ? 'Hello *' + nameMatch[1] + '*' : match;
                        });
                        
                        // Copy message to clipboard
                        try {
                            await navigator.clipboard.writeText(message);
                            console.log('Message copied to clipboard');
                            
                            // Show success notification
                            showNotification('Message copied to clipboard!', 'success');
                        } catch (err) {
                            console.error('Failed to copy message to clipboard:', err);
                            // Fallback: show message in alert
                            alert('Message to send:\n\n' + message);
                        }
                        
                        // Create WhatsApp URL (without message)
                        const whatsappUrl = 'https://wa.me/' + phone.replace(/[^0-9]/g, '');
                        
                        // Open WhatsApp
                        window.open(whatsappUrl, '_blank');
                        
                        // Mark as sent
                        await markFollowupStatus(customerId, followUpDay, 'sent');
                        
                        // Refresh the board
                        loadFollowupData();
                        
                    } else {
                        alert('Follow-up message not found.');
                    }
                } else {
                    alert('Error loading follow-up data.');
                }
            } catch (error) {
                console.error('Error sending WhatsApp message:', error);
                alert('Error sending WhatsApp message.');
            }
        }
        
        async function markAsSent(customerId, followUpDay) {
            if (confirm('Mark this follow-up as sent?')) {
                await markFollowupStatus(customerId, followUpDay, 'sent');
                loadFollowupData();
            }
        }
        
        async function markAsResponded(customerId, followUpDay) {
            if (confirm('Mark this follow-up as responded?')) {
                await markFollowupStatus(customerId, followUpDay, 'responded');
                loadFollowupData();
            }
        }
        
        async function markFollowupStatus(customerId, day, status) {
            try {
                const response = await fetch('/api/save_followup.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        customer_id: customerId,
                        day: day,
                        status: status
                    })
                });
                
                const result = await response.json();
                if (!result.success) {
                    console.error('Error updating follow-up status:', result.message);
                }
            } catch (error) {
                console.error('Error updating follow-up status:', error);
            }
        }
        
        // Notification function
        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `alert alert-${type === 'success' ? 'success' : 'info'} alert-dismissible fade show position-fixed`;
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(notification);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 3000);
        }
    </script>
</body>
</html>