<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif ($password !== $password_confirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id, is_verified FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser && $existingUser['is_verified'] == 1) {
            $error = "Username or Email is already taken and verified.";
        } else {
            $otp_code = sprintf("%06d", mt_rand(1, 999999));
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            if ($existingUser && $existingUser['is_verified'] == 0) {
                // Update existing unverified account
                $stmt = $pdo->prepare("UPDATE users SET password = ?, otp_code = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $otp_code, $existingUser['id']]);
            } else {
                // Insert new unverified account
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, is_verified, otp_code) VALUES (?, ?, ?, 0, ?)");
                $stmt->execute([$username, $email, $hashed_password, $otp_code]);
            }
            
            // Send OTP Email
            require_once 'config/mail.php';
            sendOTPEmail($email, $username, $otp_code);
            
            $_SESSION['verify_email'] = $email;
            header("Location: verify_otp.php");
            exit;
        }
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
.auth-right {
    flex: 1;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 2rem;
}
.giant-logo {
    font-size: clamp(10rem, 30vw, 35rem);
    font-weight: 900;
    line-height: 1;
    color: transparent;
    -webkit-text-stroke: 2px rgba(255, 255, 255, 0.15);
    user-select: none;
    font-family: monospace;
    letter-spacing: -0.05em;
}
.auth-form-wrapper {
    max-width: 450px;
    width: 100%;
}
.auth-form-wrapper h1 {
    font-size: 4.5rem;
    font-weight: 800;
    margin-bottom: 3rem;
    line-height: 1.1;
    letter-spacing: -0.03em;
    color: #e7e9ea;
}
.auth-form-wrapper h2 {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 2rem;
    color: #e7e9ea;
}
.form-group {
    margin-bottom: 1.5rem;
}
.form-group label {
    display: none;
}
.form-control {
    width: 100%;
    padding: 1.2rem 1rem;
    font-size: 1.1rem;
    background: transparent;
    border: 1px solid #333;
    border-radius: 4px;
    color: #fff;
    transition: border-color 0.2s;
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
    margin-top: 1rem;
    font-size: 1.1rem;
    font-weight: bold;
    border-radius: 9999px; /* Pill shape */
    background: var(--color-primary);
    color: #000;
    border: none;
    cursor: pointer;
    transition: opacity 0.2s;
}
.btn-block:hover {
    opacity: 0.9;
}
.btn-block:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.divider {
    display: flex;
    align-items: center;
    text-align: center;
    margin: 1.5rem 0;
    color: #71767b;
}
.divider::before, .divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #333;
}
.divider::before { margin-right: .5em; }
.divider::after { margin-left: .5em; }
.auth-links {
    margin-top: 2rem;
    font-size: 1rem;
    color: #71767b;
}
.auth-links a {
    color: var(--color-primary);
    text-decoration: none;
}
.auth-links a:hover {
    text-decoration: underline;
}
.password-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}
.password-wrapper input {
    padding-right: 3.5rem;
}
.toggle-password {
    position: absolute;
    right: 1rem;
    background: none;
    border: none;
    color: #71767b;
    cursor: pointer;
    font-size: 0.9rem;
    padding: 0;
}
.toggle-password:hover {
    color: #e7e9ea;
}

@media (max-width: 1000px) {
    .auth-split-layout {
        flex-direction: column-reverse;
        padding-top: 2rem;
    }
    .auth-right {
        padding: 0;
        min-height: 20vh;
    }
    .giant-logo {
        font-size: 8rem;
    }
    .auth-form-wrapper h1 {
        font-size: 3rem;
        margin-bottom: 2rem;
    }
}
</style>

<div class="auth-split-layout">
    <div class="auth-left">
        <div class="auth-form-wrapper">
            <h1>Welcome to Somnia Social.</h1>
            <h2>Start your journey.</h2>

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

            <form method="POST" action="" id="registerForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" placeholder="Username" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="Email address" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                        <button type="button" class="toggle-password" data-target="password">Show</button>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" placeholder="Confirm password" required>
                        <button type="button" class="toggle-password" data-target="password_confirm">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-block" id="registerBtn" disabled>Create account</button>
            </form>

            <div class="divider">or</div>

            <div class="auth-links">
                Already have an account? <a href="login.php">Sign in</a>
            </div>
        </div>
    </div>
    <div class="auth-right">
        <div class="giant-logo">{s}</div>
    </div>
</div>

<script>
(function() {
    const form = document.getElementById('registerForm');
    const btn = document.getElementById('registerBtn');
    const inputs = form.querySelectorAll('input[required]');

    if (form && btn) {
        function checkInputs() {
            let allFilled = true;
            inputs.forEach(input => {
                if (input.value.trim() === '') allFilled = false;
            });
            btn.disabled = !allFilled;
        }
        inputs.forEach(input => input.addEventListener('input', checkInputs));
        checkInputs();
    }

    const toggleBtns = document.querySelectorAll('.toggle-password');
    toggleBtns.forEach(tbtn => {
        tbtn.addEventListener('click', function(e) {
            e.preventDefault();
            const targetInput = document.getElementById(this.getAttribute('data-target'));
            if (targetInput) {
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    this.textContent = 'Hide';
                } else {
                    targetInput.type = 'password';
                    this.textContent = 'Show';
                }
            }
        });
    });
})();
</script>

<?php require_once 'includes/footer.php'; ?>
