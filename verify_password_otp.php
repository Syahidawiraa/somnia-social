<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit;
}

$error = '';
$email = $_SESSION['reset_email'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $otp = trim($_POST['otp']);
    
    if (empty($otp)) {
        $error = 'Please enter the OTP code.';
    } else {
        $stmt = $pdo->prepare("SELECT id, otp_code FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && $user['otp_code'] === $otp) {
            // OTP is correct
            $pdo->prepare("UPDATE users SET otp_code = NULL WHERE id = ?")->execute([$user['id']]);
            
            $_SESSION['reset_verified'] = true;
            header("Location: reset_password.php");
            exit;
        } else {
            $error = "Invalid OTP code. Please try again.";
        }
    }
}

$hide_navbar = true;
$hide_footer = true;
require_once 'includes/header.php';
?>

<div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #000; padding: 2rem;">
    <div style="max-width: 400px; width: 100%; background: #111; padding: 2rem; border-radius: 12px; border: 1px solid #333;">
        <h2 style="color: #fff; margin-bottom: 0.5rem; text-align:center;">Enter Reset Code</h2>
        <p style="color: #888; text-align: center; margin-bottom: 2rem; font-size: 0.9rem;">
            We've sent a 6-digit code to <br>
            <strong style="color: #fff;"><?= htmlspecialchars($email) ?></strong>
        </p>
        
        <?php if ($error): ?>
            <div style="background: rgba(255,0,0,0.1); color: #ff4444; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; text-align:center; border: 1px solid rgba(255,0,0,0.2);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="margin-bottom: 1.5rem;">
                <input type="text" name="otp" placeholder="000000" required maxlength="6" pattern="\d{6}" style="width: 100%; padding: 1rem; border-radius: 8px; background: #222; border: 1px solid #444; color: #fff; font-size: 1.5rem; letter-spacing: 10px; text-align: center; outline: none;">
            </div>
            <button type="submit" style="width: 100%; padding: 1rem; background: var(--color-primary); color: #000; font-weight: bold; font-size: 1.1rem; border: none; border-radius: 9999px; cursor: pointer; transition: opacity 0.2s;" onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                Verify Code
            </button>
            <div style="text-align: center; margin-top: 1.5rem;">
                <a href="forgot_password.php" style="color: var(--color-text-muted); text-decoration: none; font-size: 0.9rem;">Didn't receive it? Try again</a>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
