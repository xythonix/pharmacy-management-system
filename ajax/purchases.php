<?php
require_once '../includes/config.php';
requireAdmin('../index.php');

$db = getDB();
$action = $_REQUEST['action'] ?? 'list';

if ($action === 'list') {
    $date_from = $_GET['date_from'] ?? date('Y-m-01');
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    $stmt = $db->prepare("SELECT p.*, s.name as supplier_name FROM purchases p LEFT JOIN suppliers s ON p.supplier_id=s.id WHERE DATE(p.created_at) BETWEEN ? AND ? ORDER BY p.created_at DESC");
    $stmt->execute([$date_from, $date_to]);
    jsonSuccess('', ['purchases' => $stmt->fetchAll()]);
}

if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT p.*, s.name as supplier_name FROM purchases p LEFT JOIN suppliers s ON p.supplier_id=s.id WHERE p.id=?");
    $stmt->execute([$id]);
    $purchase = $stmt->fetch();
    $stmt = $db->prepare("SELECT * FROM purchase_items WHERE purchase_id=?");
    $stmt->execute([$id]);
    $items = $stmt->fetchAll();
    jsonSuccess('', ['purchase' => $purchase, 'items' => $items]);
}

if ($action === 'save') {
    $supplier_id = intval($_POST['supplier_id'] ?? 0) ?: null;
    $invoice_no = trim($_POST['invoice_no'] ?? '') ?: 'PUR-' . date('ymd-His');
    $payment_status = in_array($_POST['payment_status'], ['paid','credit','partial']) ? $_POST['payment_status'] : 'paid';
    $notes = trim($_POST['notes'] ?? '');
    $items = json_decode($_POST['items'] ?? '[]', true);
    
    if (!$items) jsonError('No items.');
    
    $total = array_sum(array_map(fn($i) => $i['qty'] * $i['cost'], $items));
    $paid = $payment_status === 'paid' ? $total : ($payment_status === 'credit' ? 0 : 0);
    
    $supplier_name = '';
    if ($supplier_id) {
        $stmt = $db->prepare("SELECT name FROM suppliers WHERE id=?");
        $stmt->execute([$supplier_id]);
        $sup = $stmt->fetch();
        $supplier_name = $sup['name'] ?? '';
    }
    
    $db->beginTransaction();
    $stmt = $db->prepare("INSERT INTO purchases (invoice_no, supplier_id, supplier_name, total_amount, paid_amount, payment_status, notes, purchased_by) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$invoice_no, $supplier_id, $supplier_name, $total, $paid, $payment_status, $notes, $_SESSION['user_id']]);
    $purchase_id = $db->lastInsertId();
    
    foreach ($items as $item) {
        $item_total = $item['qty'] * $item['cost'];
        $stmt = $db->prepare("INSERT INTO purchase_items (purchase_id, medicine_id, medicine_name, quantity, unit_cost, expiry_date, batch_number, total_cost) VALUES (?,?,?,?,?,?,?,?)");
        $expiry = !empty($item['expiry']) ? $item['expiry'] : null;
        $stmt->execute([$purchase_id, $item['id'], $item['name'], $item['qty'], $item['cost'], $expiry, $item['batch'] ?? '', $item_total]);
        
        // Update medicine stock and purchase price
        $stmt = $db->prepare("UPDATE medicines SET stock_quantity = stock_quantity + ?, purchase_price = ? WHERE id=?");
        $stmt->execute([$item['qty'], $item['cost'], $item['id']]);
    }
    $db->commit();
    logActivity('PURCHASE', "Invoice: $invoice_no, Total: Rs. $total");
    jsonSuccess('Purchase saved! Stock updated.', ['purchase_id' => $purchase_id]);
}

if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM purchase_items WHERE purchase_id=?");
    $stmt->execute([$id]);
    $items = $stmt->fetchAll();
    $db->beginTransaction();
    foreach ($items as $item) {
        $stmt = $db->prepare("UPDATE medicines SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id=?");
        $stmt->execute([$item['quantity'], $item['medicine_id']]);
    }
    $db->prepare("DELETE FROM purchases WHERE id=?")->execute([$id]);
    $db->commit();
    logActivity('DELETE_PURCHASE', "Deleted purchase ID: $id");
    jsonSuccess('Purchase deleted and stock reversed.');
}
?>
