<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $type = $_POST['type'];
    $description = $_POST['description'];
    $url = $_POST['url'];
    $rank = !empty($_POST['rank']) ? (int)$_POST['rank'] : 9999;
    
    $avatar = null;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $avatar = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['avatar']['tmp_name'], '../uploads/' . $avatar);
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO creators (name, type, description, url, avatar, `rank`) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$name, $type, $description, $url, $avatar, $rank]);
    header("Location: creators.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="plus-circle"></i> Add New Creator</h2>
    <a href="creators.php" class="btn">&lt;&lt; Back</a>
</div>

<div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Creator Name</label>
            <input type="text" name="name" required class="form-control">
        </div>

        <div class="form-group">
            <label>Rank Position (1-100, leave blank for unranked)</label>
            <input type="number" name="rank" class="form-control" placeholder="e.g. 1">
        </div>
        
        <div class="form-group">
            <label>Status / Type</label>
            <select name="type" class="form-control">
                <option value="Verified Creator">Verified Creator</option>
                <option value="OG Somniac">OG Somniac</option>
                <option value="Top Contributor">Top Contributor</option>
            </select>
        </div>

        <div class="form-group">
            <label>Description / Bio</label>
            <textarea name="description" required rows="3" class="form-control" placeholder="Short bio about the creator..."></textarea>
        </div>

        <div class="form-group">
            <label>Social Profile URL</label>
            <input type="url" name="url" required class="form-control" placeholder="https://x.com/...">
        </div>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label>Profile Avatar (Image)</label>
            <input type="file" name="avatar" accept="image/*" class="form-control">
        </div>
        
        <button type="submit" class="btn btn-primary">Save Creator</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
