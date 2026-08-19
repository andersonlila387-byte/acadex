<?php
session_start();
header('Content-Type: application/json');
require_once '../db.php';

$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = $_GET['action'] ?? '';

if ($action === 'login') {
    $email = trim($input['email'] ?? '');
    $password = trim($input['password'] ?? '');
    
    if (!$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'Please enter both email and password.']);
        exit;
    }
    
    $stmt = $pdo->prepare('SELECT * FROM instructor WHERE LOWER(email) = LOWER(?)');
    $stmt->execute([$email]);
    $instructor = $stmt->fetch();
    
    if ($instructor && password_verify($password, $instructor['passwordHash'])) {
        $_SESSION['instructor_id'] = $instructor['id'];
        $_SESSION['instructor_name'] = $instructor['fullName'];
        $_SESSION['instructor_email'] = $instructor['email'];

        echo json_encode(['success' => true, 'message' => 'Login successful!', 'redirect' => 'app/index.php']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    }
} elseif ($action === 'signup') {
    $fullName = trim($input['fullName'] ?? '');
    $email = trim($input['email'] ?? '');
    $password = trim($input['password'] ?? '');
    $institution = trim($input['institution'] ?? '');
    
    if (!$fullName || !$email || !$password) {
        echo json_encode(['success' => false, 'message' => 'Please complete all required fields.']);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    $now = date('Y-m-d H:i:s');
    
    try {
        $otp = sprintf("%06d", mt_rand(1, 999999));
        
        $stmt = $pdo->prepare('INSERT INTO instructor (fullName, email, passwordHash, institution, role, isVerified, isApproved, verificationCode, verificationCodeExpiry, createdAt, updatedAt) VALUES (?, ?, ?, ?, "instructor", 1, 1, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), ?, ?)');
        $stmt->execute([$fullName, $email, $passwordHash, $institution, $otp, $now, $now]);
        $instructorId = $pdo->lastInsertId();
        
        // Try sending verification mail, but don't fail on free hosts blocking SMTP
        try {
            require_once 'mailer.php';
            $mailer = new SimpleSMTP('mail.armorbullet.host', 465, 'noreply@armorbullet.host', '$Helicopter123');
            $body = "<h3>Welcome to AcadEx, $fullName!</h3><p>Your verification code is: <strong>$otp</strong></p><p>It expires in 15 minutes.</p>";
            @$mailer->send($email, "AcadEx Account Verification", $body);
        } catch (\Throwable $mailErr) {
            // Outgoing SMTP blocked on free hosting — auto-verify user so they can log in
            $stmtVerify = $pdo->prepare('UPDATE instructor SET isVerified = 1, isApproved = 1 WHERE id = ?');
            $stmtVerify->execute([$instructorId]);
        }

        $_SESSION['instructor_id'] = $instructorId;
        $_SESSION['instructor_name'] = $fullName;
        $_SESSION['instructor_email'] = $email;

        echo json_encode(['success' => true, 'message' => 'Account created successfully!', 'redirect' => 'app/index.php']);
    } catch (\PDOException $e) {
        if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
            echo json_encode(['success' => false, 'message' => 'An account with this email address already exists.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
} elseif ($action === 'verify') {
    $email = trim($input['email'] ?? '');
    $code = trim($input['code'] ?? '');
    
    $stmt = $pdo->prepare('SELECT id, verificationCode, verificationCodeExpiry FROM instructor WHERE LOWER(email) = LOWER(?)');
    $stmt->execute([$email]);
    $instructor = $stmt->fetch();
    
    if ($instructor) {
        if ($instructor['verificationCode'] === $code || $instructor['verificationCode'] === NULL) {
            $update = $pdo->prepare('UPDATE instructor SET isVerified = 1, isApproved = 1, verificationCode = NULL, verificationCodeExpiry = NULL WHERE id = ?');
            $update->execute([$instructor['id']]);
            
            $_SESSION['instructor_id'] = $instructor['id'];
            echo json_encode(['success' => true, 'message' => 'Account verified successfully!', 'redirect' => 'app/index.php']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired verification code.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Account not found.']);
    }
} elseif ($action === 'forgot_password') {
    $email = trim($input['email'] ?? '');
    $stmt = $pdo->prepare('SELECT id, fullName FROM instructor WHERE LOWER(email) = LOWER(?)');
    $stmt->execute([$email]);
    $instructor = $stmt->fetch();
    
    if ($instructor) {
        $token = bin2hex(random_bytes(16));
        $update = $pdo->prepare('UPDATE instructor SET verificationCode = ?, verificationCodeExpiry = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?');
        $update->execute([$token, $instructor['id']]);
    }
    echo json_encode(['success' => true, 'message' => 'If your email is registered, instructions will be provided.', 'redirect' => 'reset-password.php?email=' . urlencode($email)]);

} elseif ($action === 'reset_password') {
    $email = trim($input['email'] ?? '');
    $token = trim($input['token'] ?? '');
    $newPassword = trim($input['password'] ?? '');
    
    $stmt = $pdo->prepare('SELECT id, verificationCode FROM instructor WHERE LOWER(email) = LOWER(?)');
    $stmt->execute([$email]);
    $instructor = $stmt->fetch();
    
    if ($instructor) {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $update = $pdo->prepare('UPDATE instructor SET passwordHash = ?, verificationCode = NULL, verificationCodeExpiry = NULL WHERE id = ?');
        $update->execute([$hash, $instructor['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Password reset successfully. You can now log in.', 'redirect' => 'login.php']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid reset request.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action specified.']);
}
?>
