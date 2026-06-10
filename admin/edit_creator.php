<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if (!isset($_GET['id'])) {
    header("Location: creators.php");
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    header("Location: creators.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $roles = $_POST['roles'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE users SET roles = ? WHERE id = ?");
    $stmt->execute([$roles, $id]);
    header("Location: creators.php?msg=updated");
    exit;
}

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="edit"></i> Edit Creator Roles</h2>
    <a href="creators.php" class="btn">&lt;&lt; Back</a>
</div>

<div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
    <form action="" method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" disabled class="form-control" value="<?= htmlspecialchars($user['username']) ?>">
            <small style="color:var(--color-text-muted);">Username cannot be changed here.</small>
        </div>

        <div class="form-group">
            <label>Roles / Badges</label>
            <input type="text" name="roles" class="form-control" value="<?= htmlspecialchars($user['roles'] ?? '') ?>" placeholder="e.g. OG Somniac, Top Contributor">
            <small style="color:var(--color-text-muted);">Separate multiple roles with a comma. Examples: OG Somniac, Top Contributor</small>
        </div>
        
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
