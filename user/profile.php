<?php
// my-profile.php - User profile page
session_start();
require_once 'db.php';

// Check if user is logged in
if (!SessionManager::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$userManager = new UserManager(getDB());
$user = $userManager->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Rashtriya Sahayata</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }

        .header {
            background: linear-gradient(135deg, #000080, #0000cd);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo-icon {
            font-size: 2.5rem;
        }

        .logo h1 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }

        .logo p {
            font-size: 0.85rem;
            opacity: 0.9;
        }

        .nav-links {
            list-style: none;
            display: flex;
            gap: 20px;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .nav-links a:hover {
            background: rgba(255,255,255,0.2);
        }

        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin: 30px 0;
        }

        .profile-sidebar {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 15px;
            border: 3px solid #000080;
        }

        .profile-image-placeholder {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 3rem;
            color: white;
        }

        .upload-btn {
            background: #000080;
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            display: inline-block;
            margin-top: 10px;
            font-size: 14px;
        }

        .upload-btn:hover {
            background: #0000cd;
        }

        #profileImageInput {
            display: none;
        }

        .stats-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }

        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #000080;
        }

        .stat-label {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
        }

        .profile-main {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
        }

        h2 {
            color: #000080;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #000080;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #000080;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #000080;
            color: white;
        }

        .btn-primary:hover {
            background: #0000cd;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }

        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: none;
            background: none;
            font-size: 16px;
        }

        .tab.active {
            color: #000080;
            border-bottom: 2px solid #000080;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">🇮🇳</div>
                <div>
                    <h1>Rashtriya Sahayata</h1>
                    <p>My Profile</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="user-dashboard.php">Dashboard</a></li>
                <li><a href="my-requests.php">My Requests</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <div id="messageContainer"></div>
        
        <div class="profile-container">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div id="profileImageContainer">
                    <img id="profileImage" class="profile-image" src="" alt="Profile Image" style="display: none;">
                    <div id="profilePlaceholder" class="profile-image-placeholder">👤</div>
                </div>
                <label class="upload-btn">
                    <i class="fas fa-camera"></i> Change Photo
                    <input type="file" id="profileImageInput" accept="image/jpeg,image/png,image/jpg">
                </label>
                
                <div class="stats-cards">
                    <div class="stat-card">
                        <div class="stat-number" id="totalRequests">0</div>
                        <div class="stat-label">Help Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" id="totalDonations">0</div>
                        <div class="stat-label">Donations Made</div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="profile-main">
                <div class="tabs">
                    <button class="tab active" onclick="showTab('profile')">Profile Information</button>
                    <button class="tab" onclick="showTab('password')">Change Password</button>
                </div>

                <!-- Profile Tab -->
                <div id="profileTab" class="tab-content active">
                    <form id="profileForm">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Name *</label>
                                <input type="text" id="fullName" name="full_name" required>
                            </div>
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" id="email" readonly>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone Number *</label>
                                <input type="tel" id="phone" name="phone" required>
                            </div>
                            <div class="form-group">
                                <label>Alternate Phone</label>
                                <input type="tel" id="alternatePhone" name="alternate_phone">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" id="dob" name="date_of_birth">
                            </div>
                            <div class="form-group">
                                <label>Gender</label>
                                <select id="gender" name="gender">
                                    <option value="prefer_not_to_say">Prefer not to say</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Address</label>
                            <textarea id="address" name="address" rows="2"></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>City</label>
                                <input type="text" id="city" name="city">
                            </div>
                            <div class="form-group">
                                <label>State</label>
                                <input type="text" id="state" name="state">
                            </div>
                            <div class="form-group">
                                <label>PIN Code</label>
                                <input type="text" id="pinCode" name="pin_code" maxlength="6">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>

                <!-- Change Password Tab -->
                <div id="passwordTab" class="tab-content">
                    <form id="passwordForm">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" id="currentPassword" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" id="newPassword" required>
                            <small style="color: #666;">Minimum 8 characters, at least 1 uppercase letter and 1 number</small>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" id="confirmPassword" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Load user data on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadUserProfile();
        });

        function loadUserProfile() {
            fetch('profile-handler.php?action=get_profile')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Populate profile form
                        const user = data.data;
                        document.getElementById('fullName').value = user.full_name || '';
                        document.getElementById('email').value = user.email || '';
                        document.getElementById('phone').value = user.phone || '';
                        document.getElementById('alternatePhone').value = user.alternate_phone || '';
                        document.getElementById('dob').value = user.date_of_birth || '';
                        document.getElementById('gender').value = user.gender || 'prefer_not_to_say';
                        document.getElementById('address').value = user.address || '';
                        document.getElementById('city').value = user.city || '';
                        document.getElementById('state').value = user.state || '';
                        document.getElementById('pinCode').value = user.pin_code || '';
                        
                        // Update profile image
                        if (user.profile_image && user.profile_image !== '') {
                            document.getElementById('profileImage').src = user.profile_image;
                            document.getElementById('profileImage').style.display = 'block';
                            document.getElementById('profilePlaceholder').style.display = 'none';
                        }
                        
                        // Update stats
                        if (data.stats) {
                            document.getElementById('totalRequests').textContent = data.stats.total_requests || 0;
                            document.getElementById('totalDonations').textContent = data.stats.total_donations || 0;
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showMessage('Failed to load profile data', 'error');
                });
        }

        // Profile form submission
        document.getElementById('profileForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'update_profile');
            
            try {
                const response = await fetch('profile-handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showMessage(result.message, 'success');
                    loadUserProfile(); // Reload to update any changes
                } else {
                    showMessage(result.message, 'error');
                }
            } catch (error) {
                showMessage('Error updating profile', 'error');
            }
        });

        // Password form submission
        document.getElementById('passwordForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            
            if (newPassword !== confirmPassword) {
                showMessage('New passwords do not match', 'error');
                return;
            }
            
            if (newPassword.length < 8) {
                showMessage('Password must be at least 8 characters', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'change_password');
            formData.append('current_password', currentPassword);
            formData.append('new_password', newPassword);
            
            try {
                const response = await fetch('profile-handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showMessage(result.message, 'success');
                    document.getElementById('passwordForm').reset();
                } else {
                    showMessage(result.error, 'error');
                }
            } catch (error) {
                showMessage('Error changing password', 'error');
            }
        });

        // Profile image upload
        document.getElementById('profileImageInput').addEventListener('change', async (e) => {
            const file = e.target.files[0];
            if (!file) return;
            
            const formData = new FormData();
            formData.append('action', 'upload_image');
            formData.append('profile_image', file);
            
            try {
                const response = await fetch('profile-handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    document.getElementById('profileImage').src = result.image_path + '?t=' + new Date().getTime();
                    document.getElementById('profileImage').style.display = 'block';
                    document.getElementById('profilePlaceholder').style.display = 'none';
                    showMessage('Profile image updated successfully', 'success');
                } else {
                    showMessage(result.error, 'error');
                }
            } catch (error) {
                showMessage('Error uploading image', 'error');
            }
        });

        function showTab(tabName) {
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(btn => btn.classList.remove('