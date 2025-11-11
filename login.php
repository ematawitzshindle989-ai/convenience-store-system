<?php
include __DIR__ . '/config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id = $_POST['employee_id'] ?? '';
    $pin = $_POST['pin'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM employees WHERE employee_id = ?");
    $stmt->execute([$employee_id]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($employee && password_verify($pin, $employee['pin'])) {
        $_SESSION['employee'] = [
            'id' => $employee['id'], // ✅ store actual primary key
            'employee_id' => $employee['employee_id'],
            'fullname' => $employee['fullname'],
            'role' => $employee['role']
        ];
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid Employee ID or PIN.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Employee Login</title>
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

<div class="overlay">
    <div class="login-box">
        <h1> Login for access!</h1>

        <?php if (!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post">
            <label>Employee ID</label>
            <input type="text" name="employee_id" placeholder="Enter your ID" required>

            <label>Pin</label>
            <input type="password" name="pin" placeholder="Enter your PIN" required>

            <div class="btn-group">
                <button type="submit" class="btn">Login</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
