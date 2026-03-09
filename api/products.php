<?php
// api/products.php
// RESTful API for products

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
            // GET /api/products - Get all products
            // GET /api/products/{id} - Get single product
            // GET /api/products?category=laptops - Filter by category
            // GET /api/products?search=keyword - Search products
            // GET /api/products?limit=10&page=1 - Pagination
            
            if (isset($path_parts[array_search('api', $path_parts) + 2]) && is_numeric($path_parts[array_search('api', $path_parts) + 2])) {
                // Get single product by ID
                $product_id = (int)$path_parts[array_search('api', $path_parts) + 2];
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                
                if ($product) {
                    // Add full image URL
                    if ($product['image']) {
                        $product['image_url'] = SITE_URL . '/uploads/' . $product['image'];
                    }
                    
                    $response['success'] = true;
                    $response['data'] = $product;
                } else {
                    http_response_code(404);
                    $response['message'] = 'Product not found';
                }
            } else {
                // Get all products with filters
                $page = isset($params['page']) ? (int)$params['page'] : 1;
                $limit = isset($params['limit']) ? (int)$params['limit'] : ITEMS_PER_PAGE;
                $offset = ($page - 1) * $limit;
                $category = isset($params['category']) ? $params['category'] : '';
                $search = isset($params['search']) ? $params['search'] : '';
                $min_price = isset($params['min_price']) ? (float)$params['min_price'] : 0;
                $max_price = isset($params['max_price']) ? (float)$params['max_price'] : 0;
                $in_stock = isset($params['in_stock']) ? filter_var($params['in_stock'], FILTER_VALIDATE_BOOLEAN) : false;
                $sort = isset($params['sort']) ? $params['sort'] : 'created_at';
                $order = isset($params['order']) ? strtoupper($params['order']) : 'DESC';
                
                // Validate sort field
                $allowed_sorts = ['id', 'name', 'price', 'stock', 'created_at'];
                if (!in_array($sort, $allowed_sorts)) {
                    $sort = 'created_at';
                }
                
                // Validate order
                if (!in_array($order, ['ASC', 'DESC'])) {
                    $order = 'DESC';
                }
                
                // Build query
                $sql = "SELECT * FROM products WHERE 1=1";
                $count_sql = "SELECT COUNT(*) FROM products WHERE 1=1";
                $params_array = [];
                
                if (!empty($category)) {
                    $sql .= " AND category = ?";
                    $count_sql .= " AND category = ?";
                    $params_array[] = $category;
                }
                
                if (!empty($search)) {
                    $sql .= " AND (name LIKE ? OR description LIKE ?)";
                    $count_sql .= " AND (name LIKE ? OR description LIKE ?)";
                    $search_term = "%$search%";
                    $params_array[] = $search_term;
                    $params_array[] = $search_term;
                }
                
                if ($min_price > 0) {
                    $sql .= " AND price >= ?";
                    $count_sql .= " AND price >= ?";
                    $params_array[] = $min_price;
                }
                
                if ($max_price > 0) {
                    $sql .= " AND price <= ?";
                    $count_sql .= " AND price <= ?";
                    $params_array[] = $max_price;
                }
                
                if ($in_stock) {
                    $sql .= " AND stock > 0";
                    $count_sql .= " AND stock > 0";
                }
                
                // Get total count
                $stmt = $pdo->prepare($count_sql);
                $stmt->execute($params_array);
                $total = $stmt->fetchColumn();
                
                // Add sorting and pagination
                $sql .= " ORDER BY $sort $order LIMIT ? OFFSET ?";
                $params_array[] = $limit;
                $params_array[] = $offset;
                
                // Execute query
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params_array);
                $products = $stmt->fetchAll();
                
                // Add full image URLs
                foreach ($products as &$product) {
                    if ($product['image']) {
                        $product['image_url'] = SITE_URL . '/uploads/' . $product['image'];
                    }
                }
                
                $response['success'] = true;
                $response['data'] = [
                    'products' => $products,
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
            // POST /api/products - Create new product
            // Requires authentication
            if (!authenticate($pdo)) {
                http_response_code(401);
                $response['message'] = 'Unauthorized';
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate input
            $errors = validateProductInput($input);
            
            if (!empty($errors)) {
                http_response_code(400);
                $response['errors'] = $errors;
                $response['message'] = 'Validation failed';
                break;
            }
            
            // Handle image upload if present
            $image_name = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_result = uploadFile($_FILES['image']);
                if ($upload_result['success']) {
                    $image_name = $upload_result['filename'];
                } else {
                    http_response_code(400);
                    $response['message'] = $upload_result['message'];
                    break;
                }
            }
            
            // Insert product
            $stmt = $pdo->prepare("
                INSERT INTO products (name, category, description, price, stock, image) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $input['name'],
                $input['category'],
                $input['description'] ?? null,
                $input['price'],
                $input['stock'] ?? 0,
                $image_name
            ]);
            
            $product_id = $pdo->lastInsertId();
            
            // Log activity
            logActivity($pdo, $_SESSION['admin_id'] ?? null, 'api_product_created', "Product created via API: {$input['name']}");
            
            $response['success'] = true;
            $response['message'] = 'Product created successfully';
            $response['data'] = ['id' => $product_id];
            http_response_code(201);
            break;
            
        case 'PUT':
            // PUT /api/products/{id} - Update product
            // Requires authentication
            if (!authenticate($pdo)) {
                http_response_code(401);
                $response['message'] = 'Unauthorized';
                break;
            }
            
            // Get product ID from URL
            if (!isset($path_parts[array_search('api', $path_parts) + 2]) || !is_numeric($path_parts[array_search('api', $path_parts) + 2])) {
                http_response_code(400);
                $response['message'] = 'Product ID required';
                break;
            }
            
            $product_id = (int)$path_parts[array_search('api', $path_parts) + 2];
            
            // Check if product exists
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $existing_product = $stmt->fetch();
            
            if (!$existing_product) {
                http_response_code(404);
                $response['message'] = 'Product not found';
                break;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Validate input (partial updates allowed)
            $errors = validateProductInput($input, true);
            
            if (!empty($errors)) {
                http_response_code(400);
                $response['errors'] = $errors;
                $response['message'] = 'Validation failed';
                break;
            }
            
            // Build update query dynamically
            $update_fields = [];
            $update_params = [];
            
            $allowed_fields = ['name', 'category', 'description', 'price', 'stock'];
            foreach ($allowed_fields as $field) {
                if (isset($input[$field])) {
                    $update_fields[] = "$field = ?";
                    $update_params[] = $input[$field];
                }
            }
            
            if (empty($update_fields)) {
                http_response_code(400);
                $response['message'] = 'No fields to update';
                break;
            }
            
            // Add product ID to params
            $update_params[] = $product_id;
            
            // Execute update
            $sql = "UPDATE products SET " . implode(', ', $update_fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($update_params);
            
            // Log activity
            logActivity($pdo, $_SESSION['admin_id'] ?? null, 'api_product_updated', "Product updated via API ID: $product_id");
            
            $response['success'] = true;
            $response['message'] = 'Product updated successfully';
            break;
            
        case 'DELETE':
            // DELETE /api/products/{id} - Delete product
            // Requires authentication
            if (!authenticate($pdo)) {
                http_response_code(401);
                $response['message'] = 'Unauthorized';
                break;
            }
            
            // Get product ID from URL
            if (!isset($path_parts[array_search('api', $path_parts) + 2]) || !is_numeric($path_parts[array_search('api', $path_parts) + 2])) {
                http_response_code(400);
                $response['message'] = 'Product ID required';
                break;
            }
            
            $product_id = (int)$path_parts[array_search('api', $path_parts) + 2];
            
            // Check if product exists and get image name
            $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            $product = $stmt->fetch();
            
            if (!$product) {
                http_response_code(404);
                $response['message'] = 'Product not found';
                break;
            }
            
            // Delete product image if exists
            if ($product['image']) {
                deleteFile($product['image']);
            }
            
            // Delete product
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$product_id]);
            
            // Log activity
            logActivity($pdo, $_SESSION['admin_id'] ?? null, 'api_product_deleted', "Product deleted via API ID: $product_id");
            
            $response['success'] = true;
            $response['message'] = 'Product deleted successfully';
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
 * Validate product input
 */
function validateProductInput($input, $partial = false) {
    $errors = [];
    
    if (!$partial || isset($input['name'])) {
        if (empty($input['name'])) {
            $errors['name'] = 'Product name is required';
        } elseif (strlen($input['name']) < 3) {
            $errors['name'] = 'Product name must be at least 3 characters';
        } elseif (strlen($input['name']) > 255) {
            $errors['name'] = 'Product name must not exceed 255 characters';
        }
    }
    
    if (!$partial || isset($input['category'])) {
        if (empty($input['category'])) {
            $errors['category'] = 'Category is required';
        }
    }
    
    if (!$partial || isset($input['price'])) {
        if (!isset($input['price']) || $input['price'] === '') {
            $errors['price'] = 'Price is required';
        } elseif (!is_numeric($input['price']) || $input['price'] < 0) {
            $errors['price'] = 'Price must be a positive number';
        }
    }
    
    if (isset($input['stock']) && (!is_numeric($input['stock']) || $input['stock'] < 0)) {
        $errors['stock'] = 'Stock must be a non-negative integer';
    }
    
    if (isset($input['description']) && strlen($input['description']) > 5000) {
        $errors['description'] = 'Description must not exceed 5000 characters';
    }
    
    return $errors;
}

/**
 * Authenticate API request
 */
function authenticate($pdo) {
    $headers = getallheaders();
    
    if (!isset($headers['Authorization'])) {
        return false;
    }
    
    $auth = $headers['Authorization'];
    $token = str_replace('Bearer ', '', $auth);
    
    // Simple token validation - in production, use JWT or proper authentication
    // For now, check against admin session or API key
    session_start();
    return isset($_SESSION['admin']);
}
?>