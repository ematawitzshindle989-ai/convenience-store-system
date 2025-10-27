<?php
session_start();
if (!isset($_SESSION['employee']) || $_SESSION['employee']['role'] !== 'owner') {
    die("⛔ Access Denied");
}
include __DIR__ . '/../config.php';

// CREATE
if(isset($_POST['create'])){
    $stmt = $pdo->prepare("INSERT INTO products (product_name,category,cost,price,stock,stock_in_date,expiry_date) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$_POST['product_name'],$_POST['category'],$_POST['cost'],$_POST['price'],$_POST['stock'],$_POST['stock_in_date'],$_POST['expiry_date']]);
}

// UPDATE
if(isset($_POST['update'])){
    $stmt = $pdo->prepare("UPDATE products SET product_name=?, category=?, cost=?,price=?, stock=?, stock_in_date=?, expiry_date=? WHERE id=?");
    $stmt->execute([$_POST['product_name'],$_POST['category'],$_POST['cost'],$_POST['price'],$_POST['stock'],$_POST['stock_in_date'],$_POST['expiry_date'],$_POST['id']]);
}

// DELETE
if(isset($_POST['delete'])){
    $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
    $stmt->execute([$_POST['id']]);
}

header("Location: inventory.php");
exit;
?>
