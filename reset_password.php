<?php
session_start();
require_once 'config/db.php';

// Ensure the user went through the OTP verification
if (!isset($_SESSION['reset_email']) || empty($_SESSION['reset_verified'])) {
    header("Location: login.php");
    exit;
}

$error = '';
$success = false;
$email = $_SESSION['reset_email'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$hashed_password, $email]);
        
        // Clean up sessions
        unset($_SESSION['reset_email']);
        unset($_SESSION['reset_verified']);
        
        $success = true;
    }
}

$hide_navbar = true;
$hide_footer = true;
require_once 'includes/header.php';
?>

<div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #000; padding: 2rem;">
    <div style="max-width: 400px; width: 100%; background: #111; padding: 2rem; border-radius: 12px; border: 1px solid #333;">
        
        <?php if ($success): ?>
            <div style="text-align: center;">
                <div style="display:inline-flex; align-items:center; justify-content:center; width:64px; height:64px; background:rgba(0,255,204,0.1); color:#00ffcc; border-radius:50%; margin-bottom:1.5rem;">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </div>
                <h2 style="color: #fff; margin-bottom: 1rem;">Password Reset!</h2>
                <p style="color: #888; margin-bottom: 2rem; font-size: 0.95rem;">Your password has been successfully updated. You can now login with your new password.</p>
                <a href="login.php" style="display:block; width:100%; padding:1rem; background:var(--color-primary); color:#000; font-weight:bold; text-align:center; text-decoration:none; border-radius:9999px;">
                    Go to Login
                </a>
            </div>
        <?php else: ?>
            <h2 style="color: #fff; margin-bottom: 0.5rem; text-align:center;">Create New Password</h2>
            <p style="color: #888; text-align: center; margin-bottom: 2rem; font-size: 0.9rem;">Please enter your new password below.</p>
            
            <?php if ($error): ?>
                <div style="background: rgba(255,0,0,0.1); color: #ff4444; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align:center; border: 1px solid rgba(255,0,0,0.2);">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div style="margin-bottom: 1rem;">
                    <input type="password" name="password" placeholder="New Password" required style="width: 100%; padding: 1rem; border-radius: 8px; background: #222; border: 1px solid #444; color: #fff; font-size: 1rem; outline: none;">
                </div>
                <div style="margin-bottom: 1.5rem;">
                    <input type="password" name="confirm_password" placeholder="Confirm New Password" required style="width: 100%; padding: 1rem; border-radius: 8px; background: #222; border: 1px solid #444; color: #fff; font-size: 1rem; outline: none;">
                </div>
                <button type="submit" style="width: 100%; padding: 1rem; background: var(--color-primary); color: #000; font-weight: bold; font-size: 1.1rem; border: none; border-radius: 9999px; cursor: pointer; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                    Save Password
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
