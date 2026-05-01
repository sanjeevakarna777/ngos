<?php
// create-request.php - Create help request page
session_start();
require_once 'db.php';

// Check if user is logged in
if (!SessionManager::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_details = SessionManager::getUserDetails();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Help Request - Rashtriya Sahayata</title>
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
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            max-width: 1200px;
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

        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            margin: 30px 0;
        }

        h2 {
            color: #000080;
            margin-bottom: 10px;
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

        .form-group label .required {
            color: #dc3545;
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
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #000080;
            box-shadow: 0 0 0 2px rgba(0,0,128,0.1);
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
            transform: translateY(-2px);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }

        .error-message-text {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }

        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #000080;
            margin: 20px 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #000080;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .form-container {
                padding: 20px;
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
                    <p>Create Help Request</p>
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="my-requests.php">My Requests</a></li>
                <li><a href="user-dashboard.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <div class="form-container">
            <h2 style="text-align:center;">Create a Help Request</h2>
            <p style="text-align:center; margin-bottom:20px; color:#666;">Describe your need - We're here to help! 🇮🇳</p>
            
            <div id="messageContainer"></div>
            
            <form id="helpRequestForm" enctype="multipart/form-data">
                <!-- Basic Information -->
                <div class="section-title">Basic Information</div>
                
                <div class="form-group">
                    <label>Request Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title" required placeholder="e.g., Medical Emergency - Surgery Needed">
                    <div class="error-message" id="titleError"></div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Category <span class="required">*</span></label>
                        <select id="category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="medical">🏥 Medical Emergency</option>
                            <option value="education">📚 Education Support</option>
                            <option value="disaster">🌊 Disaster Relief</option>
                            <option value="food">🍲 Food Assistance</option>
                            <option value="shelter">🏠 Shelter Support</option>
                            <option value="livelihood">💼 Livelihood Support</option>
                            <option value="other">📌 Other</option>
                        </select>
                        <div class="error-message" id="categoryError"></div>
                    </div>
                    
                    <div class="form-group">
                        <label>Priority Level</label>
                        <select id="priority" name="priority">
                            <option value="low">🟢 Low</option>
                            <option value="medium" selected>🟡 Medium</option>
                            <option value="high">🟠 High</option>
                            <option value="critical">🔴 Critical</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Description <span class="required">*</span></label>
                    <textarea id="description" name="description" rows="6" required placeholder="Please provide detailed information about your need, including any relevant background information..."></textarea>
                    <div class="error-message" id="descriptionError"></div>
                </div>
                
                <div class="form-group">
                    <label>Amount Required (₹) <span class="required">*</span></label>
                    <input type="number" id="amount_needed" name="amount_needed" required min="1000" step="1000" placeholder="Enter the amount needed">
                    <div class="error-message" id="amountError"></div>
                </div>
                
                <!-- Location Information -->
                <div class="section-title">Location Information</div>
                
                <div class="form-group">
                    <label>Full Address</label>
                    <input type="text" id="location" name="location" placeholder="Street address, area, landmark">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" id="city" name="city" placeholder="City">
                    </div>
                    
                    <div class="form-group">
                        <label>State</label>
                        <input type="text" id="state" name="state" placeholder="State">
                    </div>
                    
                    <div class="form-group">
                        <label>PIN Code</label>
                        <input type="text" id="pin_code" name="pin_code" maxlength="6" placeholder="PIN Code">
                        <div class="error-message" id="pinError"></div>
                    </div>
                </div>
                
                <!-- Bank Details for Fund Collection -->
                <div class="section-title">Bank Details (For Fund Collection)</div>
                <p style="font-size: 12px; color: #666; margin-bottom: 15px;">These details will be used to transfer the raised funds. This is optional but recommended.</p>
                
                <div class="form-group">
                    <label>Account Holder Name</label>
                    <input type="text" id="bank_account_holder" name="bank_account_holder" placeholder="Name as in bank account">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Bank Account Number</label>
                        <input type="text" id="bank_account_number" name="bank_account_number" placeholder="Account number">
                    </div>
                    
                    <div class="form-group">
                        <label>IFSC Code</label>
                        <input type="text" id="bank_ifsc" name="bank_ifsc" placeholder="IFSC code" maxlength="11">
                        <div class="error-message" id="ifscError"></div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Bank Name</label>
                        <input type="text" id="bank_name" name="bank_name" placeholder="Bank name">
                    </div>
                    
                    <div class="form-group">
                        <label>UPI ID (Optional)</label>
                        <input type="text" id="upi_id" name="upi_id" placeholder="example@upi">
                    </div>
                </div>
                
                <!-- Documents Upload -->
                <div class="section-title">Supporting Documents</div>
                <p style="font-size: 12px; color: #666; margin-bottom: 15px;">Upload supporting documents (Medical reports, prescriptions, income certificate, etc.)</p>
                
                <div class="form-group">
                    <label>Upload Documents</label>
                    <input type="file" id="documents" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    <div class="file-info">Accepted formats: PDF, JPG, JPEG, PNG, DOC, DOCX (Max size: 5MB per file)</div>
                    <div class="error-message" id="fileError"></div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width:100%;">Submit Request</button>
            </form>
        </div>
    </div>

    <script>
        const form = document.getElementById('helpRequestForm');
        
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // Clear previous errors
            clearErrors();
            
            // Show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = 'Submitting...';
            submitBtn.disabled = true;
            
            const formData = new FormData(form);
            
            try {
                const response = await fetch('create-request-handler.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showMessage(
                        `✅ ${result.message}<br>
                        Request ID: <strong>${result.request_id}</strong><br>
                        You can track your request using this ID.<br>
                        <a href="track-request.php?id=${result.request_id}" style="color: #155724;">Track Your Request</a>`,
                        'success'
                    );
                    form.reset();
                    
                    // Redirect after 3 seconds
                    setTimeout(() => {
                        window.location.href = 'my-requests.php';
                    }, 3000);
                } else {
                    if (result.errors) {
                        displayErrors(result.errors);
                        showMessage('Please fix the errors below and try again.', 'error');
                    } else {
                        showMessage('An error occurred. Please try again.', 'error');
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                showMessage('Network error. Please check your connection and try again.', 'error');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
        
        function displayErrors(errors) {
            if (errors.title) document.getElementById('titleError').innerHTML = errors.title;
            if (errors.category) document.getElementById('categoryError').innerHTML = errors.category;
            if (errors.description) document.getElementById('descriptionError').innerHTML = errors.description;
            if (errors.amount_needed) document.getElementById('amountError').innerHTML = errors.amount_needed;
            if (errors.location) document.getElementById('locationError').innerHTML = errors.location;
            if (errors.bank_ifsc) document.getElementById('ifscError').innerHTML = errors.b