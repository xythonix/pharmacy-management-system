<?php
require_once '../includes/config.php';
requireLogin('../index.php');

$db = getDB();
$action = $_REQUEST['action'] ?? 'list';

if ($action === 'list') {
    $search = '%' . trim($_GET['search'] ?? '') . '%';
    $category = $_GET['category'] ?? '';
    $stockFilter = $_GET['stock_filter'] ?? '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = intval($_GET['per_page'] ?? 20);
    $offset = ($page - 1) * $perPage;
    
    $where = "WHERE m.is_active = 1";
    $params = [];
    
    if ($_GET['search'] ?? '') {
        $where .= " AND (m.name LIKE ? OR m.generic_name LIKE ?)";
        $params[] = $search; $params[] = $search;
    }
    if ($category) { $where .= " AND m.category_id = ?"; $params[] = $category; }
    if ($stockFilter === 'low') { $where .= " AND m.stock_quantity <= m.min_stock_alert AND m.stock_quantity > 0"; }
    elseif ($stockFilter === 'out') { $where .= " AND m.stock_quantity = 0"; }
    elseif ($stockFilter === 'ok') { $where .= " AND m.stock_quantity > m.min_stock_alert"; }
    
    $countStmt = $db->prepare("SELECT COUNT(*) FROM medicines m $where");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    $stmt = $db->prepare("SELECT m.*, c.name as category_name, s.name as supplier_name FROM medicines m LEFT JOIN categories c ON m.category_id=c.id LEFT JOIN suppliers s ON m.supplier_id=s.id $where ORDER BY m.name LIMIT ? OFFSET ?");
    $params[] = $perPage; $params[] = $offset;
    $stmt->execute($params);
    $medicines = $stmt->fetchAll();
    
    jsonSuccess('', ['medicines' => $medicines, 'total' => $total]);
}

if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM medicines WHERE id = ?");
    $stmt->execute([$id]);
    $med = $stmt->fetch();
    if ($med) jsonSuccess('', ['medicine' => $med]);
    else jsonError('Medicine not found.');
}

if ($action === 'save') {
    if (!isAdmin()) jsonError('Unauthorized.');
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $generic = trim($_POST['generic_name'] ?? '');
    $category = intval($_POST['category_id'] ?? 0) ?: null;
    $supplier = intval($_POST['supplier_id'] ?? 0) ?: null;
    $unit = trim($_POST['unit'] ?? 'Strip');
    $strength = trim($_POST['strength'] ?? '');
    $purchase = floatval($_POST['purchase_price'] ?? 0);
    $sale = floatval($_POST['sale_price'] ?? 0);
    $stock = intval($_POST['stock_quantity'] ?? 0);
    $minStock = intval($_POST['min_stock_alert'] ?? 10);
    $rack = trim($_POST['rack_location'] ?? '');
    $rx = intval($_POST['is_prescription_required'] ?? 0);
    $desc = trim($_POST['description'] ?? '');
    
    if (!$name) jsonError('Medicine name is required.');
    
    if ($id > 0) {
        $stmt = $db->prepare("UPDATE medicines SET name=?, generic_name=?, category_id=?, supplier_id=?, unit=?, strength=?, purchase_price=?, sale_price=?, stock_quantity=?, min_stock_alert=?, rack_location=?, is_prescription_required=?, description=? WHERE id=?");
        $stmt->execute([$name, $generic, $category, $supplier, $unit, $strength, $purchase, $sale, $stock, $minStock, $rack, $rx, $desc, $id]);
        logActivity('UPDATE_MEDICINE', "Updated medicine: $name");
        jsonSuccess('Medicine updated successfully.');
    } else {
        $stmt = $db->prepare("INSERT INTO medicines (name, generic_name, category_id, supplier_id, unit, strength, purchase_price, sale_price, stock_quantity, min_stock_alert, rack_location, is_prescription_required, description) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $generic, $category, $supplier, $unit, $strength, $purchase, $sale, $stock, $minStock, $rack, $rx, $desc]);
        logActivity('ADD_MEDICINE', "Added medicine: $name");
        jsonSuccess('Medicine added successfully.');
    }
}

if ($action === 'delete') {
    if (!isAdmin()) jsonError('Unauthorized.');
    $id = intval($_POST['id'] ?? 0);
    $stmt = $db->prepare("UPDATE medicines SET is_active=0 WHERE id=?");
    $stmt->execute([$id]);
    logActivity('DELETE_MEDICINE', "Deleted medicine ID: $id");
    jsonSuccess('Medicine deleted.');
}

if ($action === 'adjust_stock') {
    if (!isAdmin()) jsonError('Unauthorized.');
    $id = intval($_POST['id'] ?? 0);
    $type = $_POST['type'] === 'add' ? 'add' : 'remove';
    $qty = intval($_POST['qty'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    
    if ($qty <= 0) jsonError('Invalid quantity.');
    
    $op = $type === 'add' ? '+' : '-';
    $stmt = $db->prepare("UPDATE medicines SET stock_quantity = stock_quantity $op ? WHERE id = ?");
    $stmt->execute([$qty, $id]);
    logActivity('ADJUST_STOCK', "Stock $type $qty for medicine ID: $id. Reason: $reason");
    jsonSuccess("Stock $type successfully.");
}

if ($action === 'search_pos') {
    // Search for POS
    $search = '%' . trim($_GET['q'] ?? '') . '%';
    $stmt = $db->prepare("SELECT id, name, generic_name, sale_price, stock_quantity, unit, is_prescription_required FROM medicines WHERE is_active=1 AND (name LIKE ? OR generic_name LIKE ?) AND stock_quantity > 0 ORDER BY name LIMIT 15");
    $stmt->execute([$search, $search]);
    $medicines = $stmt->fetchAll();
    jsonSuccess('', ['medicines' => $medicines]);
}
?>
