<?php
session_start();
include __DIR__ . '/config.php'; // config.php is in root

if (!isset($_SESSION['employee'])) {
    header("Location: login.php");
    exit;
}
$employee = $_SESSION['employee'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Convenience Store Dashboard</title>
    <link rel="stylesheet" href="assets/css/index.css"> <!-- assets folder is in root -->
</head>
<body class="notif">

<?php if ($employee['role'] === 'owner'): ?>
    <div id="role-alert" class="alert alert-owner">
        Welcome Owner <?= htmlspecialchars($employee['fullname']); ?>! You have full access.
    </div>
<?php elseif ($employee['role'] === 'manager'): ?>
    <div id="role-alert" class="alert alert-manager">
        Welcome Manager <?= htmlspecialchars($employee['fullname']); ?>! You can view reports and monitor operations.
    </div>
<?php elseif ($employee['role'] === 'cashier'): ?>
    <div id="role-alert" class="alert alert-cashier">
        Welcome Cashier <?= htmlspecialchars($employee['fullname']); ?>! You can handle transactions.
    </div>
<?php endif; ?>

<h1 class="title">Convenience Store Management System</h1>

<div class="container">
  <div class="row dashboard-cards">

    <!-- Inventory -->
    <div class="col">
      <div class="card">
        <h3> Inventory</h3>
        <p>Manage and monitor products in stock.</p>
        <a href="public/inventory.php" class="btn btn-primary">Go to Inventory</a>
      </div>
    </div>

    <!-- Sales -->
    <div class="col">
      <div class="card">
        <h3> Sales</h3>
        <p>Record and track sales transactions.</p>
        <a href="public/sales.php" class="btn btn-success">Go to Sales</a>
      </div>
    </div>

  <!-- Audit -->
   <?php if ($employee['role'] !== 'cashier'): ?>
    <div class="col">
      <div class="card">
        <h3> Audit</h3>
        <p>View Event</p>
        <a href="public/audit_log.php" class="btn btn-success">Audit</a>
      </div>
    </div>
<?php endif; ?>

    <!-- Reports (Owner & Manager only) -->
    <?php if ($employee['role'] !== 'cashier'): ?>
    <div class="col">
      <div class="card">
        <h3> Reports</h3>
        <p>View daily and monthly sales reports.</p>
        <a href="public/report.php" class="btn btn-info">Go to Reports</a>
      </div>
    </div>
    <?php endif; ?>

    <!-- 👥 View Staff Information (Owner & Manager only) -->
    <?php if ($employee['role'] === 'owner' || $employee['role'] === 'manager'): ?>
    <div class="col">
      <div class="card">
        <h3>Staff Information</h3>
        <p>View and manage staff personal details.</p>
        <a href="public/staff_list.php" class="btn btn-info">View Staff</a>
      </div>
    </div>
    <?php endif; ?>

  </div>

  <!-- Logout -->
  <div class="logout">
    <a href="logout.php" class="btn btn-danger">Logout</a>
  </div>
</div>

<script>
    // Auto hide role alert after few seconds
    setTimeout(() => {
        const alertBox = document.getElementById("role-alert");
        if (alertBox) {
            alertBox.style.transition = "opacity 1s ease";
            alertBox.style.opacity = "0";
            setTimeout(() => alertBox.remove(), 600);
        }
    }, 600); 
</script>

</body>
</html>
