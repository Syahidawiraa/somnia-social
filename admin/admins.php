<?php
require_once '../config/db.php';

// Handle all redirect-based actions BEFORE any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$msg = '';

// Add Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $msg = 'error:Username and password are required.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $msg = 'error:Username or email already exists.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
            $stmt->execute([$username, $email, $hashed]);
            $msg = 'success:Admin added successfully.';
        }
    }
}

// Change Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $admin_id = (int)$_POST['admin_id'];
    $new_password = $_POST['new_password'];

    if (empty($new_password)) {
        $msg = 'error:Password cannot be empty.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'admin'");
        $stmt->execute([$hashed, $admin_id]);
        $msg = 'success:Password changed successfully.';
    }
}

// Delete Admin
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    if ($uid !== (int)$_SESSION['admin_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'")->execute([$uid]);
        header('Location: admins.php?msg=success:Admin deleted successfully');
        exit;
    } else {
        header('Location: admins.php?msg=error:You cannot delete yourself');
        exit;
    }
}

require_once 'includes/header.php';

if (isset($_GET['msg'])) {
    $msg = $_GET['msg'];
}

$msg_parts = !empty($msg) ? explode(':', $msg, 2) : [];

// Fetch Admins
$stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' ORDER BY id DESC");
$admins = $stmt->fetchAll();
?>

<div class="admin-header">
    <h2><i data-lucide="shield"></i> Admin Management</h2>
    <span style="color:rgba(255,255,255,0.4); font-size:0.9rem;"><?= count($admins) ?> admins</span>
</div>

<?php if (count($msg_parts) === 2): ?>
    <div class="alert alert-<?= $msg_parts[0] === 'success' ? 'success' : 'error' ?>" style="margin-bottom:1.5rem; padding:1rem; border-radius:4px; background:<?= $msg_parts[0] === 'success' ? 'rgba(0,255,0,0.1)' : 'rgba(255,51,51,0.1)' ?>; color:<?= $msg_parts[0] === 'success' ? '#00ff00' : '#ff3333' ?>; border:1px solid <?= $msg_parts[0] === 'success' ? '#00ff00' : '#ff3333' ?>;">
        <?= htmlspecialchars($msg_parts[1]) ?>
    </div>
<?php endif; ?>

<div style="margin-bottom: 2rem;">
    <button onclick="document.getElementById('addAdminModal').style.display='flex'" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:0.5rem;">
        <i data-lucide="user-plus"></i> Add New Admin
    </button>
</div>

<div class="table-responsive">
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:40px;">ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($admins as $u): ?>
            <tr>
                <td style="color:rgba(255,255,255,0.3); text-align:center;"><?= $u['id'] ?></td>
                <td>
                    <div style="display:flex; align-items:center; gap:1rem;">
                        <div style="width:32px; height:32px; background:#333; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:bold; color:#fff;">
                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                        </div>
                        <strong><?= htmlspecialchars($u['username']) ?></strong>
                    </div>
                </td>
                <td style="color:rgba(255,255,255,0.5);"><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                <td>
                    <div style="display:flex; gap:0.4rem;">
                        <button onclick="openPasswordModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username']) ?>')" class="btn btn-sm btn-outline" title="Change Password">🔑 Password</button>
                        <?php if ($u['id'] != $_SESSION['admin_id']): ?>
                            <a href="admins.php?delete=<?= $u['id'] ?>" class="btn btn-sm" style="background:#ff3333; color:#fff;" onclick="return confirm('Delete this admin?')">🗑 Delete</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($admins) === 0): ?>
            <tr>
                <td colspan="4" style="text-align:center; padding:2rem; color:rgba(255,255,255,0.4);">No admins found.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Admin Modal -->
<div id="addAdminModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; width:90%; max-width:400px; padding:2rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
            <h3 style="margin:0; color:#fff;">Add New Admin</h3>
            <button onclick="document.getElementById('addAdminModal').style.display='none'" style="background:transparent; border:none; color:var(--color-text-muted); cursor:pointer; font-size:1.5rem;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="add_admin" value="1">
            <div style="margin-bottom:1rem;">
                <label style="display:block; margin-bottom:0.5rem; color:var(--color-text-muted);">Username</label>
                <input type="text" name="username" class="form-control" required style="width:100%; padding:0.8rem; background:var(--color-bg); border:1px solid var(--color-border); color:#fff; border-radius:4px;">
            </div>
            <div style="margin-bottom:1rem;">
                <label style="display:block; margin-bottom:0.5rem; color:var(--color-text-muted);">Email (Optional)</label>
                <input type="email" name="email" class="form-control" style="width:100%; padding:0.8rem; background:var(--color-bg); border:1px solid var(--color-border); color:#fff; border-radius:4px;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block; margin-bottom:0.5rem; color:var(--color-text-muted);">Password</label>
                <input type="password" name="password" class="form-control" required style="width:100%; padding:0.8rem; background:var(--color-bg); border:1px solid var(--color-border); color:#fff; border-radius:4px;">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; padding:0.8rem; font-weight:bold;">Create Admin</button>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div id="passwordModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:8px; width:90%; max-width:400px; padding:2rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
            <h3 style="margin:0; color:#fff;">Change Password</h3>
            <button onclick="document.getElementById('passwordModal').style.display='none'" style="background:transparent; border:none; color:var(--color-text-muted); cursor:pointer; font-size:1.5rem;">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="change_password" value="1">
            <input type="hidden" name="admin_id" id="pwd_admin_id" value="">
            <div style="margin-bottom:1rem;">
                <label style="display:block; margin-bottom:0.5rem; color:var(--color-text-muted);">Admin Username</label>
                <input type="text" id="pwd_admin_name" class="form-control" disabled style="width:100%; padding:0.8rem; background:rgba(0,0,0,0.3); border:1px solid var(--color-border); color:#888; border-radius:4px; cursor:not-allowed;">
            </div>
            <div style="margin-bottom:1.5rem;">
                <label style="display:block; margin-bottom:0.5rem; color:var(--color-text-muted);">New Password</label>
                <input type="password" name="new_password" class="form-control" required style="width:100%; padding:0.8rem; background:var(--color-bg); border:1px solid var(--color-border); color:#fff; border-radius:4px;">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; padding:0.8rem; font-weight:bold;">Update Password</button>
        </form>
    </div>
</div>

<script>
function openPasswordModal(id, username) {
    document.getElementById('pwd_admin_id').value = id;
    document.getElementById('pwd_admin_name').value = username;
    document.getElementById('passwordModal').style.display = 'flex';
}
</script>

<?php require_once 'includes/footer.php'; ?>
