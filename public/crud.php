<?php
session_start();
if (!isset($_SESSION['employee']) || $_SESSION['employee']['role'] !== 'owner') {
    die(" Access Denied");
}
include __DIR__ . '/../config.php';

// CREATE
if(isset($_POST['create'])){
    $stmt = $pdo->prepare("INSERT INTO inventory (product_name,category,cost,price,stock,stock_in_date,expiry_date) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$_POST['product_name'],$_POST['category'],$_POST['cost'],$_POST['price'],$_POST['stock'],$_POST['stock_in_date'],$_POST['expiry_date']]);
    // ✅ Record audit
    addAuditLog($pdo, $_SESSION['employee']['id'], 'Create Product', "Added product:$product_name ($quantity pcs at ₱$price)");

}

// UPDATE
if(isset($_POST['update'])){
    $stmt = $pdo->prepare("UPDATE inventory SET product_name=?, category=?, cost=?,price=?, stock=?, stock_in_date=?, expiry_date=? WHERE id=?");
    $stmt->execute([$_POST['product_name'],$_POST['category'],$_POST['cost'],$_POST['price'],$_POST['stock'],$_POST['stock_in_date'],$_POST['expiry_date'],$_POST['id']]);
 // ✅ Record audit
    addAuditLog($pdo, $_SESSION['employee']['id'], 'Update Product', "Updated product ID: $id ($name)");

}

// DELETE
if(isset($_POST['delete'])){
    $stmt = $pdo->prepare("DELETE FROM inventory WHERE id=?");
    $stmt->execute([$_POST['id']]);    
    // ✅ Record audit
    addAuditLog($pdo, $_SESSION['employee']['id'], 'Delete Product', "Deleted product: $productName (ID: $id)");

}


header("Location: inventory.php");
exit;
?>
