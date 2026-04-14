<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
$db = getDB();

$type = $_GET['type'] ?? 'daily';
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

if ($type === 'daily') {
    $stmt = $db->prepare("SELECT DATE(created_at) as date, COUNT(*) as cnt, SUM(total_amount) as total, SUM(paid_amount) as collected, SUM(discount_amount) as discount FROM sales WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY DATE(created_at)");
    $stmt->execute([$from, $to]);
    $records = $stmt->fetchAll();
    foreach ($records as &$r) $r['date'] = date('d/m/Y', strtotime($r['date']));
    jsonSuccess('', ['records' => $records]);
}

if ($type === 'monthly') {
    $stmt = $db->prepare("SELECT DATE_FORMAT(created_at,'%M %Y') as month, COUNT(*) as cnt, SUM(total_amount) as total, SUM(paid_amount) as collected, SUM(CASE WHEN payment_status='credit' THEN total_amount ELSE 0 END) as credit FROM sales WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY MIN(created_at)");
    $stmt->execute([$from, $to]);
    jsonSuccess('', ['records' => $stmt->fetchAll()]);
}

if ($type === 'medicine') {
    $stmt = $db->prepare("SELECT m.name, m.generic_name, c.name as category, SUM(si.quantity) as qty, SUM(si.total_price) as revenue FROM sale_items si JOIN medicines m ON si.medicine_id=m.id LEFT JOIN categories c ON m.category_id=c.id JOIN sales s ON si.sale_id=s.id WHERE DATE(s.created_at) BETWEEN ? AND ? GROUP BY si.medicine_id ORDER BY qty DESC");
    $stmt->execute([$from, $to]);
    jsonSuccess('', ['records' => $stmt->fetchAll()]);
}

if ($type === 'profit') {
    $stmt = $db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE DATE(created_at) BETWEEN ? AND ?");
    $stmt->execute([$from, $to]);
    $revenue = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COALESCE(SUM(si.quantity * m.purchase_price),0) FROM sale_items si JOIN medicines m ON si.medicine_id=m.id JOIN sales s ON si.sale_id=s.id WHERE DATE(s.created_at) BETWEEN ? AND ?");
    $stmt->execute([$from, $to]);
    $purchase_cost = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?");
    $stmt->execute([$from, $to]);
    $expenses = $stmt->fetchColumn();

    jsonSuccess('', ['revenue' => $revenue, 'purchase_cost' => $purchase_cost, 'expenses' => $expenses]);
}

if ($type === 'salesman') {
    $stmt = $db->prepare("SELECT u.full_name as name, COUNT(s.id) as cnt, COALESCE(SUM(s.total_amount),0) as total, COALESCE(SUM(s.discount_amount),0) as discounts, COALESCE(SUM(CASE WHEN s.payment_method='credit' THEN s.total_amount ELSE 0 END),0) as credit, COALESCE(SUM(CASE WHEN s.payment_method='cash' THEN s.paid_amount ELSE 0 END),0) as cash FROM users u LEFT JOIN sales s ON u.id=s.salesman_id AND DATE(s.created_at) BETWEEN ? AND ? WHERE u.role IN ('admin','salesman') AND u.is_active=1 GROUP BY u.id ORDER BY total DESC");
    $stmt->execute([$from, $to]);
    jsonSuccess('', ['records' => $stmt->fetchAll()]);
}

if ($type === 'stock') {
    $stmt = $db->query("SELECT m.*, c.name as category FROM medicines m LEFT JOIN categories c ON m.category_id=c.id WHERE m.is_active=1 ORDER BY m.name");
    $records = $stmt->fetchAll();
    $total_value = array_sum(array_map(fn($r) => $r['stock_quantity'] * $r['purchase_price'], $records));
    jsonSuccess('', ['records' => $records, 'total_value' => $total_value]);
}
?>
