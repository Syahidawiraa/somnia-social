<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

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
    
    $image = null;
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image = $new_filename;
            }
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO ecosystem_projects (title, category, status, url, description, image, metric_1_label, metric_1_value, metric_2_label, metric_2_value, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $category, $status, $url, $description, $image, $metric_1_label, $metric_1_value, $metric_2_label, $metric_2_value, $is_featured]);
    
    header("Location: projects.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="plus-circle"></i> Add Project</h2>
    <a href="projects.php" class="btn">&lt;&lt; Back</a>
</div>

<div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Project Title</label>
            <input type="text" name="title" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Category</label>
            <select name="category" class="form-control">
                <option value="Gaming">Gaming</option>
                <option value="AI">AI</option>
                <option value="DeFi">DeFi</option>
                <option value="NFT">NFT</option>
                <option value="Wallet">Wallet</option>
                <option value="Metaverse">Metaverse</option>
            </select>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="Live">Live</option>
                <option value="Testnet">Testnet</option>
                <option value="Coming Soon">Coming Soon</option>
            </select>
        </div>

        <div class="form-group">
            <label>URL / Link</label>
            <input type="url" name="url" class="form-control" placeholder="https://...">
        </div>
        
        <div class="form-group">
            <label>Short Description</label>
            <textarea name="description" required rows="4" class="form-control"></textarea>
        </div>
        
        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Metric 1 Label (e.g. TVL)</label>
                <input type="text" name="metric_1_label" class="form-control">
            </div>
            <div style="flex:1;">
                <label>Metric 1 Value (e.g. $142.5M)</label>
                <input type="text" name="metric_1_value" class="form-control">
            </div>
        </div>
        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Metric 2 Label (e.g. 24H VOL)</label>
                <input type="text" name="metric_2_label" class="form-control">
            </div>
            <div style="flex:1;">
                <label>Metric 2 Value (e.g. $84.2M)</label>
                <input type="text" name="metric_2_value" class="form-control">
            </div>
        </div>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" style="width:auto;">
                Feature on Public Home Page
            </label>
        </div>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label>Project Cover Image</label>
            <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        
        <button type="submit" class="btn btn-primary">Save Project</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
