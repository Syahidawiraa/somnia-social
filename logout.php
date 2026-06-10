<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset all session variables
$_SESSION = array();

// Destroy the session on server
session_destroy();

// Force delete cookies from PHP
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, 
        $params["path"], $params["domain"], 
        $params["secure"], $params["httponly"]
    );
}
setcookie("PHPSESSID", "", time() - 3600, "/");
setcookie("PHPSESSID", "", time() - 3600, "/", $_SERVER['HTTP_HOST'] ?? "");

// Prevent caching of this script
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out - Somnia News</title>
    <style>
        body {
            background-color: #0a0a0f;
            color: #00ffcc;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            font-family: 'Inter', sans-serif;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .loader {
            border: 3px solid rgba(0, 255, 204, 0.2);
            border-top: 3px solid #00ffcc;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div style="text-align: center;">
        <div class="loader"></div>
        <div>Terminating Session...</div>
    </div>
    
    <script>
        // Premium Client-Side Wipe
        try {
            // 1. Clear Local & Session Storage
            localStorage.clear();
            sessionStorage.clear();
            
            // 2. Clear all visible cookies in JS
            document.cookie.split(";").forEach(function(c) { 
                var cookieName = c.split("=")[0].trim();
                document.cookie = cookieName + "=;expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/";
            });
        } catch(e) {
            console.error("Wipe error", e);
        }
        
        // 3. Hard redirect to login with Cache-Buster
        setTimeout(function() {
            window.location.replace("login.php?v=" + new Date().getTime());
        }, 800); // 800ms delay to show the nice animation and ensure async wiping completes
    </script>
</body>
</html>
