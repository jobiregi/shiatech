<?php
// api/index.php
// API Documentation and Testing Page

require_once '../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shiatech API Documentation</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
            color: #1e293b;
            line-height: 1.6;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }

        .header h1 {
            font-size: 3rem;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .base-url {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            font-family: 'Fira Code', monospace;
            font-size: 1.1rem;
        }

        .base-url span {
            background: #e2e8f0;
            padding: 5px 10px;
            border-radius: 5px;
            color: #667eea;
        }

        .endpoint-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .endpoint-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .endpoint-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .card-header {
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
        }

        .method {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: 600;
            font-size: 0.9rem;
            margin-right: 10px;
        }

        .method.get { background: #dbeafe; color: #1e40af; }
        .method.post { background: #dcfce7; color: #166534; }
        .method.put { background: #fef9c3; color: #854d0e; }
        .method.delete { background: #fee2e2; color: #991b1b; }

        .endpoint {
            font-family: 'Fira Code', monospace;
            font-weight: 500;
        }

        .card-body {
            padding: 20px;
        }

        .description {
            color: #64748b;
            margin-bottom: 15px;
        }

        .parameters {
            margin-top: 15px;
        }

        .parameters h4 {
            font-size: 1rem;
            margin-bottom: 10px;
            color: #475569;
        }

        .param-item {
            font-size: 0.9rem;
            padding: 5px 0;
            border-bottom: 1px dashed #e2e8f0;
        }

        .param-name {
            font-weight: 600;
            color: #667eea;
        }

        .param-type {
            color: #10b981;
            font-size: 0.8rem;
            margin-left: 5px;
        }

        .param-required {
            color: #ef4444;
            font-size: 0.8rem;
            margin-left: 5px;
        }

        .example {
            margin-top: 20px;
            background: #1e293b;
            border-radius: 8px;
            overflow: hidden;
        }

        .example-header {
            background: #0f172a;
            padding: 10px 15px;
            color: #e2e8f0;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .example-body {
            padding: 15px;
            color: #a5f3fc;
            font-family: 'Fira Code', monospace;
            font-size: 0.85rem;
            overflow-x: auto;
        }

        .response-codes {
            margin-top: 15px;
            font-size: 0.9rem;
        }

        .code {
            display: inline-block;
            padding: 2px 8px;
            background: #e2e8f0;
            border-radius: 4px;
            font-family: 'Fira Code', monospace;
            margin-right: 10px;
        }

        .test-section {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 40px;
        }

        .test-section h2 {
            margin-bottom: 20px;
        }

        .test-form {
            display: grid;
            gap: 20px;
        }

        .form-group {
            display: grid;
            gap: 8px;
        }

        .form-group label {
            font-weight: 500;
            color: #475569;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Fira Code', monospace;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .response {
            margin-top: 20px;
            padding: 20px;
            background: #1e293b;
            border-radius: 8px;
            color: #a5f3fc;
            font-family: 'Fira Code', monospace;
            white-space: pre-wrap;
        }

        .auth-warning {
            background: #fffbeb;
            border: 1px solid #fbbf24;
            color: #92400e;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }

            .endpoint-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-code"></i> Shiatech API</h1>
        <p>RESTful API for products and bookings</p>
    </div>

    <div class="container">
        <div class="base-url">
            <strong>Base URL:</strong> <span><?php echo SITE_URL; ?>/api/</span>
        </div>

        <div class="auth-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Authentication:</strong> Admin endpoints require authentication via session or API key.
            Public endpoints are marked accordingly.
        </div>

        <h2 style="margin-bottom: 20px;">Available Endpoints</h2>

        <div class="endpoint-grid">
            <!-- Products API -->
            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method get">GET</span>
                    <span class="endpoint">/products</span>
                </div>
                <div class="card-body">
                    <p class="description">Get all products with optional filters</p>
                    <div class="parameters">
                        <h4>Query Parameters:</h4>
                        <div class="param-item">
                            <span class="param-name">category</span>
                            <span class="param-type">string</span>
                            <span>Filter by category</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">search</span>
                            <span class="param-type">string</span>
                            <span>Search products</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">page</span>
                            <span class="param-type">integer</span>
                            <span>Page number</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">limit</span>
                            <span class="param-type">integer</span>
                            <span>Items per page</span>
                        </div>
                    </div>
                    <div class="response-codes">
                        <span class="code">200</span> Success
                        <span class="code">500</span> Server Error
                    </div>
                </div>
            </div>

            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method get">GET</span>
                    <span class="endpoint">/products/{id}</span>
                </div>
                <div class="card-body">
                    <p class="description">Get a single product by ID</p>
                    <div class="parameters">
                        <h4>Path Parameters:</h4>
                        <div class="param-item">
                            <span class="param-name">id</span>
                            <span class="param-type">integer</span>
                            <span class="param-required">required</span>
                            <span>Product ID</span>
                        </div>
                    </div>
                    <div class="response-codes">
                        <span class="code">200</span> Success
                        <span class="code">404</span> Not Found
                    </div>
                </div>
            </div>

            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method post">POST</span>
                    <span class="endpoint">/products</span>
                </div>
                <div class="card-body">
                    <p class="description">Create a new product (Admin only)</p>
                    <div class="parameters">
                        <h4>Request Body:</h4>
                        <div class="param-item">
                            <span class="param-name">name</span>
                            <span class="param-type">string</span>
                            <span class="param-required">required</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">category</span>
                            <span class="param-type">string</span>
                            <span class="param-required">required</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">price</span>
                            <span class="param-type">float</span>
                            <span class="param-required">required</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">stock</span>
                            <span class="param-type">integer</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method put">PUT</span>
                    <span class="endpoint">/products/{id}</span>
                </div>
                <div class="card-body">
                    <p class="description">Update a product (Admin only)</p>
                    <div class="parameters">
                        <h4>Path Parameters:</h4>
                        <div class="param-item">
                            <span class="param-name">id</span>
                            <span class="param-type">integer</span>
                            <span class="param-required">required</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method delete">DELETE</span>
                    <span class="endpoint">/products/{id}</span>
                </div>
                <div class="card-body">
                    <p class="description">Delete a product (Admin only)</p>
                    <div class="parameters">
                        <h4>Path Parameters:</h4>
                        <div class="param-item">
                            <span class="param-name">id</span>
                            <span class="param-type">integer</span>
                            <span class="param-required">required</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bookings API -->
            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method get">GET</span>
                    <span class="endpoint">/bookings/public</span>
                </div>
                <div class="card-body">
                    <p class="description">Public endpoint to check booking status by phone</p>
                    <div class="parameters">
                        <h4>Query Parameters:</h4>
                        <div class="param-item">
                            <span class="param-name">phone</span>
                            <span class="param-type">string</span>
                            <span class="param-required">required</span>
                            <span>Phone number used for booking</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method post">POST</span>
                    <span class="endpoint">/bookings</span>
                </div>
                <div class="card-body">
                    <p class="description">Create a new booking (Public)</p>
                    <div class="parameters">
                        <h4>Request Body:</h4>
                        <div class="param-item">
                            <span class="param-name">name</span>
                            <span class="param-type">string</span>
                            <span class="param-required">required</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">phone</span>
                            <span class="param-type">string</span>
                            <span class="param-required">required</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">service_type</span>
                            <span class="param-type">string</span>
                            <span class="param-required">required</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">email</span>
                            <span class="param-type">string</span>
                        </div>
                    </div>
                    <div class="example">
                        <div class="example-header">Example Request</div>
                        <div class="example-body">
{
    "name": "John Doe",
    "phone": "+1234567890",
    "service_type": "Repairs & Maintenance",
    "details": "Laptop screen repair needed"
}
                        </div>
                    </div>
                </div>
            </div>

            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method get">GET</span>
                    <span class="endpoint">/bookings</span>
                </div>
                <div class="card-body">
                    <p class="description">Get all bookings (Admin only)</p>
                    <div class="parameters">
                        <h4>Query Parameters:</h4>
                        <div class="param-item">
                            <span class="param-name">status</span>
                            <span class="param-type">string</span>
                            <span>Filter by status</span>
                        </div>
                        <div class="param-item">
                            <span class="param-name">service</span>
                            <span class="param-type">string</span>
                            <span>Filter by service</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="endpoint-card">
                <div class="card-header">
                    <span class="method put">PUT</span>
                    <span class="endpoint">/bookings/{id}</span>
                </div>
                <div class="card-body">
                    <p class="description">Update booking status (Admin only)</p>
                    <div class="parameters">
                        <h4>Path Parameters:</h4>
                        <div class="param-item">
                            <span class="param-name">id</span>
                            <span class="param-type">integer</span>
                            <span class="param-required">required</span>
                        </div>
                        <h4>Request Body:</h4>
                        <div class="param-item">
                            <span class="param-name">status</span>
                            <span class="param-type">string</span>
                            <span class="param-required">required</span>
                            <span>Pending, Confirmed, Completed, Cancelled</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- API Test Section -->
        <div class="test-section">
            <h2><i class="fas fa-flask"></i> API Test Console</h2>
            
            <div class="test-form">
                <div class="form-group">
                    <label>Endpoint</label>
                    <select id="endpoint">
                        <optgroup label="Products">
                            <option value="products">GET /products</option>
                            <option value="products/1">GET /products/1</option>
                            <option value="products">POST /products (Admin)</option>
                            <option value="products/1">PUT /products/1 (Admin)</option>
                            <option value="products/1">DELETE /products/1 (Admin)</option>
                        </optgroup>
                        <optgroup label="Bookings">
                            <option value="bookings/public">GET /bookings/public?phone=</option>
                            <option value="bookings">POST /bookings</option>
                            <option value="bookings">GET /bookings (Admin)</option>
                            <option value="bookings/1">PUT /bookings/1 (Admin)</option>
                        </optgroup>
                    </select>
                </div>

                <div class="form-group">
                    <label>Method</label>
                    <select id="method">
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Request Body (JSON)</label>
                    <textarea id="requestBody" rows="6" placeholder='{"key": "value"}'></textarea>
                </div>

                <button class="btn" onclick="testAPI()">
                    <i class="fas fa-play"></i> Send Request
                </button>

                <div class="response" id="response">
                    Response will appear here...
                </div>
            </div>
        </div>
    </div>

    <script>
        function testAPI() {
            const endpoint = document.getElementById('endpoint').value;
            const method = document.getElementById('method').value;
            const body = document.getElementById('requestBody').value;
            const responseDiv = document.getElementById('response');
            
            let url = '<?php echo SITE_URL; ?>/api/' + endpoint;
            let options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                }
            };
            
            if (body && (method === 'POST' || method === 'PUT')) {
                options.body = body;
            }
            
            responseDiv.innerHTML = 'Sending request...';
            
            fetch(url, options)
                .then(res => res.json())
                .then(data => {
                    responseDiv.innerHTML = JSON.stringify(data, null, 2);
                })
                .catch(err => {
                    responseDiv.innerHTML = 'Error: ' + err.message;
                });
        }
    </script>
    <!-- WhatsApp Floating Button -->
<a href="https://wa.me/<?php echo SITE_WHATSAPP; ?>?text=Hello%20Shiatech%2C%20I%20need%20assistance%20with..." 
   class="whatsapp-float" 
   target="_blank"
   title="Chat with us on WhatsApp">
    <i class="fab fa-whatsapp"></i>
</a>

<!-- Social Share Buttons (add where needed) -->
<div class="social-share-buttons">
    <a href="#" onclick="shareOnFacebook('<?php echo SITE_URL; ?>', '<?php echo SITE_NAME; ?>')" 
       class="social-share-btn facebook" title="Share on Facebook">
        <i class="fab fa-facebook-f"></i>
    </a>
    <a href="#" onclick="shareOnTwitter('<?php echo SITE_URL; ?>', 'Check out <?php echo SITE_NAME; ?>')" 
       class="social-share-btn twitter" title="Share on Twitter">
        <i class="fab fa-twitter"></i>
    </a>
    <a href="#" onclick="shareOnLinkedIn('<?php echo SITE_URL; ?>', '<?php echo SITE_NAME; ?>')" 
       class="social-share-btn linkedin" title="Share on LinkedIn">
        <i class="fab fa-linkedin-in"></i>
    </a>
    <a href="#" onclick="shareOnWhatsApp('Check out <?php echo SITE_NAME; ?>', '<?php echo SITE_URL; ?>')" 
       class="social-share-btn whatsapp" title="Share on WhatsApp">
        <i class="fab fa-whatsapp"></i>
    </a>
</div>
</body>
</html>