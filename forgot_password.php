<?php
session_start();
require_once 'config/db.php';
require_once 'config/mail.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = 'Email is required.';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, is_verified FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            if ($user['is_verified'] == 0) {
                $error = 'Your account is not verified yet. Please login to verify first.';
            } else {
                $otp = sprintf("%06d", mt_rand(1, 999999));
                
                $updateStmt = $pdo->prepare("UPDATE users SET otp_code = ? WHERE id = ?");
                $updateStmt->execute([$otp, $user['id']]);
                
                if (sendPasswordResetEmail($email, $user['username'], $otp)) {
                    $_SESSION['reset_email'] = $email;
                    header("Location: verify_password_otp.php");
                    exit;
                } else {
                    $error = "Failed to send OTP. Please check your email configuration.";
                }
            }
        } else {
            // To prevent email enumeration, we could show success even if it fails,
            // but for a better UX let's show an error.
            $error = "No account found with that email address.";
        }
    }
}

$hide_navbar = true;
$hide_footer = true;
require_once 'includes/header.php';
?>

<div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #000; padding: 2rem;">
    <div style="max-width: 400px; width: 100%; background: #111; padding: 2rem; border-radius: 12px; border: 1px solid #333;">
        <h2 style="color: #fff; margin-bottom: 0.5rem; text-align:center;">Forgot Password</h2>
        <p style="color: #888; text-align: center; margin-bottom: 2rem; font-size: 0.9rem;">Enter your email address and we'll send you an OTP to reset your password.</p>
        
        <?php if ($error): ?>
            <div style="background: rgba(255,0,0,0.1); color: #ff4444; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align:center; border: 1px solid rgba(255,0,0,0.2);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom: 1.5rem;">
                <input type="email" name="email" placeholder="Email Address" required style="width: 100%; padding: 1rem; border-radius: 8px; background: #222; border: 1px solid #444; color: #fff; font-size: 1rem; outline: none;">
            </div>
            <button type="submit" style="width: 100%; padding: 1rem; background: var(--color-primary); color: #000; font-weight: bold; font-size: 1.1rem; border: none; border-radius: 9999px; cursor: pointer; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                Send Reset Code
            </button>
            <div style="text-align: center; margin-top: 1.5rem;">
                <a href="login.php" style="color: var(--color-text-muted); text-decoration: none; font-size: 0.9rem;">Back to Login</a>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
