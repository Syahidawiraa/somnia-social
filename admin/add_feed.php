<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $author_name = $_POST['author_name'];
    $author_handle = $_POST['author_handle'];
    $type = $_POST['type'];
    $content = $_POST['content'];
    $title = $_POST['title'] ?? '';
    $post_url = $_POST['post_url'] ?? '';
    $likes = $_POST['likes'] ?? 0;
    $created_at = !empty($_POST['created_at']) ? $_POST['created_at'] : date('Y-m-d H:i:s');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image);
        }
    }

    $author_avatar = null;
    if (isset($_FILES['author_avatar']) && $_FILES['author_avatar']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['author_avatar']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $author_avatar = uniqid() . '_avatar.' . $ext;
            move_uploaded_file($_FILES['author_avatar']['tmp_name'], '../uploads/' . $author_avatar);
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO community_feed (author_name, author_handle, type, content, title, image, post_url, likes, created_at, author_avatar, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$author_name, $author_handle, $type, $content, $title, $image, $post_url, $likes, $created_at, $author_avatar, $is_featured]);
    header("Location: community.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="plus-circle"></i> Add Community Feed</h2>
    <a href="community.php" class="btn">&lt;&lt; Back</a>
</div>

<div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
    <form action="" method="POST" enctype="multipart/form-data">
        
        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Author Name</label>
                <input type="text" name="author_name" required class="form-control" placeholder="e.g. John Doe">
            </div>
            <div style="flex:1;">
                <label>Author Handle (@)</label>
                <input type="text" name="author_handle" required class="form-control" placeholder="e.g. johndoe99">
            </div>
            <div style="flex:1;">
                <label>Author Profile Picture</label>
                <input type="file" name="author_avatar" accept="image/*" class="form-control">
            </div>
        </div>
        
        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Title / Headline (Optional)</label>
                <input type="text" name="title" class="form-control" placeholder="Headline for this post">
            </div>
            <div style="flex:1;">
                <label>Post URL (Original Social Media Link)</label>
                <input type="url" name="post_url" class="form-control" placeholder="https://x.com/...">
            </div>
        </div>

        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Likes Count</label>
                <input type="number" name="likes" class="form-control" value="0">
            </div>
            <div style="flex:1;">
                <label>Posted Time (leave empty for current time)</label>
                <input type="datetime-local" name="created_at" class="form-control">
            </div>
        </div>

        <div class="form-group">
            <label>Type</label>
            <select name="type" class="form-control">
                <option value="Tweet">Tweet</option>
                <option value="Meme">Meme</option>
                <option value="Art">Art</option>
                <option value="Clip">Clip</option>
            </select>
        </div>

        <div class="form-group">
            <label>Content / Description</label>
            <textarea name="content" required rows="4" class="form-control" placeholder="What's happening?"></textarea>
        </div>

        <div class="form-group" style="margin-bottom: 2rem;">
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" style="width:auto;">
                Feature on Public Home Page
            </label>
        </div>

        <div class="form-group" style="margin-bottom: 2rem;">
            <label>Attached Image (Meme, Fan Art, etc.)</label>
            <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        
        <button type="submit" class="btn btn-primary">Publish Feed</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
