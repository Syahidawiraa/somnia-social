<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: projects.php");
    exit;
}
$id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $status = $_POST['status'];
    $url = $_POST['url'];
    $description = $_POST['description'];
    
    $metric_1_label = $_POST['metric_1_label'] ?? null;
    $metric_1_value = $_POST['metric_1_value'] ?? null;
    $metric_2_label = $_POST['metric_2_label'] ?? null;
    $metric_2_value = $_POST['metric_2_value'] ?? null;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                // Delete old image
                $stmt = $pdo->prepare("SELECT image FROM ecosystem_projects WHERE id = ?");
                $stmt->execute([$id]);
                $old_img = $stmt->fetchColumn();
                if ($old_img) @unlink('../uploads/' . $old_img);
                
                $stmt = $pdo->prepare("UPDATE ecosystem_projects SET title=?, category=?, status=?, url=?, description=?, image=?, metric_1_label=?, metric_1_value=?, metric_2_label=?, metric_2_value=?, is_featured=? WHERE id=?");
                $stmt->execute([$title, $category, $status, $url, $description, $new_filename, $metric_1_label, $metric_1_value, $metric_2_label, $metric_2_value, $is_featured, $id]);
            }
        }
    } else {
        $stmt = $pdo->prepare("UPDATE ecosystem_projects SET title=?, category=?, status=?, url=?, description=?, metric_1_label=?, metric_1_value=?, metric_2_label=?, metric_2_value=?, is_featured=? WHERE id=?");
        $stmt->execute([$title, $category, $status, $url, $description, $metric_1_label, $metric_1_value, $metric_2_label, $metric_2_value, $is_featured, $id]);
    }
    
    header("Location: projects.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM ecosystem_projects WHERE id = ?");
$stmt->execute([$id]);
$project = $stmt->fetch();
if (!$project) {
    header("Location: projects.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="edit"></i> Edit Project</h2>
    <a href="projects.php" class="btn">&lt;&lt; Back</a>
</div>

<div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Project Title</label>
            <input type="text" name="title" required class="form-control" value="<?= htmlspecialchars($project['title']) ?>">
        </div>
        
        <div class="form-group">
            <label>Category</label>
            <select name="category" class="form-control">
                <option value="Gaming" <?= $project['category'] == 'Gaming' || $project['category'] == 'Games' ? 'selected' : '' ?>>Gaming</option>
                <option value="AI" <?= $project['category']=='AI'?'selected':'' ?>>AI</option>
                <option value="DeFi" <?= $project['category']=='DeFi'?'selected':'' ?>>DeFi</option>
                <option value="NFT" <?= $project['category']=='NFT'?'selected':'' ?>>NFT</option>
                <option value="Wallet" <?= $project['category']=='Wallet'?'selected':'' ?>>Wallet</option>
                <option value="Metaverse" <?= $project['category']=='Metaverse'?'selected':'' ?>>Metaverse</option>
            </select>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="Live" <?= $project['status']=='Live'?'selected':'' ?>>Live</option>
                <option value="Testnet" <?= $project['status']=='Testnet'?'selected':'' ?>>Testnet</option>
                <option value="Coming Soon" <?= $project['status']=='Coming Soon'?'selected':'' ?>>Coming Soon</option>
            </select>
        </div>

        <div class="form-group">
            <label>URL / Link</label>
            <input type="url" name="url" class="form-control" placeholder="https://..." value="<?= htmlspecialchars($project['url']) ?>">
        </div>
        
        <div class="form-group">
            <label>Short Description</label>
            <textarea name="description" required rows="4" class="form-control"><?= htmlspecialchars($project['description']) ?></textarea>
        </div>
        
        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Metric 1 Label (e.g. TVL)</label>
                <input type="text" name="metric_1_label" class="form-control" value="<?= htmlspecialchars($project['metric_1_label']??'') ?>">
            </div>
            <div style="flex:1;">
                <label>Metric 1 Value (e.g. $142.5M)</label>
                <input type="text" name="metric_1_value" class="form-control" value="<?= htmlspecialchars($project['metric_1_value']??'') ?>">
            </div>
        </div>
        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Metric 2 Label (e.g. 24H VOL)</label>
                <input type="text" name="metric_2_label" class="form-control" value="<?= htmlspecialchars($project['metric_2_label']??'') ?>">
            </div>
            <div style="flex:1;">
                <label>Metric 2 Value (e.g. $84.2M)</label>
                <input type="text" name="metric_2_value" class="form-control" value="<?= htmlspecialchars($project['metric_2_value']??'') ?>">
            </div>
        </div>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= $project['is_featured'] ? 'checked' : '' ?> style="width:auto;">
                Feature on Public Home Page
            </label>
        </div>

        <div class="form-group" style="margin-bottom: 2rem;">
            <label>Current Image - Leave empty to keep current image</label><br>
            <?php if($project['image']): ?>
                <img src="../uploads/<?= htmlspecialchars($project['image']) ?>" style="height:100px; border-radius:4px; margin-bottom:1rem;"><br>
            <?php endif; ?>
            <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        
        <button type="submit" class="btn btn-primary">Update Project</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
