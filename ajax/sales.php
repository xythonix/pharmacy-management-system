<?php
require_once '../includes/config.php';
requireLogin('../index.php');

$db = getDB();
$action = $_REQUEST['action'] ?? 'list';

if ($action === 'save') {
    $customer_id = intval($_POST['customer_id'] ?? 0) ?: null;
    $customer_name = trim($_POST['customer_name'] ?? 'Walk-in Customer');
    $items = json_decode($_POST['items'] ?? '[]', true);
    $discount_percent = floatval($_POST['discount_percent'] ?? 0);
    $payment_method = in_array($_POST['payment_method'], ['cash','credit','advance']) ? $_POST['payment_method'] : 'cash';
    $paid_amount = floatval($_POST['paid_amount'] ?? 0);
    $doctor_name = trim($_POST['doctor_name'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $tax_percent = floatval($_POST['tax_percent'] ?? 0);
    
    if (!$items) jsonError('No items in sale.');
    
    // Verify stock
    foreach ($items as $item) {
        $stmt = $db->prepare("SELECT stock_quantity, name FROM medicines WHERE id=? AND is_active=1");
        $stmt->execute([$item['id']]);
        $med = $stmt->fetch();
        if (!$med) jsonError('Medicine not found: ' . $item['name']);
        if ($med['stock_quantity'] < $item['qty']) jsonError('Insufficient stock for: ' . $med['name'] . '. Available: ' . $med['stock_quantity']);
    }
    
    // Calculate totals
    $subtotal = array_sum(array_map(fn($i) => $i['total'], $items));
    $discount_amount = $subtotal * $discount_percent / 100;
    $after_disc = $subtotal - $discount_amount;
    $tax_amount = $after_disc * $tax_percent / 100;
    $total = $after_disc + $tax_amount;
    $change = max(0, $paid_amount - $total);
    
    $payment_status = 'paid';
    if ($payment_method === 'credit') { $payment_status = 'credit'; $paid_amount = 0; }
    elseif ($paid_amount < $total) { $payment_status = 'partial'; }
    
    $invoice_no = generateInvoiceNo();
    
    try {
        $db->beginTransaction();
        
        // Insert sale
        $stmt = $db->prepare("INSERT INTO sales (invoice_no, customer_id, customer_name, salesman_id, subtotal, discount_percent, discount_amount, tax_percent, tax_amount, total_amount, paid_amount, change_amount, payment_method, payment_status, doctor_name, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$invoice_no, $customer_id, $customer_name, $_SESSION['user_id'], $subtotal, $discount_percent, $discount_amount, $tax_percent, $tax_amount, $total, $paid_amount, $change, $payment_method, $payment_status, $doctor_name, $notes]);
        $sale_id = $db->lastInsertId();
        
        // Insert items & update stock
        foreach ($items as $item) {
            $stmt = $db->prepare("INSERT INTO sale_items (sale_id, medicine_id, medicine_name, quantity, unit_price, discount_percent, total_price) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$sale_id, $item['id'], $item['name'], $item['qty'], $item['price'], $item['disc'], $item['total']]);
            
            $stmt = $db->prepare("UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ?");
            $stmt->execute([$item['qty'], $item['id']]);
        }
        
        // Update customer credit if credit sale
        if ($payment_method === 'credit' && $customer_id) {
            $stmt = $db->prepare("UPDATE customers SET outstanding_balance = outstanding_balance + ? WHERE id = ?");
            $stmt->execute([$total, $customer_id]);
        }
        
        $db->commit();
        logActivity('SALE', "Invoice: $invoice_no, Total: Rs. $total");
        jsonSuccess('Sale saved!', ['invoice_no' => $invoice_no, 'sale_id' => $sale_id]);
        
    } catch (Exception $e) {
        $db->rollBack();
        jsonError('Sale failed: ' . $e->getMessage());
    }
}

if ($action === 'list') {
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = 20;
    $offset = ($page-1)*$perPage;
    $search = '%' . trim($_GET['search'] ?? '') . '%';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    $salesman_id = intval($_GET['salesman_id'] ?? 0);
    
    $where = "WHERE 1=1";
    $params = [];
    
    // Salesmen can only see their own
    if (!isAdmin()) { $where .= " AND s.salesman_id = ?"; $params[] = $_SESSION['user_id']; }
    
    if ($_GET['search'] ?? '') { $where .= " AND (s.invoice_no LIKE ? OR s.customer_name LIKE ?)"; $params[] = $search; $params[] = $search; }
    if ($date_from) { $where .= " AND DATE(s.created_at) >= ?"; $params[] = $date_from; }
    if ($date_to) { $where .= " AND DATE(s.created_at) <= ?"; $params[] = $date_to; }
    if ($salesman_id && isAdmin()) { $where .= " AND s.salesman_id = ?"; $params[] = $salesman_id; }
    
    $countStmt = $db->prepare("SELECT COUNT(*) FROM sales s $where");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT s.*, u.full_name as salesman_name FROM sales s LEFT JOIN users u ON s.salesman_id=u.id $where ORDER BY s.created_at DESC LIMIT ? OFFSET ?");
    $params[] = $perPage; $params[] = $offset;
    $stmt->execute($params);
    $sales = $stmt->fetchAll();
    
    jsonSuccess('', ['sales' => $sales, 'total' => $total]);
}

if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT s.*, u.full_name as salesman_name FROM sales s LEFT JOIN users u ON s.salesman_id=u.id WHERE s.id=?");
    $stmt->execute([$id]);
    $sale = $stmt->fetch();
    
    if (!$sale) jsonError('Sale not found.');
    
    $stmt = $db->prepare("SELECT * FROM sale_items WHERE sale_id=?");
    $stmt->execute([$id]);
    $items = $stmt->fetchAll();
    
    jsonSuccess('', ['sale' => $sale, 'items' => $items]);
}

if ($action === 'delete') {
    if (!isAdmin()) jsonError('Unauthorized.');
    $id = intval($_POST['id'] ?? 0);
    
    // Restore stock
    $stmt = $db->prepare("SELECT * FROM sale_items WHERE sale_id=?");
    $stmt->execute([$id]);
    $items = $stmt->fetchAll();
    
    $db->beginTransaction();
    foreach ($items as $item) {
        $stmt = $db->prepare("UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE id=?");
        $stmt->execute([$item['quantity'], $item['medicine_id']]);
    }
    $stmt = $db->prepare("DELETE FROM sales WHERE id=?");
    $stmt->execute([$id]);
    $db->commit();
    
    logActivity('DELETE_SALE', "Deleted sale ID: $id");
    jsonSuccess('Sale deleted and stock restored.');
}

if ($action === 'summary') {
    $date = $_GET['date'] ?? date('Y-m-d');
    $stmt = $db->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(paid_amount),0) as collected FROM sales WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $summary = $stmt->fetch();
    jsonSuccess('', ['summary' => $summary]);
}
?>
