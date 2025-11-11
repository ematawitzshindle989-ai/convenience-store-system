<?php
session_start();
include_once __DIR__ . '/../config.php'; // ✅ PDO connection


$employee = $_SESSION['employee'];

// ✅ Only owner & manager can access staff info
if ($employee['role'] !== 'owner' && $employee['role'] !== 'manager') {
    die("Access Denied. Only Owners and Managers can view this page.");
}

    // ✅ CRUD only if owner
    if ($employee['role'] === 'owner') {
        // Create
        if (isset($_POST['create'])) {
            $pinHash = password_hash($_POST['pin'], PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO employees (employee_id, full_name, birthday, phone, address, role, pin, status) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
            $stmt->execute([
                $_POST['employee_id'],
                $_POST['full_name'],
                $_POST['birthday'],
                $_POST['phone'],
                $_POST['address'],
                $_POST['role'],
                $pinHash
            ]);
            header("Location: staff_list.php");
            exit;
        }

        // Update
        if (isset($_POST['update'])) {
            // Only hash and update PIN if a new PIN is provided
            if (!empty($_POST['pin'])) {
                $pinHash = password_hash($_POST['pin'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE employees 
                                    SET full_name=?, birthday=?, phone=?, address=?, role=?, pin=?, status=? 
                                    WHERE id=?");
                $stmt->execute([
                    $_POST['full_name'],
                    $_POST['birthday'],
                    $_POST['phone'],
                    $_POST['address'],
                    $_POST['role'],
                    $pinHash,
                    $_POST['status'],
                    $_POST['id']
                ]);
            } else {
                // Update without changing PIN
                $stmt = $pdo->prepare("UPDATE employees 
                                    SET full_name=?, birthday=?, phone=?, address=?, role=?, status=? 
                                    WHERE id=?");
                $stmt->execute([
                    $_POST['full_name'],
                    $_POST['birthday'],
                    $_POST['phone'],
                    $_POST['address'],
                    $_POST['role'],
                    $_POST['status'],
                    $_POST['id']
                ]);
            }

            header("Location: staff_list.php");
            exit;
        }

        // Delete
        if (isset($_GET['delete'])) {
            $stmt = $pdo->prepare("DELETE FROM employees WHERE id=?");
            $stmt->execute([$_GET['delete']]);
            header("Location: staff_list.php");
            exit;
        }
    }

    // ✅ Fetch all staff
    $stmt = $pdo->query("SELECT * FROM employees ORDER BY created_at DESC");
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <!DOCTYPE html>
    <html>
    <head>
        <title>Staff List</title>
        <link rel="stylesheet" href="../assets/css/staff_list.css">
    </head>
    <body>
        <h1>👥 Staff List</h1>
        <a href="../index.php" class="btn btn-back">← Back to Dashboard</a>

        <!-- ✅ Add Staff (Owner only) -->
        <?php if ($employee['role'] === 'owner'): ?>
        <h3>Add New Staff</h3>
        <form method="POST" class="form-create">
            <input type="text" name="employee_id" placeholder="Employee ID" required>
            <input type="text" name="full_name" placeholder="Full Name" required>
            <input type="date" name="birthday" required>
            <input type="text" name="phone" placeholder="Phone">
            <input type="text" name="address" placeholder="Address">
            <select name="role" required>
                <option value="cashier">Cashier</option>
                <option value="manager">Manager</option>
                <option value="owner">Owner</option>
            </select>
            <input type="password" name="pin" placeholder="PIN" required>
            <button type="submit" name="create" class="btn btn-create">Create</button>
        </form>
        <?php endif; ?>

    <!-- ✅ Staff Table -->
    <table>
        <tr>
            <th>ID</th>
            <th>Employee ID</th>
            <th>Full Name</th>
            <th>Birthday</th>
            <th>Phone</th>
            <th>Address</th>
            <th>Role</th>
            <th>Status</th>
            <?php if ($employee['role'] === 'owner'): ?>
            <th>Actions</th>
            <?php endif; ?>
        </tr>
        <?php foreach ($employees as $emp): ?>
        <tr>
            <td><?= htmlspecialchars($emp['id']) ?></td>
            <td><?= htmlspecialchars($emp['employee_id']) ?></td>
            <td><?= htmlspecialchars($emp['full_name']) ?></td>
            <td><?= htmlspecialchars($emp['birthday']) ?></td>
            <td><?= htmlspecialchars($emp['phone']) ?></td>
            <td><?= htmlspecialchars($emp['address']) ?></td>
            <td><?= htmlspecialchars($emp['role']) ?></td>
            <td>
                <?php if ($emp['status'] === 'active'): ?>
                    <span class="status-dot active"></span> Active
                <?php else: ?>
                    <span class="status-dot inactive"></span> Inactive
                <?php endif; ?>
            </td>
            <?php if ($employee['role'] === 'owner'): ?>
            <td>
                <!-- Edit Form -->
                <form method="POST" class="form-inline">
                    <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                    <input type="text" name="full_name" value="<?= $emp['full_name'] ?>" required>
                    <input type="date" name="birthday" value="<?= $emp['birthday'] ?>" required>
                    <input type="text" name="phone" value="<?= $emp['phone'] ?>">
                    <input type="text" name="address" value="<?= $emp['address'] ?>">
                    <select name="role" re bquired>
                        <option value="cashier" <?= $emp['role']=='cashier'?'selected':'' ?>>Cashier</option>
                        <option value="manager" <?= $emp['role']=='manager'?'selected':'' ?>>Manager</option>
                        <option value="owner" <?= $emp['role']=='owner'?'selected':'' ?>>Owner</option>
                    </select>
                    <input type="password" name="pin" placeholder="Leave blank to keep current PIN">
                    <select name="status">
                        <option value="active" <?= $emp['status']=='active'?'selected':'' ?>>Active</option>
                        <option value="inactive" <?= $emp['status']=='inactive'?'selected':'' ?>>Inactive</option>
                    </select>
                    <button type="submit" name="update" class="btn btn-edit">Update</button>
                </form>
                <a href="?delete=<?= $emp['id'] ?>" class="btn btn-delete" onclick="return confirm('Are you sure?')">Delete</a>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
