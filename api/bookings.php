<?php
// api/bookings.php
// RESTful API for bookings

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../includes/db.php';
require_once '../config/config.php';
require_once '../utils/helpers.php';

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path_parts = explode('/', trim($path, '/'));
$endpoint = end($path_parts);

// Parse query parameters
$params = $_GET;

// Initialize response array
$response = [
    'success' => false,
    'data' => null,
    'message' => '',
    'errors' => []
];

try {
    switch ($method) {
        case 'GET':
            // GET /api/bookings - Get all bookings (requires auth)
            // GET /api/bookings/{id} - Get single booking
            // GET /api/bookings?status=pending - Filter by status
            // GET /api/bookings?phone=1234567890 - Get by phone
            // GET /api/bookings/public?phone=1234567890 - Public endpoint to check booking status
            
            $is_public = isset($path_parts[array_search('api', $path_parts) + 2]) && 
                        $path_parts[array_search('api', $path_parts) + 2] === 'public';
            
            // Check if this is a public endpoint (no auth required)
            if ($is_public) {
                // Public endpoint - only allow checking by phone
                if (!isset($params['phone']) || empty($params['phone'])) {
                    http_response_code(400);
                    $response['message'] = 'Phone number required';
                    break;
                }
                
                $phone = $params['phone'];
                
                $stmt = $pdo->prepare("SELECT * FROM bookings WHERE phone = ? ORDER BY created_at DESC");
                $stmt->execute([$phone]);
                $bookings = $stmt->fetchAll();
                
                // Remove sensitive data for public view
                foreach ($bookings as &$booking) {
                    // Only return essential information
                    $booking = [
                        'id' => $booking['id'],
                        'name' => $booking['name'],
                        'service_type' => $booking['service_type'],
                        'status' => $booking['status'],
                        'created_at' => $booking['created_at'],
                        'details' => $booking['details']
                    ];
                }
                
                $response['success'] = true;
                $response['data'] = $bookings;
                break;
            }
            
            // Protected endpoints - require authentication
            if (!authenticate($pdo)) {
                http_response_code(401);
                $response['message'] = 'Unauthorized';
                break;
            }
            
            if (isset($path_parts[array_search('api', $path_parts) + 2]) && is_numeric($path_parts[array_search('api', $path_parts) + 2])) {
                // Get single booking by ID
                $booking_id = (int)$path_parts[array_search('api', $path_parts) + 2];
                $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
                $stmt->execute([$booking_id]);
                $booking = $stmt->fetch();
                
                if ($booking) {
                    $response['success'] = true;
                    $response['data'] = $booking;
                } else {
                    http_response_code(404);
                    $response['message'] = 'Booking not found';
                }
            } else {
                // Get all bookings with filters
                $page = isset($params['page']) ? (int)$params['page'] : 1;
                $limit = isset($params['limit']) ? (int)$params['limit'] : ITEMS_PER_PAGE;
                $offset = ($page - 1) * $limit;
                $status = isset($params['status']) ? $params['status'] : '';
                $service = isset($params['service']) ? $params['service'] : '';
                $date_from = isset($params['date_from']) ? $params['date_from'] : '';
                $date_to = isset($params['date_to']) ? $params['date_to'] : '';
                
                // Build query
                $sql = "SELECT * FROM bookings WHERE 1=1";
                $count_sql = "SELECT COUNT(*) FROM bookings WHERE 1=1";
                $params_array = [];
                
                if (!empty($status)) {
                    $sql .= " AND status = ?";
                    $count_sql .= " AND status = ?";
                    $params_array[] = $status;
                }
                
                if (!empty($service)) {
                    $sql .= " AND service_type = ?";
                    $count_sql .= " AND service_type = ?";
                    $params_array[] = $service;
                }
                
                if (!empty($date_from)) {
                    $sql .= " AND DATE(created_at) >= ?";
                    $count_sql .= " AND DATE(created_at) >= ?";
                    $params_array[] = $date_from;
                }
                
                if (!empty($date_to)) {
                    $sql .= " AND DATE(created_at) <= ?";
                    $count_sql .= " AND DATE(created_at) <= ?";
                    $params_array[] = $date_to;
                }
                
                // Get total count
                $stmt = $pdo->prepare($count_sql);
                $stmt->execute($params_array);
                $total = $stmt->fetchColumn();
                
                // Add sorting and pagination
                $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
                $params_array[] = $limit;
                $params_array[] = $offset;
                
                // Execute query
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params_array);
                $bookings = $stmt->fetchAll();
                
                $response['success'] = true;
                $response['data'] = [
                    'bookings' => $bookings,
                    'pagination' => [
                        'current_page' => $page,
                        'per_page' => $limit,
                        'total' => (int)$total,
                        'total_pages' => ceil($total / $limit)
                    ]
                ];
            }
            break;
            
        case 'POST':
            // POST /api/bookings - Create new booking (public)
            // POST /api/bookings - Create new booking (public)
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // If no JSON input, try POST data
            if (!$input) {
                $input = $_POST;
            }
            
            // Validate input
            $errors = validateBookingInput($input);
            
            if (!empty($errors)) {
                http_response_code(400);
                $response['errors'] = $errors;
                $response['message'] = 'Validation failed';
                break;
            }
            
            // Check for duplicate bookings (optional)
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM bookings 
                WHERE phone = ? AND service_type = ? 
                AND status IN ('Pending', 'Confirmed')
                AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stmt->execute([$input['phone'], $input['service_type']]);
            $recent_count = $stmt->fetchColumn();
            
            if ($recent_count > 0) {
                http_response_code(429);
                $response['message'] = 'You already have a pending booking. Please wait for it to be processed.';
                break;
            }
            
            // Insert booking
            $stmt = $pdo->prepare("
                INSERT INTO bookings (name, phone, service_type, details, status) 
                VALUES (?, ?, ?, ?, 'Pending')
            ");
            
            $stmt->execute([
                $input['name'],
                $input['phone'],
                $input['service_type'],
                $input['details'] ?? null
            ]);
            
            $booking_id = $pdo->lastInsertId();
            
            // Send confirmation email (if configured)
            $to = isset($input['email']) ? $input['email'] : null;
            if ($to && validateEmail($to)) {
                $subject = "Booking Confirmation - Shiatech";
                $message = "Dear {$input['name']},\n\n";
                $message .= "Thank you for booking with Shiatech. Your booking reference is #" . str_pad($booking_id, 5, '0', STR_PAD_LEFT) . ".\n\n";
                $message .= "Service: {$input['service_type']}\n";
                $message .= "Status: Pending\n\n";
                $message .= "We will contact you shortly to confirm your booking.\n\n";
                $message .= "Best regards,\nShiatech Team";
                
                // Uncomment in production
                // mail($to, $subject, $message);
            }
            
            $response['success'] = true;
            $response['message'] = 'Booking created successfully';
            $response['data'] = [
                'id' => $booking_id,
                'reference' => str_pad($booking_id, 5, '0', STR_PAD_LEFT)
            ];
            http_response_code(201);
            break;
            
        case 'PUT':
            // PUT /api/bookings/{id} - Update booking status
            // Requires authentication
            
            if (!authenticate($pdo)) {
                http_response_code(401);
                $response['message'] = 'Unauthorized';
                break;
            }
            
            // Get booking ID from URL
            if (!isset($path_parts[array_search('api', $path_parts) + 2]) || !is_numeric($path_parts[array_search('api', $path_parts) + 2])) {
                http_response_code(400);
                $response['message'] = 'Booking ID required';
                break;
            }
            
            $booking_id = (int)$path_parts[array_search('api', $path_parts) + 2];
            
            // Check if booking exists
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            $existing_booking = $stmt->fetch();
            
            if (!$existing_booking) {
                http_response_code(404);
                $response['message'] = 'Booking not found';
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate status
            if (!isset($input['status'])) {
                http_response_code(400);
                $response['message'] = 'Status is required';
                break;
            }
            
            $allowed_statuses = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
            if (!in_array($input['status'], $allowed_statuses)) {
                http_response_code(400);
                $response['message'] = 'Invalid status';
                break;
            }
            
            // Update booking status
            $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
            $stmt->execute([$input['status'], $booking_id]);
            
            // Log activity
            logActivity($pdo, $_SESSION['admin_id'] ?? null, 'api_booking_updated', 
                       "Booking #$booking_id status updated to {$input['status']}");
            
            $response['success'] = true;
            $response['message'] = 'Booking updated successfully';
            break;
            
        case 'DELETE':
            // DELETE /api/bookings/{id} - Delete booking
            // Requires authentication
            
            if (!authenticate($pdo)) {
                http_response_code(401);
                $response['message'] = 'Unauthorized';
                break;
            }
            
            // Get booking ID from URL
            if (!isset($path_parts[array_search('api', $path_parts) + 2]) || !is_numeric($path_parts[array_search('api', $path_parts) + 2])) {
                http_response_code(400);
                $response['message'] = 'Booking ID required';
                break;
            }
            
            $booking_id = (int)$path_parts[array_search('api', $path_parts) + 2];
            
            // Check if booking exists
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            
            if (!$stmt->fetch()) {
                http_response_code(404);
                $response['message'] = 'Booking not found';
                break;
            }
            
            // Delete booking
            $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            
            // Log activity
            logActivity($pdo, $_SESSION['admin_id'] ?? null, 'api_booking_deleted', 
                       "Booking #$booking_id deleted via API");
            
            $response['success'] = true;
            $response['message'] = 'Booking deleted successfully';
            break;
            
        default:
            http_response_code(405);
            $response['message'] = 'Method not allowed';
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Database error';
    $response['errors'][] = $e->getMessage();
} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = 'Server error';
    $response['errors'][] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);

/**
 * Validate booking input
 */
function validateBookingInput($input) {
    $errors = [];
    
    if (empty($input['name'])) {
        $errors['name'] = 'Name is required';
    } elseif (strlen($input['name']) < 2) {
        $errors['name'] = 'Name must be at least 2 characters';
    } elseif (strlen($input['name']) > 150) {
        $errors['name'] = 'Name must not exceed 150 characters';
    }
    
    if (empty($input['phone'])) {
        $errors['phone'] = 'Phone number is required';
    } elseif (!preg_match('/^[0-9+\-\s()]+$/', $input['phone'])) {
        $errors['phone'] = 'Invalid phone number format';
    }
    
    if (empty($input['service_type'])) {
        $errors['service_type'] = 'Service type is required';
    }
    
    if (isset($input['email']) && !empty($input['email']) && !validateEmail($input['email'])) {
        $errors['email'] = 'Invalid email format';
    }
    
    if (isset($input['details']) && strlen($input['details']) > 5000) {
        $errors['details'] = 'Details must not exceed 5000 characters';
    }
    
    return $errors;
}

/**
 * Authenticate API request
 */
function authenticate($pdo) {
    $headers = getallheaders();
    
    // Check for API key in headers
    if (isset($headers['X-API-Key'])) {
        $api_key = $headers['X-API-Key'];
        // In production, validate API key against database
        // For now, check against a constant
        if (defined('API_KEY') && $api_key === API_KEY) {
            return true;
        }
    }
    
    // Check for Authorization header
    if (isset($headers['Authorization'])) {
        $auth = $headers['Authorization'];
        $token = str_replace('Bearer ', '', $auth);
        
        // Simple session-based authentication
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['admin']);
    }
    
    return false;
}
?>