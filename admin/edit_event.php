<?php
session_start();
require_once '../config/db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

if (!isset($_GET['id'])) {
    header("Location: events.php");
    exit;
}
$id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $type = $_POST['type'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    $reward = $_POST['reward'];
    $url = $_POST['url'];
    $status = $_POST['status'];
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Check if new image was uploaded
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $image = uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image);
            
            // Delete old image
            $stmt = $pdo->prepare("SELECT image FROM events WHERE id = ?");
            $stmt->execute([$id]);
            $old_img = $stmt->fetchColumn();
            if ($old_img) @unlink('../uploads/' . $old_img);
            
            $stmt = $pdo->prepare("UPDATE events SET title=?, description=?, type=?, start_date=?, end_date=?, reward=?, url=?, status=?, image=?, is_featured=? WHERE id=?");
            $stmt->execute([$title, $description, $type, $start_date, $end_date, $reward, $url, $status, $image, $is_featured, $id]);
        }
    } else {
        $stmt = $pdo->prepare("UPDATE events SET title=?, description=?, type=?, start_date=?, end_date=?, reward=?, url=?, status=?, is_featured=? WHERE id=?");
        $stmt->execute([$title, $description, $type, $start_date, $end_date, $reward, $url, $status, $is_featured, $id]);
    }
    
    header("Location: events.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$id]);
$event = $stmt->fetch();
if (!$event) {
    header("Location: events.php");
    exit;
}

require_once 'includes/header.php';
?>

<div class="admin-header">
    <h2><i data-lucide="edit"></i> Edit Event</h2>
    <a href="events.php" class="btn">&lt;&lt; Back</a>
</div>

<div class="card" style="background:var(--color-surface); border-radius:8px; border:1px solid var(--color-border); padding:2rem;">
    <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Event Title</label>
            <input type="text" name="title" required class="form-control" value="<?= htmlspecialchars($event['title']) ?>">
        </div>
        
        <div class="form-group">
            <label>Type</label>
            <select name="type" class="form-control">
                <option value="Quest" <?= $event['type']=='Quest'?'selected':'' ?>>Quest</option>
                <option value="Tournament" <?= $event['type']=='Tournament'?'selected':'' ?>>Tournament</option>
                <option value="AMA" <?= $event['type']=='AMA'?'selected':'' ?>>AMA</option>
                <option value="Meetup" <?= $event['type']=='Meetup'?'selected':'' ?>>Meetup</option>
                <option value="Game Night" <?= $event['type']=='Game Night'?'selected':'' ?>>Game Night</option>
                <option value="Prediction" <?= $event['type']=='Prediction'?'selected':'' ?>>Prediction</option>
            </select>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control" style="background:#111; color:<?= $event['status']=='Active'?'#00ff00':'#ff3333' ?>; font-weight:bold;">
                <option value="Active" <?= $event['status']=='Active'?'selected':'' ?>>Active</option>
                <option value="Ended" <?= $event['status']=='Ended'?'selected':'' ?>>Ended</option>
            </select>
            <small style="color:var(--color-text-muted);">If 'Ended', the public page will show this event as ENDED.</small>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" required rows="4" class="form-control"><?= htmlspecialchars($event['description']) ?></textarea>
        </div>

        <div class="form-group" style="display:flex; gap:1rem;">
            <div style="flex:1;">
                <label>Start Date & Time</label>
                <input type="datetime-local" name="start_date" required class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($event['start_date'])) ?>">
            </div>
            <div style="flex:1;">
                <label>End Date & Time (Optional)</label>
                <input type="datetime-local" name="end_date" class="form-control" value="<?= $event['end_date'] ? date('Y-m-d\TH:i', strtotime($event['end_date'])) : '' ?>">
            </div>
        </div>

        <div class="form-group">
            <label>Reward (Optional)</label>
            <input type="text" name="reward" class="form-control" value="<?= htmlspecialchars($event['reward']) ?>">
        </div>

        <div class="form-group">
            <label>Action URL</label>
            <input type="url" name="url" required class="form-control" value="<?= htmlspecialchars($event['url']) ?>">
        </div>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= $event['is_featured'] ? 'checked' : '' ?> style="width:auto;">
                Feature on Public Home Page
            </label>
        </div>

        <div class="form-group" style="margin-bottom: 2rem;">
            <label>Event Banner (Leave empty to keep current image)</label><br>
            <?php if($event['image']): ?>
                <img src="../uploads/<?= htmlspecialchars($event['image']) ?>" style="height:100px; border-radius:4px; margin-bottom:1rem;"><br>
            <?php endif; ?>
            <input type="file" name="image" accept="image/*" class="form-control">
        </div>
        
        <button type="submit" class="btn btn-primary">Update Event</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
