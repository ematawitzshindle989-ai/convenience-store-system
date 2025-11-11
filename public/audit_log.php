<?php
include __DIR__ . '/../config.php';
session_start();

// ✅ Ensure only logged-in employees can view
if (!isset($_SESSION['employee'])) {
    header("Location: ../login.php");
    exit;
}

// ✅ Get the employee role from session
$role = $_SESSION['employee']['role'] ?? '';

// ✅ Restrict access to owner and manager only
if (!in_array($role, ['owner', 'manager'])) {
    echo "<script>alert('Access denied. Admin or Manager only.'); window.location='report.php';</script>";
    exit;
}

// ✅ Fetch audit logs with proper table reference
$stmt = $pdo->query("
    SELECT 
        a.id, 
        e.employee_id, 
        a.action, 
        a.description, 
        a.timestamp
    FROM audit_log a
    JOIN employees e ON a.employee_id = e.id
    ORDER BY a.timestamp DESC
");

$auditLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Log</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: rgb(132, 212, 255);
            margin: 0;
            padding: 0;
        }

        nav {
            background-color: #003366;
            padding: 12px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin: 0 15px;
            font-weight: bold;
        }

        nav a:hover {
            text-decoration: underline;
        }

        .container {
            background: white;
            margin: 30px auto;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }

        h2 {
            text-align: center;
            color: #003366;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            border: 1px solid #aaa;
            padding: 10px;
            text-align: left;
        }

        th {
            background-color: #003366;
            color: white;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .search-box {
            text-align: right;
            margin-bottom: 10px;
        }

        input[type="text"] {
            padding: 6px;
            border-radius: 4px;
            border: 1px solid #ccc;
            width: 250px;
        }
    </style>
</head>
<body>

<nav>
    <a href="../index.php">Dashboard</a>
    <a href="inventory.php">Inventory</a>
    <a href="sales.php">Sales</a>
    <a href="audit_log.php">Audit Logs</a>
    <a href="logout.php" style="float:right;">Logout</a>
</nav>

<div class="container">
    <h2>Audit Log Records</h2>

    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Search by user or action...">
    </div>

    <table id="auditTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Action</th>
                <th>Description</th>
                <th>Timestamp</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($auditLogs)): ?>
                <?php foreach ($auditLogs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars($log['id']); ?></td>
                        <td><?= htmlspecialchars($log['employee_id']); ?></td>
                        <td><?= htmlspecialchars($log['action']); ?></td>
                        <td><?= htmlspecialchars($log['description']); ?></td>
                        <td><?= htmlspecialchars($log['timestamp']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" style="text-align:center;">No audit records found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    // 🔍 Search filter
    const searchInput = document.getElementById('searchInput');
    const rows = document.querySelectorAll('#auditTable tbody tr');

    searchInput.addEventListener('keyup', function() {
        const searchValue = this.value.toLowerCase();
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(searchValue) ? '' : 'none';
        });
    });
</script>

</body>
</html>
