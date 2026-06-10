<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['verify_email'])) {
    header("Location: register.php");
    exit;
}

$email = $_SESSION['verify_email'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['otp'])) {
        $otp = trim($_POST['otp']);
        
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? AND otp_code = ? AND is_verified = 0");
        $stmt->execute([$email, $otp]);
        $user = $stmt->fetch();
        
        if ($user) {
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            unset($_SESSION['verify_email']);
            
            header("Location: onboarding.php");
            exit;
        } else {
            $error = "Invalid or expired OTP code.";
        }
    } elseif (isset($_POST['resend'])) {
        $otp_code = sprintf("%06d", mt_rand(1, 999999));
        $stmt = $pdo->prepare("UPDATE users SET otp_code = ? WHERE email = ? AND is_verified = 0");
        $stmt->execute([$otp_code, $email]);
        
        // Fetch username to resend
        $stmt = $pdo->prepare("SELECT username FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $username = $stmt->fetchColumn();
        
        require_once 'config/mail.php';
        sendOTPEmail($email, $username, $otp_code);
        $success = "A new OTP has been sent to your email.";
    }
}

$hide_footer = true;
$hide_navbar = true;
require_once 'includes/header.php';
?>

<style>
.auth-split-layout {
    display: flex;
    min-height: 100vh;
    background: #000;
}
.auth-left {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 2rem;
    padding-top: 15vh;
}
.auth-form-wrapper {
    max-width: 450px;
    width: 100%;
}
.auth-form-wrapper h1 {
    font-size: 3rem;
    font-weight: 800;
    margin-bottom: 1rem;
    color: #e7e9ea;
}
.auth-form-wrapper p {
    color: #71767b;
    margin-bottom: 2rem;
    line-height: 1.5;
}
.form-control {
    width: 100%;
    padding: 1.2rem 1rem;
    font-size: 1.5rem;
    text-align: center;
    letter-spacing: 0.5rem;
    background: transparent;
    border: 1px solid #333;
    border-radius: 4px;
    color: #fff;
    transition: border-color 0.2s;
    margin-bottom: 1.5rem;
}
.form-control:focus {
    border-color: var(--color-primary);
    outline: none;
}
.btn-block {
    display: block;
    width: 100%;
    text-align: center;
    padding: 1rem;
    font-size: 1.1rem;
    font-weight: bold;
    border-radius: 9999px;
    background: var(--color-primary);
    color: #000;
    border: none;
    cursor: pointer;
}
.btn-resend {
    background: transparent;
    border: 1px solid #333;
    color: #fff;
    margin-top: 1rem;
}
</style>

<div class="auth-split-layout">
    <div class="auth-left">
        <div class="auth-form-wrapper">
            <h1>Verify your email</h1>
            <p>We sent a 6-digit verification code to <strong><?= htmlspecialchars($email) ?></strong>.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error" style="background:rgba(255,51,51,0.1); border:1px solid #ff3333; color:#ff3333; padding:1rem; border-radius:4px; margin-bottom:1rem;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success" style="background:rgba(0,255,0,0.1); border:1px solid #00ff00; color:#00ff00; padding:1rem; border-radius:4px; margin-bottom:1rem;">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="text" name="otp" class="form-control" placeholder="000000" maxlength="6" pattern="\d{6}" required autocomplete="off">
                <button type="submit" class="btn btn-block">Verify</button>
            </form>
            
            <form method="POST" action="">
                <input type="hidden" name="resend" value="1">
                <button type="submit" class="btn btn-block btn-resend">Resend Code</button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
