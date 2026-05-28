<?php
// Notification system component
// Include this in pages where you want to show notifications

if (!isset($_SESSION)) {
    session_start();
}

// Only show notifications for authenticated users
if (!isset($_SESSION['user_id'])) {
    return;
}
?>

<!-- Notification Bell Icon -->
<div class="notification-container">
    <div class="dropdown">
        <button class="btn btn-link position-relative p-2" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fas fa-bell fs-5"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationBadge" style="display: none;">
                0
            </span>
        </button>
        
        <div class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationDropdown">
            <div class="dropdown-header d-flex justify-content-between align-items-center">
                <span>Notifications</span>
                <button class="btn btn-sm btn-link p-0" onclick="markAllNotificationsRead()" title="Mark all as read">
                    <i class="fas fa-check-double"></i>
                </button>
            </div>
            
            <div class="notification-list" id="notificationList">
                <div class="text-center p-3">
                    <div class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            
            <div class="dropdown-divider"></div>
            <div class="dropdown-item-text text-center">
                <button class="btn btn-sm btn-primary" onclick="loadMoreNotifications()">
                    Load More
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Notification Styles -->
<style>
.notification-container {
    position: relative;
}

.notification-dropdown {
    width: 350px;
    max-height: 400px;
    padding: 0;
    border: none;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    border-radius: 10px;
}

.notification-list {
    max-height: 300px;
    overflow-y: auto;
}

.notification-item {
    padding: 12px 16px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background-color 0.2s ease;
    position: relative;
}

.notification-item:hover {
    background-color: #f8f9fa;
}

.notification-item.unread {
    background-color: #e3f2fd;
    border-left: 4px solid #2196f3;
}

.notification-item.unread::before {
    content: '';
    position: absolute;
    top: 50%;
    right: 16px;
    transform: translateY(-50%);
    width: 8px;
    height: 8px;
    background: #2196f3;
    border-radius: 50%;
}

.notification-title {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 4px;
    color: #333;
}

.notification-message {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 4px;
    line-height: 1.3;
}

.notification-time {
    font-size: 0.75rem;
    color: #999;
}

.notification-type-icon {
    width: 20px;
    text-align: center;
    margin-right: 8px;
}

.notification-type-info { color: #2196f3; }
.notification-type-success { color: #4caf50; }
.notification-type-warning { color: #ff9800; }
.notification-type-error { color: #f44336; }

.notification-empty {
    text-align: center;
    padding: 40px 20px;
    color: #999;
}

.notification-empty i {
    font-size: 3rem;
    margin-bottom: 16px;
    opacity: 0.5;
}

@media (max-width: 768px) {
    .notification-dropdown {
        width: 300px;
    }
}
</style>

<!-- Notification JavaScript -->
<script>
let notificationOffset = 0;
let notificationPollingInterval;
let hasMoreNotifications = true;

// Initialize notifications when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    startNotificationPolling();
    
    // Update unread count immediately
    updateUnreadCount();
});

// Load notifications
async function loadNotifications(reset = true) {
    if (reset) {
        notificationOffset = 0;
        hasMoreNotifications = true;
    }
    
    try {
        const response = await fetch(`../api/notifications.php?action=get&limit=10&offset=${notificationOffset}`);
        const data = await response.json();
        
        if (data.success) {
            displayNotifications(data.notifications, reset);
            notificationOffset += data.notifications.length;
            hasMoreNotifications = data.count === 10; // If we got less than limit, no more
        } else {
            console.error('Failed to load notifications:', data.error);
        }
        
    } catch (error) {
        console.error('Error loading notifications:', error);
    }
}

// Display notifications in dropdown
function displayNotifications(notifications, reset = true) {
    const listContainer = document.getElementById('notificationList');
    
    if (reset) {
        listContainer.innerHTML = '';
    }
    
    if (notifications.length === 0 && reset) {
        listContainer.innerHTML = `
            <div class="notification-empty">
                <i class="fas fa-bell-slash"></i>
                <p>No notifications yet</p>
            </div>
        `;
        return;
    }
    
    notifications.forEach(notification => {
        const notificationElement = createNotificationElement(notification);
        listContainer.appendChild(notificationElement);
    });
}

// Create notification element
function createNotificationElement(notification) {
    const div = document.createElement('div');
    div.className = `notification-item ${!notification.is_read ? 'unread' : ''}`;
    div.setAttribute('data-notification-id', notification.id);
    
    const typeIcons = {
        'info': 'fas fa-info-circle notification-type-info',
        'success': 'fas fa-check-circle notification-type-success',
        'warning': 'fas fa-exclamation-triangle notification-type-warning',
        'error': 'fas fa-times-circle notification-type-error',
        'election': 'fas fa-vote-yea notification-type-info',
        'candidate': 'fas fa-user notification-type-info',
        'system': 'fas fa-cog notification-type-info'
    };
    
    const iconClass = typeIcons[notification.type] || 'fas fa-bell notification-type-info';
    
    div.innerHTML = `
        <div class="d-flex">
            <div class="notification-type-icon">
                <i class="${iconClass}"></i>
            </div>
            <div class="flex-grow-1">
                <div class="notification-title">${notification.title}</div>
                <div class="notification-message">${notification.message}</div>
                <div class="notification-time" title="${notification.created_at_full}">
                    ${notification.created_at_formatted}
                </div>
            </div>
        </div>
    `;
    
    // Add click handler to mark as read
    div.addEventListener('click', function() {
        if (!notification.is_read) {
            markNotificationRead(notification.id);
        }
    });
    
    return div;
}

// Mark single notification as read
async function markNotificationRead(notificationId) {
    try {
        const formData = new FormData();
        formData.append('notification_id', notificationId);
        
        const response = await fetch('../api/notifications.php?action=mark_read', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Update UI
            const notificationElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
            if (notificationElement) {
                notificationElement.classList.remove('unread');
            }
            
            // Update badge count
            updateUnreadCount();
        }
        
    } catch (error) {
        console.error('Error marking notification as read:', error);
    }
}

// Mark all notifications as read
async function markAllNotificationsRead() {
    try {
        const response = await fetch('../api/notifications.php?action=mark_all_read', {
            method: 'POST'
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Update UI
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
            
            // Update badge
            updateUnreadCount();
            
            showNotificationToast('All notifications marked as read', 'success');
        }
        
    } catch (error) {
        console.error('Error marking all notifications as read:', error);
    }
}

// Load more notifications
function loadMoreNotifications() {
    if (hasMoreNotifications) {
        loadNotifications(false);
    }
}

// Update unread count badge
async function updateUnreadCount() {
    try {
        const response = await fetch('../api/notifications.php?action=count_unread');
        const data = await response.json();
        
        if (data.success) {
            const badge = document.getElementById('notificationBadge');
            const count = data.unread_count;
            
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }
        
    } catch (error) {
        console.error('Error updating unread count:', error);
    }
}

// Start polling for new notifications
function startNotificationPolling() {
    // Poll every 30 seconds
    notificationPollingInterval = setInterval(() => {
        updateUnreadCount();
        
        // If dropdown is open, refresh notifications
        const dropdown = document.getElementById('notificationDropdown');
        if (dropdown && dropdown.getAttribute('aria-expanded') === 'true') {
            loadNotifications();
        }
    }, 30000);
}

// Stop polling
function stopNotificationPolling() {
    if (notificationPollingInterval) {
        clearInterval(notificationPollingInterval);
    }
}

// Show notification toast
function showNotificationToast(message, type = 'info') {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'primary'} border-0`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('aria-live', 'assertive');
    toast.setAttribute('aria-atomic', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    // Add to toast container or create one
    let toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toastContainer';
        toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        toastContainer.style.zIndex = '9999';
        document.body.appendChild(toastContainer);
    }
    
    toastContainer.appendChild(toast);
    
    // Show toast
    const bsToast = new bootstrap.Toast(toast, {
        autohide: true,
        delay: 5000
    });
    bsToast.show();
    
    // Remove from DOM after hiding
    toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
    });
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    stopNotificationPolling();
});

// Handle visibility change (pause polling when tab is not active)
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        stopNotificationPolling();
    } else {
        startNotificationPolling();
        updateUnreadCount(); // Update immediately when tab becomes active
    }
});

// Refresh notifications when dropdown is opened
document.addEventListener('click', function(e) {
    if (e.target.closest('#notificationDropdown')) {
        setTimeout(() => {
            if (document.getElementById('notificationDropdown').getAttribute('aria-expanded') === 'true') {
                loadNotifications();
            }
        }, 100);
    }
});
</script>
