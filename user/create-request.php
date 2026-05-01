<?php
// create_request_handler.php - Handles support request submission
session_start();
require_once 'db.php';

class SupportRequest {
    private $conn;
    private $upload_dir = "uploads/requests/";
    
    public function __construct($conn) {
        $this->conn = $conn;
        // Create upload directory if it doesn't exist
        if (!file_exists($this->upload_dir)) {
            mkdir($this->upload_dir, 0777, true);
        }
    }
    
    public function generateRequestId() {
        return 'REQ-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }
    
    public function handleFileUpload($file) {
        if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        
        $allowed_types = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'
        ];
        
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("File upload error: " . $this->getUploadErrorMessage($file['error']));
        }
        
        // Check file size
        if ($file['size'] > $max_size) {
            throw new Exception("File too large. Maximum size is 5MB.");
        }
        
        // Check file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!array_key_exists($mime_type, $allowed_types)) {
            throw new Exception("Invalid file type. Only JPG, PNG, PDF, and DOC files are allowed.");
        }
        
        // Generate unique filename
        $extension = $allowed_types[$mime_type];
        $filename = uniqid() . '_' . time() . '.' . $extension;
        $filepath = $this->upload_dir . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception("Failed to save uploaded file.");
        }
        
        return [
            'filename' => $file['name'],
            'path' => $filepath
        ];
    }
    
    private function getUploadErrorMessage($error_code) {
        switch ($error_code) {
            case UPLOAD_ERR_INI_SIZE:
                return "File exceeds server upload limit.";
            case UPLOAD_ERR_FORM_SIZE:
                return "File exceeds form upload limit.";
            case UPLOAD_ERR_PARTIAL:
                return "File was only partially uploaded.";
            case UPLOAD_ERR_NO_TMP_DIR:
                return "Missing temporary folder.";
            case UPLOAD_ERR_CANT_WRITE:
                return "Failed to write file to disk.";
            default:
                return "Unknown upload error.";
        }
    }
    
    public function createRequest($data, $file = null) {
        // Validate input
        $errors = $this->validateInput($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        // Handle file upload if provided
        $attachment_filename = null;
        $attachment_path = null;
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $upload_result = $this->handleFileUpload($file);
                if ($upload_result) {
                    $attachment_filename = $upload_result['filename'];
                    $attachment_path = $upload_result['path'];
                }
            } catch (Exception $e) {
                return ['success' => false, 'errors' => ['file' => $e->getMessage()]];
            }
        }
        
        // Generate unique request ID
        $request_id = $this->generateRequestId();
        
        // Insert request into database
        try {
            $query = "INSERT INTO support_requests 
                      (request_id, title, category, priority, email, phone, description, 
                       attachment_filename, attachment_path, receive_updates, is_urgent) 
                      VALUES 
                      (:request_id, :title, :category, :priority, :email, :phone, :description, 
                       :attachment_filename, :attachment_path, :receive_updates, :is_urgent)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':request_id' => $request_id,
                ':title' => htmlspecialchars($data['title'], ENT_QUOTES, 'UTF-8'),
                ':category' => $data['category'],
                ':priority' => $data['priority'],
                ':email' => strtolower(trim($data['email'])),
                ':phone' => !empty($data['phone']) ? $data['phone'] : null,
                ':description' => htmlspecialchars($data['description'], ENT_QUOTES, 'UTF-8'),
                ':attachment_filename' => $attachment_filename,
                ':attachment_path' => $attachment_path,
                ':receive_updates' => isset($data['receive_updates']) ? 1 : 0,
                ':is_urgent' => isset($data['is_urgent']) ? 1 : 0
            ]);
            
            $request_db_id = $this->conn->lastInsertId();
            
            // Send confirmation email if requested
            if (isset($data['receive_updates'])) {
                $this->sendConfirmationEmail($data['email'], $request_id, $data['title']);
            }
            
            return [
                'success' => true,
                'message' => 'Request submitted successfully!',
                'request_id' => $request_id,
                'request_db_id' => $request_db_id
            ];
            
        } catch (PDOException $e) {
            error_log("Support request error: " . $e->getMessage());
            return ['success' => false, 'errors' => ['database' => 'Failed to submit request. Please try again.']];
        }
    }
    
    private function validateInput($data) {
        $errors = [];
        
        // Validate title
        if (empty($data['title'])) {
            $errors['title'] = 'Request title is required';
        } elseif (strlen($data['title']) < 3) {
            $errors['title'] = 'Title must be at least 3 characters';
        } elseif (strlen($data['title']) > 150) {
            $errors['title'] = 'Title must be less than 150 characters';
        }
        
        // Validate category
        $valid_categories = ['technical', 'billing', 'feature', 'account', 'feedback', 'other'];
        if (empty($data['category']) || !in_array($data['category'], $valid_categories)) {
            $errors['category'] = 'Please select a valid category';
        }
        
        // Validate priority
        $valid_priorities = ['low', 'medium', 'high', 'critical'];
        if (empty($data['priority']) || !in_array($data['priority'], $valid_priorities)) {
            $errors['priority'] = 'Please select a valid priority level';
        }
        
        // Validate email
        if (empty($data['email'])) {
            $errors['email'] = 'Email address is required';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address';
        }
        
        // Validate phone (optional)
        if (!empty($data['phone'])) {
            if (!preg_match('/^[\+\d\s\-\(\)]{8,20}$/', $data['phone'])) {
                $errors['phone'] = 'Enter a valid phone number';
            }
        }
        
        // Validate description
        if (empty($data['description'])) {
            $errors['description'] = 'Description cannot be empty';
        } elseif (strlen($data['description']) < 10) {
            $errors['description'] = 'Please provide at least 10 characters';
        } elseif (strlen($data['description']) > 2000) {
            $errors['description'] = 'Description is too long (max 2000 characters)';
        }
        
        return $errors;
    }
    
    private function sendConfirmationEmail($to, $request_id, $title) {
        $subject = "Support Request Confirmation - $request_id";
        $message = "Dear Customer,\n\n";
        $message .= "Thank you for contacting our support team. Your request has been received and registered.\n\n";
        $message .= "Request ID: $request_id\n";
        $message .= "Title: $title\n";
        $message .= "Status: Pending\n\n";
        $message .= "We will review your request and get back to you within 24 hours.\n\n";
        $message .= "For future updates, please reference your Request ID: $request_id\n\n";
        $message .= "Best regards,\nSupport Team";
        
        $headers = "From: support@yoursite.com\r\n";
        $headers .= "Reply-To: support@yoursite.com\r\n";
        
        // Log email instead of sending in development
        error_log("Email would be sent to: $to - Request ID: $request_id");
        
        // Uncomment to actually send email in production
        // mail($to, $subject, $message, $headers);
        
        // Log to database
        try {
            $query = "INSERT INTO email_notifications (request_id, recipient_email, subject, message, status) 
                      VALUES ((SELECT id FROM support_requests WHERE request_id = :request_id), :email, :subject, :message, 'sent')";
            $stmt = $this->conn->prepare($query);
            $stmt->execute([
                ':request_id' => $request_id,
                ':email' => $to,
                ':subject' => $subject,
                ':message' => $message
            ]);
        } catch (PDOException $e) {
            error_log("Failed to log email notification: " . $e->getMessage());
        }
    }
}

// Handle AJAX request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $conn = getDB();
        $supportRequest = new SupportRequest($conn);
        
        $result = $supportRequest->createRequest($_POST, $_FILES['attachment'] ?? null);
        
        echo json_encode($result);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'errors' => ['system' => 'An error occurred. Please try again later.']
        ]);
    }
    exit;
}
?>