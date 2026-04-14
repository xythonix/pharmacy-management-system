<?php
require_once '../includes/config.php';
requireAdmin('../index.php');
$db = getDB();
$action = $_REQUEST['action'] ?? 'list';

if ($action === 'list') {
    $date_from = $_GET['date_from'] ?? date('Y-m-01');
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    $stmt = $db->prepare("SELECT e.*, u.full_name as added_by_name FROM expenses e LEFT JOIN users u ON e.added_by=u.id WHERE e.expense_date BETWEEN ? AND ? ORDER BY e.expense_date DESC, e.created_at DESC");
    $stmt->execute([$date_from, $date_to]);
    jsonSuccess('', ['expenses' => $stmt->fetchAll()]);
}
if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM expenses WHERE id=?");
    $stmt->execute([$id]);
    jsonSuccess('', ['expense' => $stmt->fetch()]);
}
if ($action === 'save') {
    $id = intval($_POST['id'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $date = $_POST['expense_date'] ?? date('Y-m-d');
    if (!$category || $amount <= 0) jsonError('Category and amount required.');
    if ($id) {
        $db->prepare("UPDATE expenses SET category=?,description=?,amount=?,expense_date=? WHERE id=?")->execute([$category,$desc,$amount,$date,$id]);
        jsonSuccess('Expense updated.');
    } else {
        $db->prepare("INSERT INTO expenses (category,description,amount,expense_date,added_by) VALUES (?,?,?,?,?)")->execute([$category,$desc,$amount,$date,$_SESSION['user_id']]);
        jsonSuccess('Expense added.');
    }
}
if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    $db->prepare("DELETE FROM expenses WHERE id=?")->execute([$id]);
    jsonSuccess('Expense deleted.');
}
?>
