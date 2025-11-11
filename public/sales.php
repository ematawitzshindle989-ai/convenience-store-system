<?php 
include __DIR__ . '/../config.php'; 

session_start();

if (!isset($_SESSION['employee'])) {
    header("Location: ../login.php");
    exit;
}

// ✅ Handle recording of sale
if (isset($_POST['recordSale'])) {
    if (!empty($_POST['product_id']) && !empty($_POST['quantity'])) {
        $salesData = [];
        $grandTotal = 0;

        foreach ($_POST['product_id'] as $pid) {
            $qty = (int)($_POST['quantity'][$pid] ?? 0);
            if ($qty <= 0) continue;

            $stmt = $pdo->prepare("SELECT * FROM inventory WHERE id=?");
            $stmt->execute([$pid]);
            $product_name = $stmt->fetch();

            if ($product_name && $qty <= $product_name['stock']) {
                $total = $product_name['price'] * $qty;
                $costTotal = $product_name['cost'] * $qty;
                $grandTotal += $total;

                $insert = $pdo->prepare("INSERT INTO sales (product_id, quantity, total, created_at) VALUES (?, ?, ?, NOW())");
                $insert->execute([$pid, $qty, $total]);

                $update = $pdo->prepare("UPDATE inventory SET stock = stock - ? WHERE id = ?");
                $update->execute([$qty, $pid]);

                $salesData[] = [
                    'name' => $product_name['product_name'],
                    'price' => $product_name['price'],
                    'qty' => $qty,
                    'total' => $total
                ];
                
    // ✅ Record audit
    addAuditLog($pdo, $_SESSION['employee']['id'], 'Record Sale', "Sold $quantity unit(s) of $product_name");

            }
        }

        $cash = floatval($_POST['cash'] ?? 0);
        $change = $cash - $grandTotal;

        $receipt = [
            'items' => $salesData,
            'total' => $grandTotal,
            'cash' => $cash,
            'change' => $change,
            'date' => date("Y-m-d H:i:s")
        ];

        $_SESSION['receipt'] = $receipt;

        echo "<script>
                alert('✅ Transaction recorded successfully!');
                window.open('sales.php?printReceipt=1', '_blank');
                window.location='sales.php';
              </script>";
        exit;
    } else {
        echo "<script>alert('⚠️ Please select a product and enter quantity before recording.');</script>";
    }
}

// ✅ Print receipt page
if (isset($_GET['printReceipt']) && isset($_SESSION['receipt'])) {
    $r = $_SESSION['receipt'];
    echo "
    <html><head>
    <title>Receipt</title>
    <style>
        body { font-family: monospace; padding: 20px; }
        h2 { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td, th { padding: 4px; border-bottom: 1px solid #ccc; }
        .right { text-align: right; }
        .total { font-weight: bold; }
    </style></head><body onload='window.print()'>
        <h2>🧾 Sales Receipt</h2>
        <p><strong>Date:</strong> {$r['date']}</p>
        <table>
            <tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>";
    foreach ($r['items'] as $i) {
        echo "<tr>
                <td>{$i['name']}</td>
                <td class='right'>{$i['qty']}</td>
                <td class='right'>₱" . number_format($i['price'], 2) . "</td>
                <td class='right'>₱" . number_format($i['total'], 2) . "</td>
              </tr>";
    }
    echo "
        <tr><td colspan='3' class='right total'>Total</td><td class='right total'>₱" . number_format($r['total'], 2) . "</td></tr>
        <tr><td colspan='3' class='right'>Cash</td><td class='right'>₱" . number_format($r['cash'], 2) . "</td></tr>
        <tr><td colspan='3' class='right'>Change</td><td class='right'>₱" . number_format($r['change'], 2) . "</td></tr>
        </table>
        <p style='text-align:center; margin-top:10px;'>Thank you for your purchase!</p>
    </body></html>";
    unset($_SESSION['receipt']);
    exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sales POS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
.sidebar { background-color: #0099cc; height: 100vh; padding: 15px; }
.sidebar a { margin-bottom: 10px; width: 100%; }
.tab { display: none; overflow: hidden;}
.tab-active { display: block; width:790px; height: 95vh;overflow: auto;}
.main-section { background-color: #083B52; color: white; height: 100vh; padding: 20px; }
.transaction-area { background-color: #7DEAFF; height: 100vh; padding: 15px; display: flex; flex-direction: column; justify-content: space-between; }
.total-box { background-color: #006D77; color: white; padding: 15px; border-radius: 8px; }
.btn-switch { background-color: #007B83; color: white; margin-right: 10px; }
.btn-switch.active { background-color: #00B4D8; }
</style>
</head>
<body>

<div class="container-fluid">
<div class="row">
    <!-- Sidebar -->
    <div class="col-1 sidebar d-flex flex-column">
        <a href="../index.php" class="btn btn-light">Dashboard</a>
        <a href="inventory.php" class="btn btn-light">Inventory</a>
        <a class="btn btn-switch active" type="button" onclick="showTab('addSales', this)">Add Sales</a>
        <a class="btn btn-switch" type="button" onclick="showTab('salesTable', this)">View sales</a>
    </div>
  
    <!-- Main Form -->
    <form id="salesForm" method="POST" class="col-11 row g-0">

        <!-- Left: Sales Tabs -->
        <div class="col-7 main-section">
            <div class="d-flex mb-3">
            </div>

          <!-- Add Sales Tab -->
<div id="addSales" class="tab tab-active">
    <h4 class="text-primary mb-3">Record Sale</h4>
    <input type="text" id="productFilter" class="form-control mb-3" placeholder="🔍 Search product...">

    <label>Select Products</label>
    <select id="product_nameSelect" name="product_id[]" class="form-select mb-3" multiple size="6" onchange="this.form.submit()">
        <?php
        $today = date('Y-m-d');
        $stmt = $pdo->query("SELECT * FROM inventory");
        while ($row = $stmt->fetch()) {
            $isExpired = ($row['expiry_date'] < $today);
            $disabled = $isExpired ? 'disabled' : '';
            $label = $isExpired ? "Expired - {$row['product_name']}" : $row['product_name'];
            $selected = (isset($_POST['product_id']) && in_array($row['id'], $_POST['product_id'])) ? 'selected' : '';
            echo "<option value='{$row['id']}' $disabled $selected>$label ({$row['stock']} pcs) - ₱" . number_format($row['price'], 2) . "</option>";
        }
        ?>
    </select>
</div>
            <!-- Sales Table Tab -->
            <div id="salesTable" class="tab">
                <h4 class="text-info mt-3">Sales Table</h4>
                <input type="text" id="salesFilter" class="form-control mb-3" placeholder="🔍 Search sales or date...">
                <table class="table table-bordered table-striped bg-light text-dark">
                    <thead class="table-primary">
                        <tr><th>Date</th><th>Product</th><th>Qty</th><th>Total</th><th>Cost</th><th>Profit</th></tr>
                    </thead>
                    <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT s.*, p.product_name, p.cost FROM sales s JOIN inventory p ON s.product_id=p.id ORDER BY s.created_at DESC");
                    while ($row = $stmt->fetch()) {
                        $costTotal = $row['cost'] * $row['quantity'];
                        $profit = $row['total'] - $costTotal;
                        echo "<tr>
                            <td>{$row['created_at']}</td>
                            <td>{$row['product_name']}</td>
                            <td>{$row['quantity']}</td>
                            <td>₱" . number_format($row['total'], 2) . "</td>
                            <td>₱" . number_format($costTotal, 2) . "</td>
                            <td>₱" . number_format($profit, 2) . "</td>
                        </tr>";
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right: Transaction Area -->
        <div class="col-4 transaction-area rounded-start">
            <h5 class="text-center text-primary mb-3">New Transaction</h5>
            <table class="table table-sm transaction-table bg-white">
                <tbody id="transactionBody">
                    <?php
                    $grandTotal = 0;

                    if (!empty($_POST['product_id'])) {
                        foreach ($_POST['product_id'] as $pid) {
                            $qty = (int)($_POST['quantity'][$pid] ?? 1);
                            $stmt = $pdo->prepare("SELECT * FROM inventory WHERE id=?");
                            $stmt->execute([$pid]);
                            $product = $stmt->fetch();

                            if ($product) {
                                $total = $product['price'] * $qty;
                                $grandTotal += $total;
                                echo "
                                <tr data-id='{$pid}'>
                                    <td>{$product['product_name']}</td>
                                    <td><input type='number' name='quantity[{$pid}]' value='{$qty}' min='1' class='form-control form-control-sm qty-input'></td>
                                    <td class='text-end price' data-price='{$product['price']}'>₱" . number_format($product['price'], 2) . "</td>
                                    <td class='text-end total'>₱" . number_format($total, 2) . "</td>
                                    <td><button type='button' class='btn btn-danger btn-sm delete-btn'>Delete</button></td>
                                </tr>";
                            }
                        }
                    } else {
                        echo "<tr><td colspan='5' class='text-center text-muted'>No transaction yet</td></tr>";
                    }
                    ?>
                </tbody>
            </table>

            <!-- Cash + Total -->
            <div class="mt-auto">
                <div class="mb-3">
                    <label class="form-label">Cash Amount (₱)</label>
                    <input type="number" name="cash" id="cashInput" class="form-control" placeholder="Enter cash given">
                </div>

                <div class="total-box d-flex justify-content-between align-items-center mb-3">
                    <span>Total</span>
                    <span class="fw-bold" id="grandTotalDisplay">₱<?= number_format($grandTotal, 2) ?></span>
                </div>

                <div class="total-box d-flex justify-content-between align-items-center mb-3">
                    <span>Change</span>
                    <span id="changeDisplay" class="fw-bold">₱0.00</span>
                </div>

                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-danger w-50 me-2" onclick="location.reload()">Cancel</button>
                    <button type="submit" name="recordSale" class="btn btn-success w-50">Record Sale</button>
                </div>

                <button type="button" class="btn btn-primary mt-3 w-100" onclick="window.open('sales.php?printReceipt=1', '_blank')">🧾 Print Last Receipt</button>
            </div>
        </div>
    </form>
</div>
</div>



<!-- ✅ JavaScript Section -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>

// Filter products in the select box
const productFilter = document.getElementById('productFilter');
const productSelect = document.getElementById('product_nameSelect');

productFilter.addEventListener('input', function() {
    const filter = this.value.toLowerCase();
    for (let option of productSelect.options) {
        option.style.display = option.text.toLowerCase().includes(filter) ? '' : 'none';
    }
});

document.getElementById('productFilter').addEventListener('keyup', function() {
  const filterText = this.value.toLowerCase();
  const options = document.querySelectorAll('#productSelect option');

  options.forEach(option => {
    const text = option.text.toLowerCase();
    // show only matching items
    option.style.display = text.includes(filterText) ? '' : 'none';
  });
});

document.addEventListener("DOMContentLoaded", function () {
    const transactionBody = document.getElementById("transactionBody");
    const grandTotalDisplay = document.getElementById("grandTotalDisplay");
    const changeDisplay = document.getElementById("changeDisplay");
    const cashInput = document.getElementById("cashInput");

    // Update totals when quantity changes
    transactionBody.addEventListener("input", function (e) {
        if (e.target.classList.contains("qty-input")) {
            const row = e.target.closest("tr");
            const price = parseFloat(row.querySelector(".price").dataset.price);
            const qty = parseInt(e.target.value) || 1;
            const total = price * qty;
            row.querySelector(".total").innerText = "₱" + total.toFixed(2);
            updateGrandTotal();
        }
    });

    // Delete product row
    transactionBody.addEventListener("click", function (e) {
        if (e.target.classList.contains("delete-btn")) {
            e.target.closest("tr").remove();
            updateGrandTotal();
        }
    });

    // Update change dynamically
    cashInput.addEventListener("input", updateChange);

    function updateGrandTotal() {
        let grandTotal = 0;
        document.querySelectorAll("#transactionBody .total").forEach(td => {
            grandTotal += parseFloat(td.innerText.replace("₱", "").replace(",", "")) || 0;
        });
        grandTotalDisplay.innerText = "₱" + grandTotal.toFixed(2);
        updateChange();
    }

    function updateChange() {
        const cash = parseFloat(cashInput.value) || 0;
        const total = parseFloat(grandTotalDisplay.innerText.replace("₱", "").replace(",", "")) || 0;
        const change = cash - total;
        changeDisplay.innerText = "₱" + change.toFixed(2);
    }
});

// Switch between tabs
function showTab(tabId, btn) {
    document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('tab-active'));
    document.getElementById(tabId).classList.add('tab-active');
    document.querySelectorAll('.btn-switch').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}
</script>
</body>
</html>
