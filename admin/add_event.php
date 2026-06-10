<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $type = $_POST['type'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $reward = $_POST['reward'];
    $url = $_POST['url'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image);
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO events (title, description, type, start_date, end_date, reward, url, image, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $description, $type, $start_date, $end_date, $reward, $url, $image, $is_featured]);
    
    $new_event_id = $pdo->lastInsertId();
    require_once '../includes/Notifications.php';
    Notifications::parseMentionsAndNotify($pdo, $description, $_SESSION['admin_id'], 'event', $new_event_id);
    
    header("Location: events.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="plus-circle"></i> Add New Event</h2>
    <a href="events.php" class="btn">&lt;&lt; Back</a>
</div>

<div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Event Title</label>
            <input type="text" name="title" required class="form-control">
        </div>
        
        <div class="form-group">
            <label>Type</label>
            <select name="type" class="form-control">
                <option value="Quest">Quest</option>
                <option value="Tournament">Tournament</option>
                <option value="AMA">AMA</option>
                <option value="Meetup">Meetup</option>
                <option value="Game Night">Game Night</option>
                <option value="Prediction">Prediction</option>
            </select>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" required rows="4" class="form-control"></textarea>
        </div>

        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Start Date & Time</label>
                <input type="datetime-local" name="start_date" required class="form-control">
            </div>
            <div style="flex:1;">
                <label>End Date & Time (Optional)</label>
                <input type="datetime-local" name="end_date" class="form-control">
            </div>
        </div>

        <div class="form-group">
            <label>Reward (Optional)</label>
            <input type="text" name="reward" class="form-control" placeholder="e.g. 500 XP, 1000 SOM">
        </div>

        <div class="form-group">
            <label>Action URL</label>
            <input type="url" name="url" required class="form-control" placeholder="https://...">
        </div>
        <div class="form-group" style="margin-bottom: 2rem;">
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" style="width:auto;">
                Feature on Public Home Page
            </label>
        </div>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label>Event Banner (Image)</label>
            <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        
        <button type="submit" class="btn btn-primary">Save Event</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
