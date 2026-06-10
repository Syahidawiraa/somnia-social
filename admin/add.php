<?php
require_once 'includes/header.php';

// Function to create slug
function createSlug($string) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
    return $slug;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $author = $_SESSION['username'];
    $content = $_POST['content'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $slug = createSlug($title) . '-' . time(); // Append time to ensure uniqueness
    
    $image_name = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0777, true);
            }
            $image_name = time() . '_' . basename($filename);
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image_name);
        } else {
            $error = "Image format not supported!";
        }
    }
    
    if (!$error) {
        $stmt = $pdo->prepare("INSERT INTO news (title, slug, content, category, author, image, is_featured) VALUES (:title, :slug, :content, :category, :author, :image, :is_featured)");
        if ($stmt->execute([
            ':title' => $title,
            ':slug' => $slug,
            ':content' => $content,
            ':category' => $category,
            ':author' => $author,
            ':image' => $image_name,
            ':is_featured' => $is_featured
        ])) {
            $new_news_id = $pdo->lastInsertId();
            require_once '../includes/Notifications.php';
            Notifications::parseMentionsAndNotify($pdo, $content, $_SESSION['admin_id'], 'news', $new_news_id);
            $success = "News added successfully!";
        } else {
            $error = "Failed to add news.";
        }
    }
}
?>

<div class="admin-header">
    <h2><i data-lucide="plus-circle"></i> Add News</h2>
    <a href="index.php" class="btn">&lt;&lt; Back</a>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= $error ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert" style="background: rgba(46,160,67,0.1); border: 1px solid var(--success); color: var(--success);"><?= $success ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data" style="background: var(--card-bg); padding: 2rem; border-radius: 6px; border: 1px solid var(--border-color);">
    <div class="form-group">
        <label for="title">News Title</label>
        <input type="text" id="title" name="title" class="form-control" required>
    </div>
    <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category" class="form-control" required>
            <option value="Community">Community</option>
            <option value="Team">Team</option>
            <option value="Partnership">Partnership</option>
            <option value="Updates">Updates</option>
            <option value="Grants">Grants</option>
            <option value="Announcements">Announcements</option>
        </select>
    </div>
    <div class="form-group">
        <label for="image">Cover Image (Optional)</label>
        <input type="file" id="image" name="image" class="form-control" accept="image/*">
    </div>
    <div class="form-group" style="margin-bottom: 2rem;">
        <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
            <input type="checkbox" name="is_featured" value="1" style="width:auto;">
            Feature on Public Home Page
        </label>
    </div>
    <div class="form-group">
        <label for="content">News Content (Supports basic HTML tags)</label>
        <textarea id="content" name="content" class="form-control" required></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Save News</button>
</form>

<?php require_once 'includes/footer.php'; ?>
