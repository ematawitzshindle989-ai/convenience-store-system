<?php 
include __DIR__ . '/../config.php'; 
session_start();
if (!isset($_SESSION['employee'])) {
    header("Location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Entry</title>
    <link rel="stylesheet" href="../assets/css/sales.css">
    <style>
        .tab { display: none; }
        .tab-active { display: block; }
        .tabs button { margin-right: 5px; }
        .receipt { border: 1px solid #ccc; padding: 10px; margin-top: 10px; }
        .filter-input { margin: 10px 0; padding: 6px; width: 50%; }
        .product-quantity-row { margin-top: 10px; }
        .product-quantity-row label { margin-right: 5px; }
        @media print {
            body * { visibility: hidden; }
            #printableReceipt, #printableReceipt * { visibility: visible; }
            #printableReceipt { position: absolute; top: 0; left: 0; width: 100%; }
        }
    </style>
</head>
<body>
<div class="dashboard-link">
    <a href="../index.php" class="btn btn-secondary">Dashboard</a>
</div>

<div class="inventory-container">
    <h2 class="inventory-title"> Record Sale</h2>

    <!-- Tab Buttons -->
    <div class="tabs">
        <button onclick="showTab('addSales')">Add Sales</button>
        <button onclick="showTab('salesTable')">Sales Table</button>
    </div>

    <!-- Add Sales Tab -->
    <div id="addSales" class="tab tab-active">
        <input type="text" id="productFilter" class="filter-input" placeholder="🔍 Search product...">

       <form id="salesForm" method="POST" class="sales-form">
    <label>Select Products</label>
    <select id="productSelect" name="product_id[]" class="form-control product-select" multiple size="6">
        <?php
        $today = date('Y-m-d');
        $stmt = $pdo->query("SELECT * FROM products");

        while ($row = $stmt->fetch()) {
            $isExpired = ($row['expiry_date'] < $today); // assuming you have expiry_date column
            $class = $isExpired ? 'class="expired"' : '';
            $disabled = $isExpired ? 'disabled' : '';
            $label = $isExpired ? "Expired - {$row['product_name']}" : $row['product_name'];

            echo "<option value='{$row['id']}' $class $disabled>
                    $label ({$row['stock']} in stock)
                  </option>";
        }
        ?>
    </select>
            
            <div id="quantityContainer"></div>

            <button type="submit" name="recordSale" class="btn-success mt-2">Record Sale</button>
        </form>

        <?php
        if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recordSale'])) {
            $product_ids = $_POST['product_id'];
            $quantities = $_POST['quantity'];
            $grandTotal = 0;
            $receiptContent = "<h3>Receipt</h3><ul>";
            $hasError = false;

            foreach($product_ids as $pid) {
                $qty = isset($quantities[$pid]) ? (int)$quantities[$pid] : 0;
                if ($qty <= 0) continue;

                $stmt = $pdo->prepare("SELECT * FROM products WHERE id=?");
                $stmt->execute([$pid]);
                $product = $stmt->fetch();

                if ($product) {
                    if ($product['stock'] >= $qty) {
                        $total = $product['price'] * $qty;
                        $grandTotal += $total;

                        $pdo->prepare("INSERT INTO sales (product_id, quantity, total) VALUES (?,?,?)")
                            ->execute([$pid, $qty, $total]);

                        $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id=?")
                            ->execute([$qty, $pid]);

                        $receiptContent .= "<li>{$product['product_name']} x $qty = ₱" . number_format($total, 2) . "</li>";
                    } else {
                        echo "<div class='alert-danger'>❌ Not enough stock for <strong>{$product['product_name']}</strong>! (Available: {$product['stock']})</div>";
                        $hasError = true;
                    }
                }
            }

            $receiptContent .= "</ul><strong>Total: ₱" . number_format($grandTotal, 2) . "</strong>";

            if (!$hasError && $grandTotal > 0) {
                echo "<div id='printableReceipt' class='receipt'>{$receiptContent}<br>
                      <button onclick='printReceipt()' class='btn btn-primary mt-2'>🖨 Print Receipt</button></div>";
                echo "<script>alert('✅ Transaction recorded successfully!');</script>";
            } else {
                echo "<script>alert('⚠ Some items could not be processed due to insufficient stock.');</script>";
            }
        }
        ?>
    </div>

    <!-- Sales Table Tab -->
  <!-- Sales Table Tab -->
<div id="salesTable" class="tab">
    <h4 class="mt-4">Detailed Sales</h4>
    <input type="text" id="salesFilter" class="filter-input" placeholder="🔍 Search sales or date...">

    <table class="inventory-table" id="salesTableData">
        <thead>
            <tr>
                <th>Date</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Total (₱)</th>
                <th>Cost (₱)</th>
                <th>Profit (₱)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $stmt = $pdo->query("
                SELECT s.*, p.product_name, p.cost, p.price
                FROM sales s
                JOIN products p ON s.product_id = p.id
                ORDER BY s.created_at DESC
            ");

            $totalSales = 0;
            $totalCost = 0;

            while ($row = $stmt->fetch()) {
                $costTotal = $row['cost'] * $row['quantity'];
                $profit = $row['total'] - $costTotal;

                $totalSales += $row['total'];
                $totalCost += $costTotal;

                echo "<tr>
                        <td>{$row['created_at']}</td>
                        <td>{$row['product_name']}</td>
                        <td>{$row['quantity']}</td>
                        <td>₱" . number_format($row['total'], 2) . "</td>
                        <td>₱" . number_format($costTotal, 2) . "</td>
                        <td>₱" . number_format($profit, 2) . "</td>
                      </tr>";
            }

            $totalProfit = $totalSales - $totalCost;
            ?>
        </tbody>
        <tfoot>
            <tr style="font-weight: bold; background-color: #f3f3f3;">
                <td colspan="3" style="text-align:right;">TOTALS:</td>
                <td>₱<?= number_format($totalSales, 2) ?></td>
                <td>₱<?= number_format($totalCost, 2) ?></td>
                <td>₱<?= number_format($totalProfit, 2) ?></td>
            </tr>
        </tfoot>
    </table>
</div>

<script>
// Tab switching
function showTab(tabId) {
    document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('tab-active'));
    document.getElementById(tabId).classList.add('tab-active');
}

// Print receipt
function printReceipt() {
    window.print();
}

// Filter for Add Sales
document.getElementById('productFilter').addEventListener('keyup', function() {
    const filterText = this.value.toLowerCase();
    document.querySelectorAll('#productSelect option').forEach(option => {
        const text = option.text.toLowerCase();
        option.style.display = text.includes(filterText) ? '' : 'none';
    });
});

// Dynamic quantity fields
document.getElementById('productSelect').addEventListener('change', function() {
    const container = document.getElementById('quantityContainer');
    container.innerHTML = '';

    Array.from(this.selectedOptions).forEach(option => {
        const pid = option.value;
        const pname = option.text;
        const div = document.createElement('div');
        div.className = 'product-quantity-row';
        div.innerHTML = `
            <label>${pname}</label>
            <input type="number" name="quantity[${pid}]" class="form-control" min="1" placeholder="Enter quantity" required>
        `;
        container.appendChild(div);
    });
});

// Filter for Sales Table
document.getElementById('salesFilter').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const rows = document.querySelectorAll('#salesTableData tbody tr');
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
});
</script>
</body>
</html>
