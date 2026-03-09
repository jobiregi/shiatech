<?php
header('Content-Type: application/json');

include 'includes/db.php';
include 'config/config.php';
include 'utils/helpers.php';

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    if(filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            // Check if already subscribed
            $stmt = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = ?");
            $stmt->execute([$email]);
            
            if($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Email already subscribed']);
            } else {
                // Add to subscribers
                $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email, status, verified) VALUES (?, 'active', 0)");
                $stmt->execute([$email]);
                
                echo json_encode(['success' => true, 'message' => 'Successfully subscribed!']);
            }
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    }
} elseif($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Regular form submission - redirect to thank you
    header("Location: thank-you.php?type=subscription");
    exit;
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>