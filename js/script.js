// Rashtriya Sahayata - Main JavaScript
// National Help Platform with Indian Flag Theme

// ==================== SESSION MANAGEMENT ====================

class SessionManager {
    static setUser(userData) {
        localStorage.setItem('currentUser', JSON.stringify(userData));
    }
    
    static getUser() {
        const user = localStorage.getItem('currentUser');
        return user ? JSON.parse(user) : null;
    }
    
    static isLoggedIn() {
        return localStorage.getItem('currentUser') !== null;
    }
    
    static logout() {
        localStorage.removeItem('currentUser');
        window.location.href = '../index.html';
    }
    
    static getUserType() {
        const user = this.getUser();
        return user ? user.type : null;
    }
    
    static redirectToDashboard() {
        const user = this.getUser();
        if (!user) {
            window.location.href = '../login.html';
            return;
        }
        
        const basePath = window.location.pathname.includes('/dashboards/') ? '' : '../';
        
        if (user.type === 'donor') {
            window.location.href = basePath + 'dashboards/donor-dashboard.html';
        } else if (user.type === 'user') {
            window.location.href = basePath + 'dashboards/user-dashboard.html';
        } else if (user.type === 'admin') {
            window.location.href = basePath + 'dashboards/admin-dashboard.html';
        }
    }
}

// ==================== DONATION FUNCTIONS ====================

function processDonation(donationData) {
    let donations = JSON.parse(localStorage.getItem('donations') || '[]');
    donationData.id = Date.now();
    donationData.date = new Date().toISOString();
    donations.push(donationData);
    localStorage.setItem('donations', JSON.stringify(donations));
    return true;
}

function getUserDonations(userId) {
    let donations = JSON.parse(localStorage.getItem('donations') || '[]');
    return donations.filter(d => d.donorId == userId);
}

function getAllDonations() {
    return JSON.parse(localStorage.getItem('donations') || '[]');
}

function getDonationsByRequest(requestId) {
    let donations = JSON.parse(localStorage.getItem('donations') || '[]');
    return donations.filter(d => d.requestId == requestId);
}

// ==================== REQUEST FUNCTIONS ====================

function createRequest(requestData) {
    let requests = JSON.parse(localStorage.getItem('requests') || '[]');
    requestData.id = Date.now();
    requestData.date = new Date().toISOString().split('T')[0];
    requestData.status = 'active';
    requestData.raised = 0;
    requests.push(requestData);
    localStorage.setItem('requests', JSON.stringify(requests));
    return true;
}

function getUserRequests(userId) {
    let requests = JSON.parse(localStorage.getItem('requests') || '[]');
    return requests.filter(r => r.userId == userId);
}

function getAllRequests() {
    return JSON.parse(localStorage.getItem('requests') || '[]');
}

function getActiveRequests() {
    let requests = JSON.parse(localStorage.getItem('requests') || '[]');
    return requests.filter(r => r.status === 'active');
}

function getPendingRequests() {
    let requests = JSON.parse(localStorage.getItem('requests') || '[]');
    return requests.filter(r => r.status === 'pending');
}

function updateRequestStatus(requestId, status) {
    let requests = JSON.parse(localStorage.getItem('requests') || '[]');
    const index = requests.findIndex(r => r.id == requestId);
    if (index !== -1) {
        requests[index].status = status;
        localStorage.setItem('requests', JSON.stringify(requests));
        return true;
    }
    return false;
}

function updateRequestRaised(requestId, amount) {
    let requests = JSON.parse(localStorage.getItem('requests') || '[]');
    const index = requests.findIndex(r => r.id == requestId);
    if (index !== -1) {
        requests[index].raised = (requests[index].raised || 0) + amount;
        localStorage.setItem('requests', JSON.stringify(requests));
        return true;
    }
    return false;
}

function deleteRequest(requestId) {
    let requests = JSON.parse(localStorage.getItem('requests') || '[]');
    requests = requests.filter(r => r.id != requestId);
    localStorage.setItem('requests', JSON.stringify(requests));
    return true;
}

// ==================== USER MANAGEMENT ====================

function getAllUsers() {
    return JSON.parse(localStorage.getItem('users') || '[]');
}

function getDonors() {
    let users = JSON.parse(localStorage.getItem('users') || '[]');
    return users.filter(u => u.type === 'donor');
}

function getBeneficiaries() {
    let users = JSON.parse(localStorage.getItem('users') || '[]');
    return users.filter(u => u.type === 'user');
}

function getUserById(userId) {
    let users = JSON.parse(localStorage.getItem('users') || '[]');
    return users.find(u => u.id == userId);
}

function updateUserStatus(userId, isActive) {
    let users = JSON.parse(localStorage.getItem('users') || '[]');
    const index = users.findIndex(u => u.id == userId);
    if (index !== -1) {
        users[index].isActive = isActive;
        localStorage.setItem('users', JSON.stringify(users));
        return true;
    }
    return false;
}

function updateUser(userData) {
    let users = JSON.parse(localStorage.getItem('users') || '[]');
    const index = users.findIndex(u => u.id == userData.id);
    if (index !== -1) {
        users[index] = userData;
        localStorage.setItem('users', JSON.stringify(users));
        return true;
    }
    return false;
}

function deleteUser(userId) {
    let users = JSON.parse(localStorage.getItem('users') || '[]');
    users = users.filter(u => u.id != userId);
    localStorage.setItem('users', JSON.stringify(users));
    return true;
}

// ==================== STATISTICS FUNCTIONS ====================

function getTotalDonations() {
    let donations = JSON.parse(localStorage.getItem('donations') || '[]');
    return donations.reduce((sum, d) => sum + d.amount, 0);
}

function getDonorTotal(userId) {
    let donations = getUserDonations(userId);
    return donations.reduce((sum, d) => sum + d.amount, 0);
}

function getUserTotalRaised(userId) {
    let requests = getUserRequests(userId);
    return requests.reduce((sum, r) => sum + (r.raised || 0), 0);
}

// ==================== INITIALIZE DEMO DATA ====================

function initDemoData() {
    // Initialize Users
    if (!localStorage.getItem('users')) {
        const demoUsers = [
            { id: 1, name: "Rajesh Kumar", email: "donor@test.com", password: "123456", type: "donor", isActive: true, phone: "9876543210", city: "Mumbai", joinDate: "2026-01-15" },
            { id: 2, name: "Priya Sharma", email: "user@test.com", password: "123456", type: "user", isActive: true, phone: "9876543211", city: "Delhi", joinDate: "2026-02-20" },
            { id: 3, name: "Amit Patel", email: "admin@test.com", password: "123456", type: "admin", isActive: true, phone: "9876543212", city: "Ahmedabad", joinDate: "2026-01-01" },
            { id: 4, name: "Sneha Reddy", email: "sneha@test.com", password: "123456", type: "donor", isActive: true, phone: "9876543213", city: "Hyderabad", joinDate: "2026-03-10" },
            { id: 5, name: "Vikram Singh", email: "vikram@test.com", password: "123456", type: "user", isActive: true, phone: "9876543214", city: "Jaipur", joinDate: "2026-03-25" }
        ];
        localStorage.setItem('users', JSON.stringify(demoUsers));
    }
    
    // Initialize Requests
    if (!localStorage.getItem('requests')) {
        const demoRequests = [
            { 
                id: 1001, 
                userId: 2, 
                title: "Medical Emergency - Heart Surgery", 
                description: "My father needs urgent heart surgery. Total cost is ₹5,00,000. Any help is greatly appreciated.", 
                amount: 500000, 
                raised: 125000, 
                status: "active", 
                date: "2026-04-01", 
                category: "medical",
                image: null
            },
            { 
                id: 1002, 
                userId: 2, 
                title: "Education Support - Engineering College Fees", 
                description: "I have secured admission in engineering but cannot afford the fees. Need support for my education.", 
                amount: 250000, 
                raised: 45000, 
                status: "active", 
                date: "2026-04-10", 
                category: "education",
                image: null
            },
            { 
                id: 1003, 
                userId: 5, 
                title: "Flood Relief - Family Displaced", 
                description: "Our village was affected by floods. Need support for rebuilding our home.", 
                amount: 200000, 
                raised: 0, 
                status: "active", 
                date: "2026-04-15", 
                category: "disaster",
                image: null
            },
            { 
                id: 1004, 
                userId: 5, 
                title: "Cancer Treatment for Child", 
                description: "My 8-year-old daughter has been diagnosed with leukemia. Need funds for her treatment.", 
                amount: 800000, 
                raised: 200000, 
                status: "active", 
                date: "2026-04-05", 
                category: "medical",
                image: null
            }
        ];
        localStorage.setItem('requests', JSON.stringify(demoRequests));
    }
    
    // Initialize Donations
    if (!localStorage.getItem('donations')) {
        const demoDonations = [
            { id: 2001, donorId: 1, requestId: 1001, amount: 25000, date: "2026-04-05T10:30:00Z", message: "Get well soon! Praying for your father's recovery." },
            { id: 2002, donorId: 1, requestId: 1002, amount: 15000, date: "2026-04-12T14:45:00Z", message: "Best wishes for your studies! God bless." },
            { id: 2003, donorId: 4, requestId: 1001, amount: 50000, date: "2026-04-08T09:20:00Z", message: "Stay strong! Help is on the way." },
            { id: 2004, donorId: 4, requestId: 1004, amount: 100000, date: "2026-04-10T16:30:00Z", message: "Praying for the little one's speedy recovery." },
            { id: 2005, donorId: 1, requestId: 1004, amount: 50000, date: "2026-04-15T11:00:00Z", message: "God bless the child!" }
        ];
        localStorage.setItem('donations', JSON.stringify(demoDonations));
    }
}

// ==================== UI HELPER FUNCTIONS ====================

function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = message;
    alertDiv.style.position = 'fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 3000);
}

function formatCurrency(amount) {
    return '₹' + amount.toLocaleString('en-IN');
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-IN');
}

function getCategoryIcon(category) {
    const icons = {
        medical: '🏥',
        education: '📚',
        disaster: '🌊',
        other: '🤝'
    };
    return icons[category] || '🤝';
}

function getCategoryName(category) {
    const names = {
        medical: 'Medical Emergency',
        education: 'Education Support',
        disaster: 'Disaster Relief',
        other: 'Other Causes'
    };
    return names[category] || 'Other';
}

// ==================== PAGE INITIALIZATION ====================

// Check authentication for protected pages
function checkAuth() {
    const publicPages = ['index.html', 'login.html', 'register.html'];
    const currentPage = window.location.pathname.split('/').pop();
    
    if (!publicPages.includes(currentPage) && !SessionManager.isLoggedIn()) {
        window.location.href = '../login.html';
        return false;
    }
    return true;
}

// Update user info in sidebar
function updateUserInfo() {
    const user = SessionManager.getUser();
    if (user) {
        const userNameElements = document.querySelectorAll('#userName');
        const userEmailElements = document.querySelectorAll('#userEmail');
        
        userNameElements.forEach(el => {
            if (el) el.innerText = user.name;
        });
        userEmailElements.forEach(el => {
            if (el) el.innerText = user.email;
        });
    }
}

// ==================== EVENT HANDLERS ====================

// Login Handler
function handleLogin(email, password) {
    const users = getAllUsers();
    const user = users.find(u => u.email === email && u.password === password);
    
    if (user) {
        if (!user.isActive) {
            showAlert('Your account has been disabled. Contact admin.', 'error');
            return false;
        }
        SessionManager.setUser(user);
        showAlert(`Welcome back, ${user.name}! 🇮🇳`, 'success');
        
        // Redirect based on user type
        setTimeout(() => {
            if (user.type === 'donor') {
                window.location.href = 'dashboards/donor-dashboard.html';
            } else if (user.type === 'user') {
                window.location.href = 'dashboards/user-dashboard.html';
            } else if (user.type === 'admin') {
                window.location.href = 'dashboards/admin-dashboard.html';
            }
        }, 500);
        return true;
    } else {
        showAlert('Invalid email or password!', 'error');
        return false;
    }
}

// Register Handler
function handleRegister(userData) {
    const users = getAllUsers();
    const existingUser = users.find(u => u.email === userData.email);
    
    if (existingUser) {
        showAlert('Email already registered!', 'error');
        return false;
    }
    
    userData.id = Date.now();
    userData.isActive = true;
    userData.joinDate = new Date().toISOString().split('T')[0];
    users.push(userData);
    localStorage.setItem('users', JSON.stringify(users));
    SessionManager.setUser(userData);
    showAlert('Registration successful! Welcome to Rashtriya Sahayata! 🇮🇳', 'success');
    
    setTimeout(() => {
        if (userData.type === 'donor') {
            window.location.href = 'dashboards/donor-dashboard.html';
        } else {
            window.location.href = 'dashboards/user-dashboard.html';
        }
    }, 500);
    return true;
}

// Donation Handler
function handleDonation(donationData) {
    const user = SessionManager.getUser();
    if (!user) {
        showAlert('Please login to donate', 'error');
        return false;
    }
    
    donationData.donorId = user.id;
    donationData.id = Date.now();
    donationData.date = new Date().toISOString();
    
    processDonation(donationData);
    updateRequestRaised(donationData.requestId, donationData.amount);
    showAlert(`Thank you for your generous donation of ${formatCurrency(donationData.amount)}! 🙏`, 'success');
    return true;
}

// ==================== GLOBAL FUNCTIONS FOR HTML ====================

window.toggleUserStatus = function(userId) {
    const users = getAllUsers();
    const user = users.find(u => u.id == userId);
    if (user) {
        updateUserStatus(userId, !user.isActive);
        showAlert(`${user.name} has been ${!user.isActive ? 'disabled' : 'enabled'}`, 'success');
        setTimeout(() => window.location.reload(), 1000);
    }
};

window.updateRequestStatus = function(requestId, status) {
    updateRequestStatus(requestId, status);
    showAlert(`Request status updated to ${status}`, 'success');
    setTimeout(() => window.location.reload(), 1000);
};

window.deleteUserAccount = function(userId) {
    if (confirm('Are you sure you want to delete this user?')) {
        deleteUser(userId);
        showAlert('User deleted successfully', 'success');
        setTimeout(() => window.location.reload(), 1000);
    }
};

// ==================== PAGE-SPECIFIC INITIALIZATION ====================

document.addEventListener('DOMContentLoaded', function() {
    initDemoData();
    checkAuth();
    updateUserInfo();
    
    // ===== LOGIN PAGE =====
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            handleLogin(email, password);
        });
    }
    
    // ===== REGISTER PAGE =====
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const userData = {
                name: document.getElementById('fullName').value,
                email: document.getElementById('email').value,
                phone: document.getElementById('phone').value,
                password: document.getElementById('password').value,
                type: document.getElementById('userType').value,
                city: document.getElementById('city') ? document.getElementById('city').value : '',
            };
            handleRegister(userData);
        });
    }
    
    // ===== DONOR DASHBOARD =====
    if (window.location.pathname.includes('donor-dashboard.html')) {
        const user = SessionManager.getUser();
        if (user) {
            const donations = getUserDonations(user.id);
            const totalDonated = donations.reduce((sum, d) => sum + d.amount, 0);
            const uniqueRequests = [...new Set(donations.map(d => d.requestId))];
            
            document.getElementById('totalDonated').innerText = formatCurrency(totalDonated);
            document.getElementById('donationCount').innerText = donations.length;
            document.getElementById('livesImpacted').innerText = uniqueRequests.length;
        }
    }
    
    // ===== USER DASHBOARD =====
    if (window.location.pathname.includes('user-dashboard.html')) {
        const user = SessionManager.getUser();
        if (user) {
            const requests = getUserRequests(user.id);
            const activeRequests = requests.filter(r => r.status === 'active');
            const totalRaised = requests.reduce((sum, r) => sum + (r.raised || 0), 0);
            const completedRequests = requests.filter(r => r.status === 'completed');
            
            document.getElementById('activeRequests').innerText = activeRequests.length;
            document.getElementById('totalRaised').innerText = formatCurrency(totalRaised);
            document.getElementById('completedRequests').innerText = completedRequests.length;
        }
    }
    
    // ===== ADMIN DASHBOARD =====
    if (window.location.pathname.includes('admin-dashboard.html')) {
        const users = getAllUsers();
        const donors = users.filter(u => u.type === 'donor');
        const beneficiaries = users.filter(u => u.type === 'user');
        const requests = getAllRequests();
        const donations = getAllDonations();
        const totalAmount = donations.reduce((sum, d) => sum + d.amount, 0);
        
        document.getElementById('totalUsers').innerText = users.length;
        document.getElementById('totalDonors').innerText = donors.length;
        document.getElementById('totalRequests').innerText = requests.length;
        document.getElementById('totalDonations').innerText = formatCurrency(totalAmount);
        
        const pendingRequests = requests.filter(r => r.status === 'pending').length;
        if (document.getElementById('pendingRequestsCount')) {
            document.getElementById('pendingRequestsCount').innerHTML = `${pendingRequests} requests pending review`;
        }
        
        // Chart initialization (if chart.js is available)
        if (typeof Chart !== 'undefined') {
            const ctx = document.getElementById('donationsChart');
            if (ctx) {
                const categories = {
                    medical: 0,
                    education: 0,
                    disaster: 0,
                    other: 0
                };
                requests.forEach(req => {
                    const donationsForReq = donations.filter(d => d.requestId == req.id);
                    const totalForReq = donationsForReq.reduce((sum, d) => sum + d.amount, 0);
                    categories[req.category] += totalForReq;
                });
                
                new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: ['Medical', 'Education', 'Disaster', 'Other'],
                        datasets: [{
                            data: [categories.medical, categories.education, categories.disaster, categories.other],
                            backgroundColor: ['#FF9933', '#FFFFFF', '#138808', '#000080']
                        }]
                    }
                });
            }
        }
    }
    
    // ===== CREATE REQUEST PAGE =====
    const helpRequestForm = document.getElementById('helpRequestForm');
    if (helpRequestForm) {
        helpRequestForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const user = SessionManager.getUser();
            const requestData = {
                userId: user.id,
                title: document.getElementById('title').value,
                category: document.getElementById('category').value,
                description: document.getElementById('description').value,
                amount: parseInt(document.getElementById('amount').value),
            };
            createRequest(requestData);
            showAlert('Help request created successfully! Your request will be reviewed soon.', 'success');
            setTimeout(() => {
                window.location.href = 'my-requests.html';
            }, 1000);
        });
    }
    
    // ===== MY REQUESTS PAGE =====
    if (window.location.pathname.includes('my-requests.html')) {
        const user = SessionManager.getUser();
        const requests = getUserRequests(user.id);
        const tbody = document.getElementById('myRequestsList');
        if (tbody) {
            tbody.innerHTML = '';
            if (requests.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center">No requests found. Create your first request!</td></tr>';
            } else {
                requests.forEach(req => {
                    const row = tbody.insertRow();
                    const progress = ((req.raised || 0) / req.amount * 100).toFixed(1);
                    row.innerHTML = `
                        <td>${formatDate(req.date)}</td>
                        <td>${req.title}</td>
                        <td>${getCategoryName(req.category)}</td>
                        <td>${formatCurrency(req.amount)}</td>
                        <td>${formatCurrency(req.raised || 0)}</td>
                        <td width="150">
                            <div style="background:#ddd; border-radius:10px; overflow:hidden;">
                                <div style="background:${progress > 70 ? '#138808' : '#FF9933'}; width:${progress}%; padding:5px; text-align:center; color:white; font-size:12px;">
                                    ${progress}%
                                </div>
                            </div>
                        </td>
                        <td><span style="color: ${req.status === 'active' ? '#138808' : '#FF9933'}; font-weight:bold;">${req.status.toUpperCase()}</span></td>
                    `;
                });
            }
        }
    }
    
    // ===== FUND NEEDS PAGE =====
    if (window.location.pathname.includes('fund-needs.html')) {
        const requests = getActiveRequests();
        const container = document.getElementById('requestsList');
        if (container) {
            container.innerHTML = '';
            if (requests.length === 0) {
                container.innerHTML = '<div style="text-align:center; padding:50px;">No active requests at the moment. Check back soon!</div>';
            } else {
                requests.forEach(req => {
                    const user = getUserById(req.userId);
                    const progress = ((req.raised || 0) / req.amount * 100).toFixed(1);
                    const card = document.createElement('div');
                    card.className = 'card';
                    card.innerHTML = `
                        <div class="card-icon">${getCategoryIcon(req.category)}</div>
                        <h3>${req.title}</h3>
                        <p>${req.description.substring(0, 120)}${req.description.length > 120 ? '...' : ''}</p>
                        <p><strong>Need:</strong> ${formatCurrency(req.amount)}</p>
                        <p><strong>Raised:</strong> ${formatCurrency(req.raised || 0)}</p>
                        <div style="background:#ddd; border-radius:10px; overflow:hidden; margin:10px 0;">
                            <div style="background:linear-gradient(90deg, #FF9933, #138808); width:${progress}%; padding:5px; text-align:center; color:white; font-size:12px;">
                                ${progress}% Funded
                            </div>
                        </div>
                        <p><small>By: ${user ? user.name : 'Anonymous'} | ${user ? user.city : ''}</small></p>
                        <a href="donate.html?requestId=${req.id}" class="btn btn-primary">Donate to this Cause 🇮🇳</a>
                    `;
                    container.appendChild(card);
                });
            }
        }
    }
    
    // ===== DONATE PAGE =====
    if (window.location.pathname.includes('donate.html')) {
        const urlParams = new URLSearchParams(window.location.search);
        const preselectedRequestId = urlParams.get('requestId');
        
        const requestSelect = document.getElementById('requestId');
        if (requestSelect) {
            const requests = getActiveRequests();
            requests.forEach(req => {
                const option = document.createElement('option');
                option.value = req.id;
                const progress = ((req.raised || 0) / req.amount * 100).toFixed(0);
                option.textContent = `${req.title} - Need ${formatCurrency(req.amount)} (${progress}% funded)`;
                requestSelect.appendChild(option);
            });
            
            if (preselectedRequestId) {
                requestSelect.value = preselectedRequestId;
            }
        }
        
        const donationForm = document.getElementById('donationForm');
        if (donationForm) {
            donationForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const requestId = parseInt(document.getElementById('requestId').value);
                const amount = parseInt(document.getElementById('amount').value);
                const message = document.getElementById('message').value;
                
                if (amount < 100) {
                    showAlert('Minimum donation amount is ₹100', 'error');
                    return;
                }
                
                handleDonation({
                    requestId: requestId,
                    amount: amount,
                    message: message
                });
                
                setTimeout(() => {
                    window.location.href = 'donation-history.html';
                }, 1000);
            });
        }
    }
    
    // ===== DONATION HISTORY PAGE =====
    if (window.location.pathname.includes('donation-history.html')) {
        const user = SessionManager.getUser();
        const donations = getUserDonations(user.id);
        const tbody = document.getElementById('donationHistoryList');
        if (tbody) {
            tbody.innerHTML = '';
            if (donations.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center">No donations made yet. Start donating today!</td></tr>';
            } else {
                donations.sort((a, b) => new Date(b.date) - new Date(a.date));
                donations.forEach(don => {
                    const request = getAllRequests().find(r => r.id == don.requestId);
                    const row = tbody.insertRow();
                    row.innerHTML = `
                        <td>${formatDate(don.date)}</td>
                        <td>${request ? request.title : 'Unknown Cause'}</td>
                        <td>${formatCurrency(don.amount)}</td>
                        <td><span style="color:#138808; font-weight:bold;">✓ Completed</span></td>
                    `;
                });
            }
        }
    }
    
    // ===== PROFILE PAGE =====
    if (window.location.pathname.includes('profile.html')) {
        const user = SessionManager.getUser();
        if (user) {
            document.getElementById('fullName').value = user.name;
            document.getElementById('email').value = user.email;
            document.getElementById('phone').value = user.phone || '';
            if (document.getElementById('city')) {
                document.getElementById('city').value = user.city || '';
            }
            
            const profileForm = document.getElementById('profileForm');
            if (profileForm) {
                profileForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    user.name = document.getElementById('fullName').value;
                    user.phone = document.getElementById('phone').value;
                    if (document.getElementById('city')) {
                        user.city = document.getElementById('city').value;
                    }
                    
                    updateUser(user);
                    SessionManager.setUser(user);
                    showAlert('Profile updated successfully!', 'success');
                });
            }
        }
    }
    
    // ===== MANAGE USERS PAGE (ADMIN) =====
    if (window.location.pathname.includes('manage-users.html')) {
        const users = getAllUsers();
        const tbody = document.getElementById('usersList');
        if (tbody) {
            tbody.innerHTML = '';
            users.forEach(user => {
                const donations = getUserDonations(user.id);
                const totalDonated = donations.reduce((sum, d) => sum + d.amount, 0);
                const row = tbody.insertRow();
                row.innerHTML = `
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td>${user.phone || 'N/A'}</td>
                    <td>${user.type === 'donor' ? '🤝 Donor' : user.type === 'user' ? '🙏 Beneficiary' : '⚙️ Admin'}</td>
                    <td>${user.type === 'donor' ? formatCurrency(totalDonated) : '-'}</td>
                    <td><span style="color: ${user.isActive ? '#138808' : '#dc3545'}">${user.isActive ? 'Active' : 'Disabled'}</span></td>
                    <td>
                        <button onclick="toggleUserStatus(${user.id})" class="btn btn-outline" style="padding:5px 10px; font-size:12px; margin-right:5px;">
                            ${user.isActive ? 'Disable' : 'Enable'}
                        </button>
                        ${user.type !== 'admin' ? `<button onclick="deleteUserAccount(${user.id})" class="btn btn-secondary" style="padding:5px 10px; font-size:12px;">Delete</button>` : ''}
                    </td>
                `;
            });
        }
    }
    
    // ===== MANAGE REQUESTS PAGE (ADMIN) =====
    if (window.location.pathname.includes('manage-requests.html')) {
        const requests = getAllRequests();
        const tbody = document.getElementById('requestsList');
        if (tbody) {
            tbody.innerHTML = '';
            requests.forEach(req => {
                const user = getUserById(req.userId);
                const row = tbody.insertRow();
                row.innerHTML = `
                    <td>${req.id}</td>
                    <td>${req.title}</td>
                    <td>${user ? user.name : 'Unknown'}</td>
                    <td>${getCategoryName(req.category)}</td>
                    <td>${formatCurrency(req.amount)}</td>
                    <td>${formatCurrency(req.raised || 0)}</td>
                    <td><span style="color: ${req.status === 'active' ? '#138808' : req.status === 'completed' ? '#000080' : '#FF9933'}">${req.status}</span></td>
                    <td>
                        ${req.status === 'active' ? `<button onclick="updateRequestStatus(${req.id}, 'completed')" class="btn btn-secondary" style="padding:5px 10px; font-size:12px;">Mark Complete</button>` : ''}
                        ${req.status === 'active' ? `<button onclick="updateRequestStatus(${req.id}, 'pending')" class="btn btn-outline" style="padding:5px 10px; font-size:12px; margin-left:5px;">Hold</button>` : ''}
                    </td>
                `;
            });
        }
    }
    
    // ===== ALL DONATIONS PAGE (ADMIN) =====
    if (window.location.pathname.includes('donations.html')) {
        const donations = getAllDonations();
        const tbody = document.getElementById('allDonationsList');
        if (tbody) {
            tbody.innerHTML = '';
            if (donations.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center">No donations yet</td></tr>';
            } else {
                donations.sort((a, b) => new Date(b.date) - new Date(a.date));
                donations.forEach(don => {
                    const donor = getUserById(don.donorId);
                    const request = getAllRequests().find(r => r.id == don.requestId);
                    const row = tbody.insertRow();
                    row.innerHTML = `
                        <td>${formatDate(don.date)}</td>
                        <td>${donor ? donor.name : 'Unknown'}</td>
                        <td>${request ? request.title : 'Unknown Cause'}</td>
                        <td>${formatCurrency(don.amount)}</td>
                        <td>${don.message ? don.message.substring(0, 50) : '-'}</td>
                    `;
                });
            }
        }
        
        // Update total donations summary
        const totalAmount = donations.reduce((sum, d) => sum + d.amount, 0);
        if (document.getElementById('totalDonationsAmount')) {
            document.getElementById('totalDonationsAmount').innerText = formatCurrency(totalAmount);
        }
        if (document.getElementById('totalDonationsCount')) {
            document.getElementById('totalDonationsCount').innerText = donations.length;
        }
    }
});

// Export for use in console (debugging)
window.RashtriyaSahayata = {
    SessionManager,
    getAllUsers,
    getAllRequests,
    getAllDonations,
    formatCurrency,
    initDemoData
};