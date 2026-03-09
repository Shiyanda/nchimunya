<?php
/**
 * E-Governance System API
 * Handles all server-side processing for the local council services
 */

// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

// Database configuration - Modify these for your environment
$db_host = 'localhost';
$db_name = 'egovernance';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // For demo purposes, use SQLite in-memory or file-based storage
    $pdo = null;
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Simple session management
session_start();

// Route the request
switch ($action) {
    // User Authentication
    case 'register':
        handleRegister($pdo);
        break;
    case 'login':
        handleLogin($pdo);
        break;
    case 'logout':
        handleLogout();
        break;
    case 'forgotPassword':
        handleForgotPassword($pdo);
        break;
    case 'resetPassword':
        handleResetPassword($pdo);
        break;
    case 'getUser':
        getCurrentUser();
        break;
    
    // Service Requests
    case 'getServiceCategories':
        getServiceCategories($pdo);
        break;
    case 'getPermitTypes':
        getPermitTypes($pdo);
        break;
    case 'getCertificateTypes':
        getCertificateTypes($pdo);
        break;
    case 'submitApplication':
        submitApplication($pdo);
        break;
    case 'getUserApplications':
        getUserApplications($pdo);
        break;
    case 'getApplicationDetails':
        getApplicationDetails($pdo);
        break;
    
    // Admin Functions
    case 'getAllApplications':
        getAllApplications($pdo);
        break;
    case 'updateApplicationStatus':
        updateApplicationStatus($pdo);
        break;
    case 'getStats':
        getStats($pdo);
        break;
    
    // Notifications
    case 'getNotifications':
        getNotifications($pdo);
        break;
    case 'markNotificationRead':
        markNotificationRead($pdo);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

// ============================================
// USER AUTHENTICATION FUNCTIONS
// ============================================

function handleRegister($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $first_name = sanitize($data['first_name'] ?? '');
    $last_name = sanitize($data['last_name'] ?? '');
    $email = sanitize($data['email'] ?? '');
    $phone = sanitize($data['phone'] ?? '');
    $password = $data['password'] ?? '';
    $address = sanitize($data['address'] ?? '');
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        return;
    }
    
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, phone, password_hash, address, role) VALUES (?, ?, ?, ?, ?, ?, 'citizen')");
            $stmt->execute([$first_name, $last_name, $email, $phone, $password_hash, $address]);
            
            echo json_encode(['success' => true, 'message' => 'Registration successful']);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                echo json_encode(['success' => false, 'message' => 'Email already registered']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Registration failed']);
            }
        }
    } else {
        // Demo mode - store in session/file
        $users = getDemoUsers();
        if (isset($users[$email])) {
            echo json_encode(['success' => false, 'message' => 'Email already registered']);
            return;
        }
        
        $users[$email] = [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone' => $phone,
            'password_hash' => $password_hash,
            'address' => $address,
            'role' => 'citizen'
        ];
        saveDemoUsers($users);
        
        $_SESSION['user'] = ['email' => $email, 'role' => 'citizen', 'first_name' => $first_name, 'last_name' => $last_name];
        echo json_encode(['success' => true, 'message' => 'Registration successful']);
    }
}

function handleLogin($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $email = sanitize($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required']);
        return;
    }
    
    // Check for default admin credentials
    if ($email === 'admin@gmail.com' && $password === 'admin1') {
        $_SESSION['user'] = [
            'id' => 1,
            'email' => 'admin@gmail.com',
            'role' => 'admin',
            'first_name' => 'Admin',
            'last_name' => 'User'
        ];
        echo json_encode(['success' => true, 'message' => 'Login successful', 'user' => $_SESSION['user']]);
        return;
    }
    
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user'] = [
                    'id' => $user['user_id'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name']
                ];
                echo json_encode(['success' => true, 'message' => 'Login successful', 'user' => $_SESSION['user']]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Login failed']);
        }
    } else {
        // Demo mode
        $users = getDemoUsers();
        if (isset($users[$email]) && password_verify($password, $users[$email]['password_hash'])) {
            $_SESSION['user'] = [
                'email' => $email,
                'role' => $users[$email]['role'],
                'first_name' => $users[$email]['first_name'],
                'last_name' => $users[$email]['last_name']
            ];
            echo json_encode(['success' => true, 'message' => 'Login successful', 'user' => $_SESSION['user']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        }
    }
}

function handleLogout() {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
}

function handleForgotPassword($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = sanitize($data['email'] ?? '');
    
    if (empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Email is required']);
        return;
    }
    
    // In production, generate reset token and send email
    // For demo, just return success
    echo json_encode(['success' => true, 'message' => 'Password reset instructions sent to your email']);
}

function handleResetPassword($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    $token = $data['token'] ?? '';
    $newPassword = $data['new_password'] ?? '';
    
    if (empty($token) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'Token and new password are required']);
        return;
    }
    
    // In production, verify token and update password
    echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
}

function getCurrentUser() {
    if (isset($_SESSION['user'])) {
        echo json_encode(['success' => true, 'user' => $_SESSION['user']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
    }
}

// ============================================
// SERVICE REQUEST FUNCTIONS
// ============================================

function getServiceCategories($pdo) {
    $categories = [
        ['id' => 1, 'name' => 'Business Permits', 'type' => 'permit', 'description' => 'Permits for starting and operating businesses'],
        ['id' => 2, 'name' => 'Construction Permits', 'type' => 'permit', 'description' => 'Permits for building and construction projects'],
        ['id' => 3, 'name' => 'Event Permits', 'type' => 'permit', 'description' => 'Permits for organizing public events'],
        ['id' => 4, 'name' => 'Birth Certificates', 'type' => 'certificate', 'description' => 'Registration and issuance of birth certificates'],
        ['id' => 5, 'name' => 'Death Certificates', 'type' => 'certificate', 'description' => 'Registration and issuance of death certificates'],
        ['id' => 6, 'name' => 'Residency Certificates', 'type' => 'certificate', 'description' => 'Proof of residency certificates'],
        ['id' => 7, 'name' => 'Marriage Certificates', 'type' => 'certificate', 'description' => 'Marriage registration and certificates'],
        ['id' => 8, 'name' => 'Business Registrations', 'type' => 'certificate', 'description' => 'Business name and entity registrations']
    ];
    echo json_encode(['success' => true, 'categories' => $categories]);
}

function getPermitTypes($pdo) {
    $permits = [
        ['id' => 1, 'category_id' => 1, 'name' => 'Business License', 'description' => 'General business operating license', 'requirements' => 'ID, Business Plan, Location Proof', 'fee' => 150.00, 'processing_days' => 14],
        ['id' => 2, 'category_id' => 1, 'name' => 'Food Handling License', 'description' => 'License for food-related businesses', 'requirements' => 'Health Certificate, Food Safety Plan', 'fee' => 200.00, 'processing_days' => 10],
        ['id' => 3, 'category_id' => 2, 'name' => 'Building Construction Permit', 'description' => 'Permit for new construction', 'requirements' => 'Architectural Plans, Land Title', 'fee' => 500.00, 'processing_days' => 30],
        ['id' => 4, 'category_id' => 2, 'name' => 'Renovation Permit', 'description' => 'Permit for building renovations', 'requirements' => 'Renovation Plans, Owner Consent', 'fee' => 250.00, 'processing_days' => 14],
        ['id' => 5, 'category_id' => 3, 'name' => 'Public Event Permit', 'description' => 'Permit for public gatherings', 'requirements' => 'Event Plan, Security Plan', 'fee' => 300.00, 'processing_days' => 21],
        ['id' => 6, 'category_id' => 3, 'name' => 'Street Fair Permit', 'description' => 'Permit for street fairs and markets', 'requirements' => 'Vendor List, Layout Plan', 'fee' => 200.00, 'processing_days' => 14]
    ];
    echo json_encode(['success' => true, 'permits' => $permits]);
}

function getCertificateTypes($pdo) {
    $certificates = [
        ['id' => 1, 'category_id' => 4, 'name' => 'Birth Certificate', 'description' => 'Official birth registration certificate', 'requirements' => 'Parent IDs, Hospital Record', 'fee' => 50.00, 'processing_days' => 7],
        ['id' => 2, 'category_id' => 5, 'name' => 'Death Certificate', 'description' => 'Official death registration certificate', 'requirements' => 'Medical Certificate, ID', 'fee' => 50.00, 'processing_days' => 5],
        ['id' => 3, 'category_id' => 6, 'name' => 'Residency Certificate', 'description' => 'Proof of residence in the council area', 'requirements' => 'Utility Bill, ID', 'fee' => 30.00, 'processing_days' => 3],
        ['id' => 4, 'category_id' => 7, 'name' => 'Marriage Certificate', 'description' => 'Official marriage registration', 'requirements' => 'Marriage ID, Witness IDs', 'fee' => 100.00, 'processing_days' => 10],
        ['id' => 5, 'category_id' => 8, 'name' => 'Business Registration', 'description' => 'Business name and entity registration', 'requirements' => 'Business Name, Owner Details', 'fee' => 150.00, 'processing_days' => 7]
    ];
    echo json_encode(['success' => true, 'certificates' => $certificates]);
}

function submitApplication($pdo) {
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Please login to submit application']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    $service_type = sanitize($data['service_type'] ?? '');
    $service_id = intval($data['service_id'] ?? 0);
    $description = sanitize($data['description'] ?? '');
    
    if (empty($service_type) || empty($service_id)) {
        echo json_encode(['success' => false, 'message' => 'Service type and ID are required']);
        return;
    }
    
    $application_number = 'APP-' . date('Ymd') . '-' . rand(1000, 9999);
    
    if ($pdo) {
        try {
            $user_id = $_SESSION['user']['id'];
            $stmt = $pdo->prepare("INSERT INTO applications (user_id, service_type, service_id, application_number, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $service_type, $service_id, $application_number]);
            
            $application_id = $pdo->lastInsertId();
            
            // Create notification
            $notifStmt = $pdo->prepare("INSERT INTO notifications (user_id, application_id, notification_type, message) VALUES (?, ?, 'in_app', ?)");
            $message = "Your application $application_number has been submitted successfully.";
            $notifStmt->execute([$user_id, $application_id, $message]);
            
            echo json_encode(['success' => true, 'message' => 'Application submitted successfully', 'application_number' => $application_number]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to submit application']);
        }
    } else {
        // Demo mode - store in session
        $applications = getDemoApplications();
        $application_id = count($applications) + 1;
        
        $applications[] = [
            'id' => $application_id,
            'user_email' => $_SESSION['user']['email'],
            'service_type' => $service_type,
            'service_id' => $service_id,
            'application_number' => $application_number,
            'status' => 'pending',
            'description' => $description,
            'created_at' => date('Y-m-d H:i:s')
        ];
        saveDemoApplications($applications);
        
        echo json_encode(['success' => true, 'message' => 'Application submitted successfully', 'application_number' => $application_number]);
    }
}

function getUserApplications($pdo) {
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Please login']);
        return;
    }
    
    if ($pdo) {
        $user_id = $_SESSION['user']['id'];
        $stmt = $pdo->prepare("SELECT * FROM applications WHERE user_id = ? ORDER BY application_date DESC");
        $stmt->execute([$user_id]);
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'applications' => $applications]);
    } else {
        $applications = getDemoApplications();
        $user_applications = array_filter($applications, function($app) {
            return $app['user_email'] === $_SESSION['user']['email'];
        });
        echo json_encode(['success' => true, 'applications' => array_values($user_applications)]);
    }
}

function getApplicationDetails($pdo) {
    $id = intval($_GET['id'] ?? 0);
    
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT * FROM applications WHERE application_id = ?");
        $stmt->execute([$id]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($application) {
            echo json_encode(['success' => true, 'application' => $application]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Application not found']);
        }
    } else {
        $applications = getDemoApplications();
        $app = array_filter($applications, function($a) use ($id) {
            return $a['id'] == $id;
        });
        
        if (!empty($app)) {
            echo json_encode(['success' => true, 'application' => array_values($app)[0]]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Application not found']);
        }
    }
}

// ============================================
// ADMIN FUNCTIONS
// ============================================

function getAllApplications($pdo) {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        return;
    }
    
    if ($pdo) {
        $stmt = $pdo->query("SELECT a.*, u.first_name, u.last_name, u.email FROM applications a JOIN users u ON a.user_id = u.user_id ORDER BY a.application_date DESC");
        $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'applications' => $applications]);
    } else {
        $applications = getDemoApplications();
        echo json_encode(['success' => true, 'applications' => $applications]);
    }
}

function updateApplicationStatus($pdo) {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    $application_id = intval($data['application_id'] ?? 0);
    $status = sanitize($data['status'] ?? '');
    $notes = sanitize($data['notes'] ?? '');
    
    $allowed_statuses = ['pending', 'under_review', 'approved', 'rejected', 'completed'];
    if (!in_array($status, $allowed_statuses)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        return;
    }
    
    if ($pdo) {
        try {
            $stmt = $pdo->prepare("UPDATE applications SET status = ?, review_notes = ?, updated_at = NOW() WHERE application_id = ?");
            $stmt->execute([$status, $notes, $application_id]);
            
            // Get user_id for notification
            $appStmt = $pdo->prepare("SELECT user_id, application_number FROM applications WHERE application_id = ?");
            $appStmt->execute([$application_id]);
            $app = $appStmt->fetch(PDO::FETCH_ASSOC);
            
            // Create notification
            $notifStmt = $pdo->prepare("INSERT INTO notifications (user_id, application_id, notification_type, message) VALUES (?, ?, 'in_app', ?)");
            $message = "Your application {$app['application_number']} status has been updated to: $status";
            $notifStmt->execute([$app['user_id'], $application_id, $message]);
            
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Failed to update status']);
        }
    } else {
        // Demo mode
        $applications = getDemoApplications();
        foreach ($applications as &$app) {
            if ($app['id'] == $application_id) {
                $app['status'] = $status;
                $app['review_notes'] = $notes;
                $app['updated_at'] = date('Y-m-d H:i:s');
                break;
            }
        }
        saveDemoApplications($applications);
        
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    }
}

function getStats($pdo) {
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        return;
    }
    
    if ($pdo) {
        $totalApps = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
        $pendingApps = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'pending'")->fetchColumn();
        $approvedApps = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'approved'")->fetchColumn();
        $rejectedApps = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'rejected'")->fetchColumn();
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total' => $totalApps,
                'pending' => $pendingApps,
                'approved' => $approvedApps,
                'rejected' => $rejectedApps
            ]
        ]);
    } else {
        $applications = getDemoApplications();
        $stats = [
            'total' => count($applications),
            'pending' => count(array_filter($applications, function($a) { return $a['status'] === 'pending'; })),
            'approved' => count(array_filter($applications, function($a) { return $a['status'] === 'approved'; })),
            'rejected' => count(array_filter($applications, function($a) { return $a['status'] === 'rejected'; }))
        ];
        echo json_encode(['success' => true, 'stats' => $stats]);
    }
}

// ============================================
// NOTIFICATION FUNCTIONS
// ============================================

function getNotifications($pdo) {
    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Please login']);
        return;
    }
    
    // Demo notifications
    $notifications = [
        ['id' => 1, 'message' => 'Welcome to E-Governance Portal!', 'type' => 'in_app', 'created_at' => date('Y-m-d H:i:s'), 'is_read' => false]
    ];
    
    echo json_encode(['success' => true, 'notifications' => $notifications]);
}

function markNotificationRead($pdo) {
    echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
}

// ============================================
// HELPER FUNCTIONS
// ============================================

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function getDemoUsers() {
    $file = 'demo_users.json';
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true) ?: [];
    }
    return [];
}

function saveDemoUsers($users) {
    file_put_contents('demo_users.json', json_encode($users));
}

function getDemoApplications() {
    $file = 'demo_applications.json';
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true) ?: [];
    }
    return [];
}

function saveDemoApplications($applications) {
    file_put_contents('demo_applications.json', json_encode($applications));
}

