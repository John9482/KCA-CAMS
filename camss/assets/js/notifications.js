/**
 * Notifications JavaScript File
 * Handles real-time notifications and notification management
 */

class NotificationManager {
    constructor() {
        this.notificationSound = new Audio('../assets/sounds/notification.mp3');
        this.notificationSound.volume = 0.3;
        this.pollingInterval = 30000; // 30 seconds
        this.pollingTimer = null;
        this.eventSource = null;
        this.notificationPermission = 'default';
        
        this.init();
    }
    
    init() {
        this.checkNotificationPermission();
        this.initEventListeners();
        this.startPolling();
        this.loadNotificationSettings();
        this.initSSE(); // Server-Sent Events for real-time
    }
    
    /**
     * Check notification permission
     */
    checkNotificationPermission() {
        if ('Notification' in window) {
            this.notificationPermission = Notification.permission;
            
            if (this.notificationPermission === 'default') {
                // Request permission on user interaction
                document.addEventListener('click', this.requestPermission.bind(this), { once: true });
            }
        }
    }
    
    /**
     * Request notification permission
     */
    requestPermission() {
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().then(permission => {
                this.notificationPermission = permission;
                
                if (permission === 'granted') {
                    this.showWelcomeNotification();
                }
            });
        }
    }
    
    /**
     * Show welcome notification
     */
    showWelcomeNotification() {
        if (this.notificationPermission === 'granted') {
            new Notification('CAMS - Notifications Enabled', {
                body: 'You will now receive real-time notifications from the system.',
                icon: '../assets/images/logo.png',
                tag: 'welcome'
            });
        }
    }
    
    /**
     * Initialize event listeners
     */
    initEventListeners() {
        // Mark as read when clicking notification
        document.addEventListener('click', (e) => {
            const notificationItem = e.target.closest('.notification-item');
            if (notificationItem && notificationItem.dataset.id) {
                this.markAsRead(notificationItem.dataset.id);
            }
        });
        
        // Mark all as read
        const markAllBtn = document.querySelector('.mark-all-read');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.markAllAsRead();
            });
        }
        
        // Clear all notifications
        const clearAllBtn = document.querySelector('.clear-all-notifications');
        if (clearAllBtn) {
            clearAllBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.clearAllNotifications();
            });
        }
        
        // Notification settings
        const settingsBtn = document.querySelector('.notification-settings');
        if (settingsBtn) {
            settingsBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.showSettingsModal();
            });
        }
        
        // Sound toggle
        const soundToggle = document.querySelector('.toggle-notification-sound');
        if (soundToggle) {
            soundToggle.addEventListener('change', (e) => {
                this.saveSetting('sound_enabled', e.target.checked);
            });
        }
        
        // Desktop notifications toggle
        const desktopToggle = document.querySelector('.toggle-desktop-notifications');
        if (desktopToggle) {
            desktopToggle.addEventListener('change', (e) => {
                this.saveSetting('desktop_enabled', e.target.checked);
                
                if (e.target.checked && this.notificationPermission === 'default') {
                    this.requestPermission();
                }
            });
        }
    }
    
    /**
     * Start polling for new notifications
     */
    startPolling() {
        this.pollingTimer = setInterval(() => {
            this.checkNewNotifications();
        }, this.pollingInterval);
        
        // Initial check
        setTimeout(() => this.checkNewNotifications(), 1000);
    }
    
    /**
     * Initialize Server-Sent Events
     */
    initSSE() {
        if (typeof EventSource !== 'undefined') {
            this.eventSource = new EventSource('../api/notifications.php?stream=1');
            
            this.eventSource.onmessage = (event) => {
                const data = JSON.parse(event.data);
                this.handleRealTimeNotification(data);
            };
            
            this.eventSource.onerror = (error) => {
                console.error('SSE Error:', error);
                // Fallback to polling
                if (this.eventSource) {
                    this.eventSource.close();
                    this.eventSource = null;
                }
            };
        }
    }
    
    /**
     * Check for new notifications
     */
    async checkNewNotifications() {
        try {
            const response = await fetch('../api/notifications.php?action=get_unread_count');
            const data = await response.json();
            
            if (data.success && data.unread_count > 0) {
                this.updateBadge(data.unread_count);
                this.fetchLatestNotifications();
                
                // Play sound if enabled
                if (this.getSetting('sound_enabled', true)) {
                    this.playNotificationSound();
                }
                
                // Show desktop notification if enabled and new notifications
                if (this.getSetting('desktop_enabled', true) && 
                    this.notificationPermission === 'granted' &&
                    data.latest_notification) {
                    this.showDesktopNotification(data.latest_notification);
                }
            }
        } catch (error) {
            console.error('Error checking notifications:', error);
        }
    }
    
    /**
     * Fetch latest notifications
     */
    async fetchLatestNotifications() {
        try {
            const response = await fetch('../api/notifications.php?action=get_latest&limit=5');
            const data = await response.json();
            
            if (data.success && data.notifications.length > 0) {
                this.updateNotificationList(data.notifications);
            }
        } catch (error) {
            console.error('Error fetching notifications:', error);
        }
    }
    
    /**
     * Handle real-time notification
     */
    handleRealTimeNotification(notification) {
        // Update badge
        this.updateBadge(notification.unread_count);
        
        // Add to notification list
        this.addNotificationToList(notification);
        
        // Play sound
        if (this.getSetting('sound_enabled', true)) {
            this.playNotificationSound();
        }
        
        // Show desktop notification
        if (this.getSetting('desktop_enabled', true) && 
            this.notificationPermission === 'granted') {
            this.showDesktopNotification(notification);
        }
        
        // Show toast notification
        this.showToastNotification(notification);
    }
    
    /**
     * Update badge count
     */
    updateBadge(count) {
        let badge = document.querySelector('.notification-badge');
        
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'notification-badge';
                const notificationBtn = document.querySelector('.notification-btn');
                if (notificationBtn) {
                    notificationBtn.appendChild(badge);
                }
            }
            badge.textContent = count;
            badge.style.display = 'flex';
        } else if (badge) {
            badge.style.display = 'none';
        }
    }
    
    /**
     * Update notification list
     */
    updateNotificationList(notifications) {
        const notificationList = document.querySelector('.notification-list');
        if (!notificationList) return;
        
        // Clear existing notifications
        notificationList.innerHTML = '';
        
        // Add new notifications
        notifications.forEach(notification => {
            const notificationElement = this.createNotificationElement(notification);
            notificationList.appendChild(notificationElement);
        });
        
        // Update "no notifications" message
        if (notifications.length === 0) {
            notificationList.innerHTML = `
                <div class="notification-item empty">
                    <i class="fas fa-bell-slash"></i>
                    <p>No notifications</p>
                </div>
            `;
        }
    }
    
    /**
     * Add single notification to list
     */
    addNotificationToList(notification) {
        const notificationList = document.querySelector('.notification-list');
        if (!notificationList) return;
        
        // Remove "no notifications" message if present
        const emptyMessage = notificationList.querySelector('.empty');
        if (emptyMessage) {
            emptyMessage.remove();
        }
        
        // Create new notification element
        const notificationElement = this.createNotificationElement(notification);
        
        // Add to top of list
        notificationList.insertBefore(notificationElement, notificationList.firstChild);
        
        // Limit to 10 notifications
        const allNotifications = notificationList.querySelectorAll('.notification-item:not(.empty)');
        if (allNotifications.length > 10) {
            allNotifications[allNotifications.length - 1].remove();
        }
    }
    
    /**
     * Create notification element
     */
    createNotificationElement(notification) {
        const icon = this.getNotificationIcon(notification.type);
        const timeAgo = this.getTimeAgo(notification.created_at);
        const isRead = notification.is_read ? 'read' : 'unread';
        
        const element = document.createElement('div');
        element.className = `notification-item ${isRead}`;
        element.dataset.id = notification.notification_id;
        element.innerHTML = `
            <div class="notification-icon">
                <i class="fas ${icon}"></i>
            </div>
            <div class="notification-content">
                <h6>${this.escapeHtml(notification.title)}</h6>
                <p>${this.escapeHtml(notification.message)}</p>
                <small>${timeAgo}</small>
            </div>
            ${!notification.is_read ? '<span class="notification-dot"></span>' : ''}
        `;
        
        // Add click handler to mark as read
        element.addEventListener('click', () => {
            if (!notification.is_read) {
                this.markAsRead(notification.notification_id);
                element.classList.remove('unread');
                element.classList.add('read');
                element.querySelector('.notification-dot')?.remove();
            }
        });
        
        return element;
    }
    
    /**
     * Get notification icon
     */
    getNotificationIcon(type) {
        switch(type) {
            case 'success': return 'fa-check-circle';
            case 'warning': return 'fa-exclamation-triangle';
            case 'error': return 'fa-times-circle';
            case 'system': return 'fa-cog';
            case 'reminder': return 'fa-clock';
            default: return 'fa-info-circle';
        }
    }
    
    /**
     * Get time ago string
     */
    getTimeAgo(timestamp) {
        const now = new Date();
        const past = new Date(timestamp);
        const diff = now - past;
        
        const minute = 60 * 1000;
        const hour = minute * 60;
        const day = hour * 24;
        const week = day * 7;
        
        if (diff < minute) {
            return 'Just now';
        } else if (diff < hour) {
            const minutes = Math.floor(diff / minute);
            return `${minutes} minute${minutes > 1 ? 's' : ''} ago`;
        } else if (diff < day) {
            const hours = Math.floor(diff / hour);
            return `${hours} hour${hours > 1 ? 's' : ''} ago`;
        } else if (diff < week) {
            const days = Math.floor(diff / day);
            return `${days} day${days > 1 ? 's' : ''} ago`;
        } else {
            return past.toLocaleDateString();
        }
    }
    
    /**
     * Mark notification as read
     */
    async markAsRead(notificationId) {
        try {
            await fetch('../api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_as_read',
                    notification_id: notificationId
                })
            });
            
            // Update badge
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                const currentCount = parseInt(badge.textContent);
                if (currentCount > 1) {
                    badge.textContent = currentCount - 1;
                } else {
                    badge.style.display = 'none';
                }
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }
    
    /**
     * Mark all notifications as read
     */
    async markAllAsRead() {
        try {
            const response = await fetch('../api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'mark_all_read'
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update UI
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.classList.remove('unread');
                    item.classList.add('read');
                    item.querySelector('.notification-dot')?.remove();
                });
                
                // Update badge
                this.updateBadge(0);
                
                // Show success message
                this.showToast('All notifications marked as read', 'success');
            }
        } catch (error) {
            console.error('Error marking all notifications as read:', error);
            this.showToast('Failed to mark all as read', 'error');
        }
    }
    
    /**
     * Clear all notifications
     */
    async clearAllNotifications() {
        if (!confirm('Are you sure you want to clear all notifications? This action cannot be undone.')) {
            return;
        }
        
        try {
            const response = await fetch('../api/notifications.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'clear_all'
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update UI
                const notificationList = document.querySelector('.notification-list');
                if (notificationList) {
                    notificationList.innerHTML = `
                        <div class="notification-item empty">
                            <i class="fas fa-bell-slash"></i>
                            <p>No notifications</p>
                        </div>
                    `;
                }
                
                // Update badge
                this.updateBadge(0);
                
                // Show success message
                this.showToast('All notifications cleared', 'success');
            }
        } catch (error) {
            console.error('Error clearing notifications:', error);
            this.showToast('Failed to clear notifications', 'error');
        }
    }
    
    /**
     * Play notification sound
     */
    playNotificationSound() {
        if (this.getSetting('sound_enabled', true)) {
            this.notificationSound.currentTime = 0;
            this.notificationSound.play().catch(e => {
                console.log('Audio play failed:', e);
            });
        }
    }
    
    /**
     * Show desktop notification
     */
    showDesktopNotification(notification) {
        if (this.notificationPermission === 'granted' && this.getSetting('desktop_enabled', true)) {
            const notificationOptions = {
                body: notification.message,
                icon: '../assets/images/logo.png',
                tag: notification.notification_id,
                data: {
                    url: notification.related_url || window.location.href
                }
            };
            
            const desktopNotification = new Notification(notification.title, notificationOptions);
            
            desktopNotification.onclick = () => {
                window.focus();
                if (notification.related_url) {
                    window.location.href = notification.related_url;
                }
                desktopNotification.close();
            };
            
            // Auto close after 10 seconds
            setTimeout(() => {
                desktopNotification.close();
            }, 10000);
        }
    }
    
    /**
     * Show toast notification
     */
    showToastNotification(notification) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="fas ${this.getNotificationIcon(notification.type)}"></i>
            </div>
            <div class="toast-content">
                <h6>${this.escapeHtml(notification.title)}</h6>
                <p>${this.escapeHtml(notification.message)}</p>
            </div>
            <button class="toast-close">&times;</button>
        `;
        
        // Add styles
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.background = 'white';
        toast.style.borderRadius = '8px';
        toast.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
        toast.style.zIndex = '9999';
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.gap = '15px';
        toast.style.padding = '15px';
        toast.style.minWidth = '300px';
        toast.style.maxWidth = '400px';
        toast.style.animation = 'slideInRight 0.3s ease';
        toast.style.borderLeft = `4px solid ${this.getNotificationColor(notification.type)}`;
        
        // Close button
        const closeBtn = toast.querySelector('.toast-close');
        closeBtn.addEventListener('click', () => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        });
        
        // Click to go to related page
        toast.addEventListener('click', () => {
            if (notification.related_url) {
                window.location.href = notification.related_url;
            }
        });
        
        // Add to DOM
        document.body.appendChild(toast);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }
    
    /**
     * Get notification color
     */
    getNotificationColor(type) {
        switch(type) {
            case 'success': return '#27ae60';
            case 'warning': return '#f39c12';
            case 'error': return '#e74c3c';
            case 'system': return '#2c3e50';
            case 'reminder': return '#9b59b6';
            default: return '#3498db';
        }
    }
    
    /**
     * Show settings modal
     */
    showSettingsModal() {
        const modal = document.createElement('div');
        modal.className = 'notification-settings-modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h5>Notification Settings</h5>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="setting-item">
                        <label>
                            <input type="checkbox" class="toggle-notification-sound" 
                                   ${this.getSetting('sound_enabled', true) ? 'checked' : ''}>
                            <span>Play notification sound</span>
                        </label>
                    </div>
                    <div class="setting-item">
                        <label>
                            <input type="checkbox" class="toggle-desktop-notifications"
                                   ${this.getSetting('desktop_enabled', true) ? 'checked' : ''}>
                            <span>Show desktop notifications</span>
                        </label>
                        <small class="text-muted">Requires browser permission</small>
                    </div>
                    <div class="setting-item">
                        <label>
                            <input type="checkbox" class="toggle-email-notifications"
                                   ${this.getSetting('email_enabled', false) ? 'checked' : ''}>
                            <span>Email notifications</span>
                        </label>
                    </div>
                    <div class="setting-item">
                        <label>Notification Frequency</label>
                        <select class="notification-frequency">
                            <option value="realtime" ${this.getSetting('frequency', 'realtime') === 'realtime' ? 'selected' : ''}>
                                Real-time
                            </option>
                            <option value="hourly" ${this.getSetting('frequency', 'realtime') === 'hourly' ? 'selected' : ''}>
                                Hourly digest
                            </option>
                            <option value="daily" ${this.getSetting('frequency', 'realtime') === 'daily' ? 'selected' : ''}>
                                Daily digest
                            </option>
                        </select>
                    </div>
                    <div class="setting-item">
                        <label>Notification Types</label>
                        <div class="notification-types">
                            <label>
                                <input type="checkbox" class="notification-type" value="system"
                                       ${this.getSetting('types_system', true) ? 'checked' : ''}>
                                <span>System notifications</span>
                            </label>
                            <label>
                                <input type="checkbox" class="notification-type" value="reminder"
                                       ${this.getSetting('types_reminder', true) ? 'checked' : ''}>
                                <span>Reminders</span>
                            </label>
                            <label>
                                <input type="checkbox" class="notification-type" value="updates"
                                       ${this.getSetting('types_updates', true) ? 'checked' : ''}>
                                <span>Updates</span>
                            </label>
                            <label>
                                <input type="checkbox" class="notification-type" value="messages"
                                       ${this.getSetting('types_messages', true) ? 'checked' : ''}>
                                <span>Messages</span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-close">Close</button>
                    <button class="btn btn-primary btn-save">Save Changes</button>
                </div>
            </div>
        `;
        
        // Add styles
        modal.style.position = 'fixed';
        modal.style.top = '0';
        modal.style.left = '0';
        modal.style.width = '100%';
        modal.style.height = '100%';
        modal.style.background = 'rgba(0,0,0,0.5)';
        modal.style.display = 'flex';
        modal.style.alignItems = 'center';
        modal.style.justifyContent = 'center';
        modal.style.zIndex = '99999';
        
        const content = modal.querySelector('.modal-content');
        content.style.background = 'white';
        content.style.borderRadius = '10px';
        content.style.maxWidth = '500px';
        content.style.width = '90%';
        content.style.maxHeight = '80vh';
        content.style.overflow = 'auto';
        
        // Add event listeners
        modal.querySelector('.modal-close').addEventListener('click', () => modal.remove());
        modal.querySelector('.btn-close').addEventListener('click', () => modal.remove());
        
        modal.querySelector('.btn-save').addEventListener('click', () => {
            this.saveNotificationSettings(modal);
            modal.remove();
        });
        
        // Close when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
        
        // Add to DOM
        document.body.appendChild(modal);
    }
    
    /**
     * Save notification settings
     */
    saveNotificationSettings(modal) {
        const settings = {
            sound_enabled: modal.querySelector('.toggle-notification-sound').checked,
            desktop_enabled: modal.querySelector('.toggle-desktop-notifications').checked,
            email_enabled: modal.querySelector('.toggle-email-notifications').checked,
            frequency: modal.querySelector('.notification-frequency').value,
            types_system: modal.querySelector('.notification-type[value="system"]').checked,
            types_reminder: modal.querySelector('.notification-type[value="reminder"]').checked,
            types_updates: modal.querySelector('.notification-type[value="updates"]').checked,
            types_messages: modal.querySelector('.notification-type[value="messages"]').checked
        };
        
        // Save to localStorage
        localStorage.setItem('notification_settings', JSON.stringify(settings));
        
        // Save to server
        fetch('../api/notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'save_settings',
                settings: settings
            })
        });
        
        this.showToast('Notification settings saved', 'success');
    }
    
    /**
     * Load notification settings
     */
    loadNotificationSettings() {
        const savedSettings = localStorage.getItem('notification_settings');
        if (savedSettings) {
            this.settings = JSON.parse(savedSettings);
        } else {
            // Default settings
            this.settings = {
                sound_enabled: true,
                desktop_enabled: true,
                email_enabled: false,
                frequency: 'realtime',
                types_system: true,
                types_reminder: true,
                types_updates: true,
                types_messages: true
            };
        }
    }
    
    /**
     * Get setting value
     */
    getSetting(key, defaultValue) {
        return this.settings?.[key] ?? defaultValue;
    }
    
    /**
     * Save setting
     */
    saveSetting(key, value) {
        if (!this.settings) {
            this.settings = {};
        }
        this.settings[key] = value;
        localStorage.setItem('notification_settings', JSON.stringify(this.settings));
    }
    
    /**
     * Show toast message
     */
    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.position = 'fixed';
        toast.style.bottom = '20px';
        toast.style.right = '20px';
        toast.style.background = this.getNotificationColor(type);
        toast.style.color = 'white';
        toast.style.padding = '10px 15px';
        toast.style.borderRadius = '4px';
        toast.style.zIndex = '9999';
        toast.style.animation = 'fadeInOut 3s ease';
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
    
    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    /**
     * Cleanup
     */
    destroy() {
        if (this.pollingTimer) {
            clearInterval(this.pollingTimer);
        }
        
        if (this.eventSource) {
            this.eventSource.close();
        }
    }
}

// Initialize Notification Manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.notificationManager = new NotificationManager();
});

// Export for use in other files
window.NotificationManager = NotificationManager;