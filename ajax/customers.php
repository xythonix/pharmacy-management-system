<?php
require_once '../includes/config.php';
requireLogin('../index.php');

$db = getDB();
$action = $_REQUEST['action'] ?? 'list';

// ============ CATEGORIES ============
if (strpos($action, 'cat_') === 0) {
    $act = substr($action, 4);
    if ($act === 'list') {
        $stmt = $db->query("SELECT c.*, COUNT(m.id) as med_count FROM categories c LEFT JOIN medicines m ON c.id=m.category_id AND m.is_active=1 WHERE c.is_active=1 GROUP BY c.id ORDER BY c.name");
        jsonSuccess('', ['categories' => $stmt->fetchAll()]);
    }
    if ($act === 'save') {
        if (!isAdmin()) jsonError('Unauthorized.');
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if (!$name) jsonError('Name required.');
        if ($id) {
            $db->prepare("UPDATE categories SET name=?, description=? WHERE id=?")->execute([$name, $desc, $id]);
            jsonSuccess('Category updated.');
        } else {
            $db->prepare("INSERT INTO categories (name,description) VALUES (?,?)")->execute([$name, $desc]);
            jsonSuccess('Category added.');
        }
    }
    if ($act === 'delete') {
        if (!isAdmin()) jsonError('Unauthorized.');
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE categories SET is_active=0 WHERE id=?")->execute([$id]);
        jsonSuccess('Category deleted.');
    }
    if ($act === 'get') {
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM categories WHERE id=?");
        $stmt->execute([$id]);
        jsonSuccess('', ['category' => $stmt->fetch()]);
    }
}

// ============ SUPPLIERS ============
if (strpos($action, 'sup_') === 0) {
    $act = substr($action, 4);
    if ($act === 'list') {
        $search = '%' . trim($_GET['search'] ?? '') . '%';
        if ($_GET['search'] ?? '') {
            $stmt = $db->prepare("SELECT s.*, COUNT(m.id) as med_count FROM suppliers s LEFT JOIN medicines m ON s.id=m.supplier_id AND m.is_active=1 WHERE s.is_active=1 AND (s.name LIKE ? OR s.contact_person LIKE ? OR s.phone LIKE ?) GROUP BY s.id ORDER BY s.name");
            $stmt->execute([$search, $search, $search]);
        } else {
            $stmt = $db->query("SELECT s.*, COUNT(m.id) as med_count FROM suppliers s LEFT JOIN medicines m ON s.id=m.supplier_id AND m.is_active=1 WHERE s.is_active=1 GROUP BY s.id ORDER BY s.name");
        }
        jsonSuccess('', ['suppliers' => $stmt->fetchAll()]);
    }
    if ($act === 'get') {
        $id = intval($_GET['id'] ?? 0);
        $stmt = $db->prepare("SELECT * FROM suppliers WHERE id=?");
        $stmt->execute([$id]);
        jsonSuccess('', ['supplier' => $stmt->fetch()]);
    }
    if ($act === 'save') {
        if (!isAdmin()) jsonError('Unauthorized.');
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $contact = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $phone2 = trim($_POST['phone2'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        if (!$name) jsonError('Supplier name required.');
        if ($id) {
            $db->prepare("UPDATE suppliers SET name=?,contact_person=?,phone=?,phone2=?,email=?,address=?,city=? WHERE id=?")->execute([$name,$contact,$phone,$phone2,$email,$address,$city,$id]);
            jsonSuccess('Supplier updated.');
        } else {
            $db->prepare("INSERT INTO suppliers (name,contact_person,phone,phone2,email,address,city) VALUES (?,?,?,?,?,?,?)")->execute([$name,$contact,$phone,$phone2,$email,$address,$city]);
            jsonSuccess('Supplier added.');
        }
    }
    if ($act === 'delete') {
        if (!isAdmin()) jsonError('Unauthorized.');
        $id = intval($_POST['id'] ?? 0);
        $db->prepare("UPDATE suppliers SET is_active=0 WHERE id=?")->execute([$id]);
        jsonSuccess('Supplier deleted.');
    }
}

// ============ CUSTOMERS ============
if ($action === 'search') {
    $q = '%' . trim($_GET['q'] ?? '') . '%';
    $stmt = $db->prepare("SELECT id, name, phone, city, outstanding_balance FROM customers WHERE is_active=1 AND (name LIKE ? OR phone LIKE ?) LIMIT 10");
    $stmt->execute([$q, $q]);
    jsonSuccess('', ['customers' => $stmt->fetchAll()]);
}
if ($action === 'list') {
    $search = '%' . trim($_GET['search'] ?? '') . '%';
    if ($_GET['search'] ?? '') {
        $stmt = $db->prepare("SELECT * FROM customers WHERE is_active=1 AND (name LIKE ? OR phone LIKE ? OR city LIKE ?) ORDER BY name");
        $stmt->execute([$search, $search, $search]);
    } else {
        $stmt = $db->query("SELECT * FROM customers WHERE is_active=1 ORDER BY name");
    }
    jsonSuccess('', ['customers' => $stmt->fetchAll()]);
}
if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM customers WHERE id=?");
    $stmt->execute([$id]);
    $cust = $stmt->fetch();
    // Get sales history
    $stmt2 = $db->prepare("SELECT * FROM sales WHERE customer_id=? ORDER BY created_at DESC LIMIT 10");
    $stmt2->execute([$id]);
    $sales = $stmt2->fetchAll();
    $stmt3 = $db->prepare("SELECT * FROM customer_payments WHERE customer_id=? ORDER BY created_at DESC LIMIT 10");
    $stmt3->execute([$id]);
    $payments = $stmt3->fetchAll();
    jsonSuccess('', ['customer' => $cust, 'sales' => $sales, 'payments' => $payments]);
}
if ($action === 'save') {
    if (!isAdmin()) jsonError('Unauthorized.');
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $credit_limit = floatval($_POST['credit_limit'] ?? 0);
    if (!$name) jsonError('Customer name required.');
    if ($id) {
        $db->prepare("UPDATE customers SET name=?,phone=?,address=?,city=?,credit_limit=? WHERE id=?")->execute([$name,$phone,$address,$city,$credit_limit,$id]);
        jsonSuccess('Customer updated.');
    } else {
        $db->prepare("INSERT INTO customers (name,phone,address,city,credit_limit) VALUES (?,?,?,?,?)")->execute([$name,$phone,$address,$city,$credit_limit]);
        jsonSuccess('Customer added.');
    }
}
if ($action === 'delete') {
    if (!isAdmin()) jsonError('Unauthorized.');
    $id = intval($_POST['id'] ?? 0);
    $db->prepare("UPDATE customers SET is_active=0 WHERE id=?")->execute([$id]);
    jsonSuccess('Customer deleted.');
}
if ($action === 'receive_payment') {
    if (!isAdmin()) jsonError('Unauthorized.');
    $customer_id = intval($_POST['customer_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $date = $_POST['payment_date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');
    if ($amount <= 0) jsonError('Invalid amount.');
    $db->prepare("INSERT INTO customer_payments (customer_id,amount,payment_date,notes,received_by) VALUES (?,?,?,?,?)")->execute([$customer_id,$amount,$date,$notes,$_SESSION['user_id']]);
    $db->prepare("UPDATE customers SET outstanding_balance = GREATEST(0, outstanding_balance - ?) WHERE id=?")->execute([$amount,$customer_id]);
    logActivity('RECEIVE_PAYMENT', "Received Rs.$amount from customer ID: $customer_id");
    jsonSuccess('Payment recorded.');
}
?>
