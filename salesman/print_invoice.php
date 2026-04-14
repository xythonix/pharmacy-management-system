<?php
// Redirect to admin print_invoice since it's the same functionality
require_once '../includes/config.php';
requireLogin('../index.php');
$id = intval($_GET['id'] ?? 0);
header("Location: ../admin/print_invoice.php?id=$id");
exit;
?>
