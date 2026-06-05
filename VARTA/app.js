// VARTA Global JavaScript Application

const VARTA = {
    // API Base URL
    API_BASE: 'backend/api',
    
    // Current User
    currentUser: null,
    
    // Initialize App
    init: async function() {
        this.checkAuth();
        this.setupEventListeners();
        this.loadSettings();
        this.registerServiceWorker();
        this.setupOfflineDetection();
    },
    
    // Check Authentication
    checkAuth: function() {
        const token = this.getToken();
        if (token && window.location.pathname.includes('login.html') || 
            window.location.pathname.includes('register.html')) {
            this.validateToken(token);
        }
    },
    
    // Get Token
    getToken: function() {
        return localStorage.getItem('varta_token');
    },
    
    // Get User
    getUser: function() {
        const user = localStorage.getItem('varta_user');
        return user ? JSON.parse(user) : null;
    },
    
    // Validate Token
    validateToken: async function(token) {
        try {
            const response = await fetch(`${this.API_BASE}/auth/check-token.php`, {
                headers: { 'Authorization': `Bearer ${token}` }
            });
            const data = await response.json();
            if (data.success) {
                this.currentUser = data.user;
                localStorage.setItem('varta_user', JSON.stringify(data.user));
                if (window.location.pathname.includes('login.html') || 
                    window.location.pathname.includes('register.html') ||
                    window.location.pathname === '/' ||
                    window.location.pathname === '/index.html') {
                    window.location.href = 'home.html';
                }
            } else if (!window.location.pathname.includes('login.html') &&
                       !window.location.pathname.includes('register.html') &&
                       !window.location.pathname.includes('create-password.html') &&
                       !window.location.pathname.includes('forgot-password.html')) {
                this.logout();
            }
        } catch (error) {
            console.error('Token validation error:', error);
        }
    },
    
    // Logout
    logout: async function() {
        const token = this.getToken();
        if (token) {
            await fetch(`${this.API_BASE}/auth/logout.php`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${token}` }
            });
        }
        localStorage.clear();
        window.location.href = 'login.html';
    },
    
    // Show Toast Message
    showToast: function(message, type = 'success') {
        const existingToast = document.querySelector('.toast');
        if (existingToast) existingToast.remove();
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    },
    
    // Format Time
    formatTime: function(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diff = Math.floor((now - date) / 1000);
        
        if (diff < 60) return 'Just now';
        if (diff < 3600) return `${Math.floor(diff / 60)}m ago`;
        if (diff < 86400) return `${Math.floor(diff / 3600)}h ago`;
        if (diff < 604800) return `${Math.floor(diff / 86400)}d ago`;
        
        return date.toLocaleDateString();
    },
    
    // Escape HTML
    escapeHtml: function(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },
    
    // Load Settings
    loadSettings: function() {
        // Dark Mode
        const darkMode = localStorage.getItem('varta_dark_mode') === 'true';
        if (darkMode) {
            document.body.classList.add('dark-mode');
        }
        
        // Language
        const language = localStorage.getItem('varta_language');
        if (language) {
            console.log('Language set to:', language);
        }
    },
    
    // Register Service Worker
    registerServiceWorker: function() {
        if ('serviceWorker' in navigator && window.location.protocol === 'https:' || window.location.hostname === 'localhost') {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/service-worker.js')
                    .then(registration => {
                        console.log('ServiceWorker registered:', registration.scope);
                    })
                    .catch(error => {
                        console.log('ServiceWorker registration failed:', error);
                    });
            });
        }
    },
    
    // Setup Offline Detection
    setupOfflineDetection: function() {
        window.addEventListener('online', () => {
            this.showToast('Back online!', 'success');
            setTimeout(() => window.location.reload(), 1500);
        });
        
        window.addEventListener('offline', () => {
            this.showToast('You are offline', 'error');
        });
    },
    
    // Setup Event Listeners
    setupEventListeners: function() {
        // Prevent right click on admin pages
        if (window.location.pathname.includes('admin.html')) {
            document.addEventListener('contextmenu', (e) => e.preventDefault());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'F12' || 
                    (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J' || e.key === 'C')) ||
                    (e.ctrlKey && e.key === 'U')) {
                    e.preventDefault();
                    this.showToast('Developer Tools Disabled', 'error');
                }
            });
        }
    },
    
    // API Request Helper
    apiRequest: async function(endpoint, method = 'GET', data = null) {
        const token = this.getToken();
        const headers = {
            'Content-Type': 'application/json'
        };
        
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        
        const options = {
            method: method,
            headers: headers
        };
        
        if (data) {
            options.body = JSON.stringify(data);
        }
        
        try {
            const response = await fetch(`${this.API_BASE}/${endpoint}`, options);
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            this.showToast('Network error', 'error');
            return { success: false, message: 'Network error' };
        }
    },
    
    // Create Room
    createRoom: async function(roomName, roomId) {
        return this.apiRequest('chat/create-room.php', 'POST', { room_name: roomName, room_id: roomId });
    },
    
    // Join Room
    joinRoom: async function(roomId) {
        return this.apiRequest('chat/join-room.php', 'POST', { room_id: roomId });
    },
    
    // Get Rooms
    getRooms: async function() {
        return this.apiRequest('chat/get-rooms.php');
    },
    
    // Send Message
    sendMessage: async function(roomId, message, replyTo = null) {
        return this.apiRequest('chat/chat.php', 'POST', {
            action: 'send',
            room_id: roomId,
            message: message,
            reply_to: replyTo
        });
    },
    
    // Get Messages
    getMessages: async function(roomId) {
        return this.apiRequest(`chat/chat.php?room_id=${roomId}&action=get`);
    },
    
    // Delete Message
    deleteMessage: async function(messageId, roomId) {
        return this.apiRequest('chat/chat.php', 'POST', {
            action: 'delete',
            message_id: messageId,
            room_id: roomId
        });
    },
    
    // Edit Message
    editMessage: async function(messageId, message) {
        return this.apiRequest('chat/chat.php', 'POST', {
            action: 'edit',
            message_id: messageId,
            message: message
        });
    },
    
    // Get User Profile
    getProfile: async function() {
        return this.apiRequest('user/profile.php');
    },
    
    // Update Profile
    updateProfile: async function(data) {
        return this.apiRequest('user/update-profile.php', 'POST', data);
    },
    
    // Request Verification
    requestVerification: async function() {
        return this.apiRequest('user/request-verification.php', 'POST');
    },
    
    // Change Password
    changePassword: async function(oldPassword, newPassword) {
        return this.apiRequest('user/change-password.php', 'POST', {
            old_password: oldPassword,
            new_password: newPassword
        });
    },
    
    // Report User
    reportUser: async function(reportedUser, reason, roomId) {
        return this.apiRequest('user/report.php', 'POST', {
            reported_user: reportedUser,
            reason: reason,
            room_id: roomId
        });
    },
    
    // Get Stories
    getStories: async function() {
        return this.apiRequest('stories/stories.php');
    },
    
    // Add Story
    addStory: async function(content, type = 'text') {
        return this.apiRequest('stories/stories.php', 'POST', {
            action: 'add',
            content: content,
            type: type
        });
    },
    
    // Get Calls
    getCalls: async function() {
        return this.apiRequest('calls/calls.php');
    },
    
    // Make Call
    makeCall: async function(withUser, callType, roomId = null) {
        return this.apiRequest('calls/calls.php', 'POST', {
            action: 'start',
            with_user: withUser,
            call_type: callType,
            room_id: roomId
        });
    }
};

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    VARTA.init();
});

// Export for use in other files
window.VARTA = VARTA;