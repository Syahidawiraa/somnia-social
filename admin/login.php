<?php
require_once 'includes/header.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap');

    body {
        margin: 0;
        font-family: 'Outfit', sans-serif;
        background: #000;
        background: radial-gradient(circle at center, #1a1a1a 0%, #000 100%);
        color: #fff;
        overflow: hidden;
    }

    .admin-content {
        padding: 0 !important;
        margin: 0 !important;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    /* Animated background circles */
    .bg-shape {
        position: absolute;
        filter: blur(80px);
        z-index: 0;
        animation: float 10s infinite ease-in-out alternate;
    }
    .shape1 {
        width: 300px;
        height: 300px;
        background: rgba(255, 255, 255, 0.15);
        top: 10%;
        left: 15%;
        border-radius: 50%;
    }
    .shape2 {
        width: 400px;
        height: 400px;
        background: rgba(255, 255, 255, 0.08);
        bottom: 10%;
        right: 15%;
        border-radius: 50%;
        animation-delay: -5s;
    }

    @keyframes float {
        0% { transform: translateY(0) scale(1); }
        100% { transform: translateY(50px) scale(1.1); }
    }

    .login-wrapper {
        position: relative;
        z-index: 10;
        background: rgba(255, 255, 255, 0.03);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 24px;
        padding: 3rem 2.5rem;
        width: 100%;
        max-width: 420px;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8);
        animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
    }

    @keyframes slideUp {
        0% { opacity: 0; transform: translateY(40px); }
        100% { opacity: 1; transform: translateY(0); }
    }

    .login-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .login-header h2 {
        font-size: 2.2rem;
        font-weight: 700;
        margin: 0;
        background: linear-gradient(135deg, #fff 0%, #aaa 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        letter-spacing: -0.5px;
    }

    .login-header p {
        color: rgba(255, 255, 255, 0.5);
        font-size: 0.95rem;
        margin-top: 0.5rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
        position: relative;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-size: 0.85rem;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.7);
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .form-control {
        width: 100%;
        background: rgba(0, 0, 0, 0.4);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: #fff;
        padding: 0.85rem 1rem;
        border-radius: 12px;
        font-size: 1rem;
        font-family: inherit;
        transition: all 0.3s ease;
        box-sizing: border-box;
    }

    .form-control:focus {
        outline: none;
        border-color: #fff;
        background: rgba(255, 255, 255, 0.05);
        box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.15);
    }

    .form-control::placeholder {
        color: rgba(255, 255, 255, 0.3);
    }

    .btn-login {
        width: 100%;
        padding: 0.9rem;
        background: #fff;
        color: #000;
        border: none;
        border-radius: 12px;
        font-size: 1rem;
        font-weight: 700;
        font-family: inherit;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 1rem;
        box-shadow: 0 4px 15px rgba(255, 255, 255, 0.15);
    }

    .btn-login:hover {
        transform: translateY(-2px);
        background: #f0f0f0;
        box-shadow: 0 8px 25px rgba(255, 255, 255, 0.25);
    }

    .btn-login:active {
        transform: translateY(0);
    }

    .alert-glass {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #fff;
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        font-size: 0.9rem;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    .fade-out-up {
        animation: fadeOutUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    
    @keyframes fadeOutUp {
        0% { opacity: 1; transform: translateY(0) scale(1); }
        100% { opacity: 0; transform: translateY(-40px) scale(0.95); filter: blur(10px); }
    }
</style>

<div class="bg-shape shape1"></div>
<div class="bg-shape shape2"></div>

<div class="login-wrapper" id="loginWrapper">
    <div class="login-header">
        <h2>Somnia Admin</h2>
        <p>Access the control center</p>
    </div>
    
    <?php if ($error): ?>
        <div class="alert-glass">
            <i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" id="loginForm">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" class="form-control" placeholder="Enter your username" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
        </div>
        <button type="submit" class="btn-login" id="loginBtn">Execute Login</button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    const loginWrapper = document.getElementById('loginWrapper');

    if(loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // UI Loading state
            const originalText = loginBtn.innerText;
            loginBtn.innerText = 'Authenticating...';
            loginBtn.style.opacity = '0.7';
            loginBtn.style.pointerEvents = 'none';
            
            const formData = new FormData(loginForm);
            
            try {
                const response = await fetch('', {
                    method: 'POST',
                    body: formData,
                    redirect: 'follow'
                });
                
                // If login redirects to index.php, the final URL will contain index.php
                if (response.url.includes('index.php')) {
                    loginBtn.innerText = 'Access Granted!';
                    loginBtn.style.opacity = '1';
                    
                    // Trigger beautiful fade out transition
                    setTimeout(() => {
                        loginWrapper.classList.add('fade-out-up');
                        
                        // Wait for animation to finish then redirect
                        setTimeout(() => {
                            window.location.href = 'index.php';
                        }, 500);
                    }, 300);
                } else {
                    // Invalid login, reload the page content to show PHP error
                    const html = await response.text();
                    document.open();
                    document.write(html);
                    document.close();
                }
            } catch(err) {
                // Fallback
                loginForm.submit();
            }
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
