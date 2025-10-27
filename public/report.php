<?php
session_start();
if (!isset($_SESSION['employee'])) {
    header("Location: ../login.php");
    exit;
}

$role = $_SESSION['employee']['role'];

// ✅ Only Owner/Manager can access reports
if ($role !== 'owner' && $role !== 'manager') {
    echo "<h2 style='color:red;text-align:center;'>⛔ Access Denied. Only the Owner or Manager can view reports.</h2>";
    exit;
}

include __DIR__ . '/../config.php';
date_default_timezone_set("Asia/Manila");

$today = date("Y-m-d");

/* ==============================
   📊 SALES REPORT
================================ */
$sales = $pdo->query("
    SELECT p.product_name, 
           SUM(s.quantity) as total_qty, 
           SUM(s.quantity * p.price) as total_sales
    FROM sales s
    JOIN products p ON s.product_id = p.id
    GROUP BY p.id
")->fetchAll(PDO::FETCH_ASSOC);

/* ==============================
   📊 INVENTORY REPORT
================================ */
// Low Stock
$lowStock = $pdo->query("SELECT * FROM products WHERE stock < 20")->fetchAll(PDO::FETCH_ASSOC);

// Expired
$expired = $pdo->query("SELECT * FROM products WHERE expiry_date < '$today'")->fetchAll(PDO::FETCH_ASSOC);

// Expiring Soon (within 7 days)
$expiringSoon = $pdo->query("
    SELECT * FROM products 
    WHERE expiry_date BETWEEN '$today' AND DATE_ADD('$today', INTERVAL 7 DAY)
")->fetchAll(PDO::FETCH_ASSOC);

// High Demand (sold > 50 in last 30 days)
$highDemand = $pdo->query("
    SELECT p.product_name, SUM(s.quantity) as total_sold 
    FROM sales s
    JOIN products p ON s.product_id = p.id
    WHERE s.sale_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY s.product_id
    HAVING total_sold > 50
")->fetchAll(PDO::FETCH_ASSOC);

/* ==============================
   📊 MONTHLY PROFIT REPORT
================================ */
$month = date("Y-m"); // Current year-month (e.g. 2025-09)



/**EDIT NI BADIDAY 
 * 
 *Add ug cost_price sa database
 *Edit inventory for table 
 * 
 * 
 */


$monthlyProfit = $pdo->prepare("
    SELECT 
        SUM((p.price - p.cost) * s.quantity) AS total_profit
    FROM sales s
    JOIN products p ON s.product_id = p.id
    WHERE DATE_FORMAT(s.sale_date, '%Y-%m') = :month
");
$monthlyProfit->execute(['month' => $month]);
$profitData = $monthlyProfit->fetch(PDO::FETCH_ASSOC);
$totalProfit = $profitData['total_profit'] ?? 0;

?>


<!DOCTYPE html>
<html>
<head>
    <title>Reports Dashboard</title>
    <link rel="stylesheet" href="../assets/css/report.css">
</head>
<body>
    <div class="dashboard-btn">
    <a href="../index.php" class="btn btn-secondary">Dashboard</a>
</div>
    <h2>Reports Dashboard</h2>

    <!-- 🔹 Tabs -->
    <div class="tabs">
        <button class="tab-btn active" data-tab="sales"> Sales Report</button>
        <button class="tab-btn" data-tab="inventory"> Inventory Report</button>
    </div>

    <!-- ================= SALES REPORT ================= -->
    <div id="sales" class="tab-content active">
        <h3>Sales Report</h3>
        <?php if (count($sales) > 0): ?>

<h4>Monthly Profit (<?= date("F Y") ?>)</h4>
<p style="font-size:18px;font-weight:bold;color:green;">
    ₱<?= number_format($totalProfit, 2) ?>
</p>


            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Total Quantity Sold</th>
                        <th>Total Sales (₱)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['product_name']) ?></td>
                            <td><?= $s['total_qty'] ?></td>
                            <td>₱<?= number_format($s['total_sales'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No sales data available.</p>
        <?php endif; ?>
    </div>
<!-- ================= INVENTORY REPORT ================= -->
  <div id="inventory" class="tab-content">
    <h3>Inventory Report</h3>

    <div class="report-container">
      <div class="report-card">
        <h2>Low Stock</h2>
        <p>View items with low quantity.</p>
        <a href="#lowStockModal" class="report-btn">View Report</a>
      </div>

      <div class="report-card">
        <h2>Expired</h2>
        <p>Check products that have already expired.</p>
        <a href="#expiredModal" class="report-btn">View Report</a>
      </div>

      <div class="report-card">
        <h2>Expiring Soon</h2>
        <p>See items nearing expiration date.</p>
        <a href="#expiringSoonModal" class="report-btn">View Report</a>
      </div>

      <div class="report-card">
        <h2>High Demand</h2>
        <p>Track products with high sales demand.</p>
        <a href="#highDemandModal" class="report-btn">View Report</a>
      </div>
  <!-- ========== MODALS (Pure PHP + HTML) ========== -->

  <!-- Low Stock Modal -->
  <div id="lowStockModal" class="modal">
    <div class="modal-content">
      <a href="#" class="close-btn">&times;</a>
      <h4> Low Stock</h4>
      <?php if (count($lowStock) > 0): ?>
        <table>
          <thead>
           
            <tr>
                
              <th>Product</th>
              <th>Stock Left</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lowStock as $p): ?>
              <tr>
                <td><?= htmlspecialchars($p['product_name']) ?></td>
                <td><?= $p['stock'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p>No low stock products.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Expired Modal -->
  <div id="expiredModal" class="modal">
    <div class="modal-content">
      <a href="#" class="close-btn">&times;</a>
      <h4> Expired</h4>
      <?php if (count($expired) > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Expiry Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($expired as $p): ?>
              <tr>
                <td><?= htmlspecialchars($p['product_name']) ?></td>
                <td><?= $p['expiry_date'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p>No expired products.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Expiring Soon Modal -->
  <div id="expiringSoonModal" class="modal">
    <div class="modal-content">
      <a href="#" class="close-btn">&times;</a>
      <h4>Expiring Soon</h4>
      <?php if (count($expiringSoon) > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Expiry Date</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($expiringSoon as $p): ?>
              <tr>
                <td><?= htmlspecialchars($p['product_name']) ?></td>
                <td><?= $p['expiry_date'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p>No products expiring soon.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- High Demand Modal -->
  <div id="highDemandModal" class="modal">
    <div class="modal-content">
      <a href="#" class="close-btn">&times;</a>
      <h4> High Demand (last 30 days)</h4>
      <?php if (count($highDemand) > 0): ?>
        <table>
          <thead>
            <tr>
              <th>Product</th>
              <th>Sold</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($highDemand as $p): ?>
              <tr>
                <td><?= htmlspecialchars($p['product_name']) ?></td>
                <td><?= $p['total_sold'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p>No high demand products.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
    <script>
        // 🔹 Tab switching
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById(btn.dataset.tab).classList.add('active');
            });
        });
    </script>
</body>
</html>
