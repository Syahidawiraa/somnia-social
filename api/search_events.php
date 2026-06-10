<?php
header('Content-Type: application/json');
require_once '../config/db.php'; 

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['cat']) ? trim($_GET['cat']) : '';

if ($query === '') {
    echo json_encode(['success' => true, 'results' => []]);
    exit;
}

try {
    $sql = "SELECT id, title, type as category 
            FROM events 
            WHERE title LIKE :search ";
            
    $params = [':search' => $query . '%']; // Mulai dari / starts with
    
    if ($category !== '') {
        $sql .= " AND type = :category ";
        $params[':category'] = $category;
    }
    
    $sql .= " ORDER BY start_date ASC LIMIT 8";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format URL untuk setiap event
    foreach ($results as &$row) {
        $row['url'] = "event_detail.php?id=" . urlencode($row['id']);
    }
    
    echo json_encode([
        'success' => true,
        'results' => $results
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
