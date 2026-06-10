<?php
require_once '../config/db.php';

// ── Guard: redirect before any output ─────────────────────────────────────────
if (!isset($_GET['id'])) {
    header("Location: news.php");
    exit;
}

require_once 'includes/header.php';


$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM news WHERE id = :id");
$stmt->execute([':id' => $id]);
$news = $stmt->fetch();

if (!$news) {
    die("News not found.");
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $content = $_POST['content'];
    $created_at_input = $_POST['created_at'] ?? $news['created_at'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    $image_name = $news['image']; // Keep old image by default
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0777, true);
            }
            $new_image = time() . '_' . basename($filename);
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $new_image);
            
            // Delete old image if exists
            if ($image_name && file_exists('../uploads/' . $image_name)) {
                unlink('../uploads/' . $image_name);
            }
            $image_name = $new_image;
        } else {
            $error = "Image format not supported!";
        }
    }
    
    if (!$error) {
        $stmt = $pdo->prepare("UPDATE news SET title = :title, content = :content, category = :category, image = :image, is_featured = :is_featured, created_at = :created_at WHERE id = :id");
        if ($stmt->execute([
            ':title' => $title,
            ':content' => $content,
            ':category' => $category,
            ':image' => $image_name,
            ':is_featured' => $is_featured,
            ':created_at' => date('Y-m-d H:i:s', strtotime($created_at_input)),
            ':id' => $id
        ])) {
            $success = "News updated successfully!";
            // Refresh data
            $stmt = $pdo->prepare("SELECT * FROM news WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $news = $stmt->fetch();
        } else {
            $error = "Failed to update news.";
        }
    }
}
?>

<div class="admin-header">
    <h2><i data-lucide="edit"></i> Edit News</h2>
    <a href="index.php" class="btn">&lt;&lt; Back</a>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert" style="background: rgba(46,160,67,0.1); border: 1px solid var(--success); color: var(--success);"><?= $success ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data" style="background: var(--card-bg); padding: 2rem; border-radius: 6px; border: 1px solid var(--border-color);">
    <div class="form-group">
        <label for="title">News Title</label>
        <input type="text" id="title" name="title" class="form-control" value="<?= htmlspecialchars($news['title']) ?>" required>
    </div>
    <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category" class="form-control" required>
            <option value="Community" <?= $news['category'] == 'Community' ? 'selected' : '' ?>>Community</option>
            <option value="Team" <?= $news['category'] == 'Team' ? 'selected' : '' ?>>Team</option>
            <option value="Partnership" <?= $news['category'] == 'Partnership' ? 'selected' : '' ?>>Partnership</option>
            <option value="Updates" <?= $news['category'] == 'Updates' ? 'selected' : '' ?>>Updates</option>
            <option value="Grants" <?= $news['category'] == 'Grants' ? 'selected' : '' ?>>Grants</option>
            <option value="Announcements" <?= $news['category'] == 'Announcements' ? 'selected' : '' ?>>Announcements</option>
        </select>
    </div>
    <div class="form-group">
        <label for="created_at">Publish Date & Time</label>
        <input type="datetime-local" id="created_at" name="created_at" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($news['created_at'])) ?>" required>
    </div>
    <div class="form-group">
        <label for="image">Cover Image (Leave empty to keep current)</label>
        <?php if($news['image']): ?>
            <div style="margin-bottom: 1rem;">
                <img src="../uploads/<?= htmlspecialchars($news['image']) ?>" style="height: 100px; border-radius: 4px; border: 1px solid var(--border-color);">
            </div>
        <?php endif; ?>
        <input type="file" id="image" name="image" class="form-control" accept="image/*">
    </div>
    <div class="form-group" style="margin-bottom: 2rem;">
        <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
            <input type="checkbox" name="is_featured" value="1" <?= $news['is_featured'] ? 'checked' : '' ?> style="width:auto;">
            Feature on Public Home Page
        </label>
    </div>
    <div class="form-group">
        <label for="content">News Content</label>
        <textarea id="content" name="content" class="form-control" required><?= htmlspecialchars($news['content']) ?></textarea>
    </div>
    <button type="submit" class="btn">Update News</button>
</form>

<?php require_once 'includes/footer.php'; ?>
