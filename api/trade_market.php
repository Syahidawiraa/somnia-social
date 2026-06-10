<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$market_id = (int)($input['market_id'] ?? 0);
$outcome = $input['outcome'] ?? ''; // YES or NO
$usdc_amount = (float)($input['amount'] ?? 0);

if (!$market_id || !in_array($outcome, ['YES', 'NO']) || $usdc_amount <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $pdo->beginTransaction();

    // Lock user balance
    $stmt = $pdo->prepare("SELECT balance_usdc FROM users WHERE id = ? FOR UPDATE");
    $stmt->execute([$user_id]);
    $balance = (float)$stmt->fetchColumn();

    if ($balance < $usdc_amount) {
        throw new Exception('Insufficient USDC balance');
    }

    // Check market status
    $stmt = $pdo->prepare("SELECT status FROM prediction_markets WHERE id = ? FOR UPDATE");
    $stmt->execute([$market_id]);
    $market_status = $stmt->fetchColumn();

    if ($market_status !== 'active') {
        throw new Exception('Market is not active');
    }

    // Simple matching against LP Agent orders (Simulated Order Book)
    // We look for 'sell' orders of the SAME outcome, sorted by price ASC (cheapest first)
    $stmt = $pdo->prepare("
        SELECT id, price, shares, shares_filled, user_id 
        FROM prediction_orders 
        WHERE market_id = ? AND outcome = ? AND order_type = 'sell' AND status = 'open' 
        ORDER BY price ASC
    ");
    $stmt->execute([$market_id, $outcome]);
    $asks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $remaining_usdc = $usdc_amount;
    $shares_bought = 0;
    $avg_price = 0;

    foreach ($asks as $ask) {
        if ($remaining_usdc <= 0) break;

        $available_shares = $ask['shares'] - $ask['shares_filled'];
        $cost_for_all = $available_shares * $ask['price'];

        if ($remaining_usdc >= $cost_for_all) {
            // Buy all available shares in this order
            $shares_to_buy = $available_shares;
            $cost = $cost_for_all;
            
            // Mark ask as filled
            $pdo->prepare("UPDATE prediction_orders SET shares_filled = shares, status = 'filled' WHERE id = ?")
                ->execute([$ask['id']]);
        } else {
            // Buy partial shares
            $shares_to_buy = $remaining_usdc / $ask['price'];
            $cost = $remaining_usdc;
            
            // Update ask
            $pdo->prepare("UPDATE prediction_orders SET shares_filled = shares_filled + ? WHERE id = ?")
                ->execute([$shares_to_buy, $ask['id']]);
        }

        // Pay the seller (LP Agent usually)
        $pdo->prepare("UPDATE users SET balance_usdc = balance_usdc + ? WHERE id = ?")
            ->execute([$cost, $ask['user_id']]);

        $shares_bought += $shares_to_buy;
        $remaining_usdc -= $cost;
    }

    $usdc_spent = $usdc_amount - $remaining_usdc;

    if ($shares_bought <= 0) {
        throw new Exception('No liquidity available to fill your order');
    }

    $avg_price = $usdc_spent / $shares_bought;

    // Deduct user balance
    $pdo->prepare("UPDATE users SET balance_usdc = balance_usdc - ? WHERE id = ?")
        ->execute([$usdc_spent, $user_id]);

    // Insert or update position
    $stmt = $pdo->prepare("SELECT id, shares, avg_price FROM prediction_positions WHERE market_id = ? AND user_id = ? AND outcome = ?");
    $stmt->execute([$market_id, $user_id, $outcome]);
    $pos = $stmt->fetch();

    if ($pos) {
        $new_shares = $pos['shares'] + $shares_bought;
        $new_avg = (($pos['shares'] * $pos['avg_price']) + ($shares_bought * $avg_price)) / $new_shares;
        $pdo->prepare("UPDATE prediction_positions SET shares = ?, avg_price = ? WHERE id = ?")
            ->execute([$new_shares, $new_avg, $pos['id']]);
    } else {
        $pdo->prepare("INSERT INTO prediction_positions (market_id, user_id, outcome, shares, avg_price) VALUES (?, ?, ?, ?, ?)")
            ->execute([$market_id, $user_id, $outcome, $shares_bought, $avg_price]);
    }

    // Record user's filled buy order
    $pdo->prepare("INSERT INTO prediction_orders (market_id, user_id, outcome, order_type, price, shares, shares_filled, status) VALUES (?, ?, ?, 'buy', ?, ?, ?, 'filled')")
        ->execute([$market_id, $user_id, $outcome, $avg_price, $shares_bought, $shares_bought]);

    // Update market volume
    $pdo->prepare("UPDATE prediction_markets SET total_volume = total_volume + ? WHERE id = ?")
        ->execute([$usdc_spent, $market_id]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'shares_bought' => round($shares_bought, 2),
        'avg_price' => round($avg_price, 4),
        'spent' => round($usdc_spent, 2),
        'refunded' => round($remaining_usdc, 2)
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
