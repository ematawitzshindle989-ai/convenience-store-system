<?php
session_start();
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "convenience_store_db";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$success = false;

// Step 1: Collect personal info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['step'] == '1') {
    $_SESSION['full_name'] = $_POST['full_name'];
    $_SESSION['birthday'] = $_POST['birthday'];
    $_SESSION['phone'] = $_POST['phone'];
    $_SESSION['address'] = $_POST['address'];
    $_SESSION['step'] = 2;
}

// Step 2: Create account (cashier only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['step'] == '2') {
    $fullname = $_SESSION['full_name'];
    $birthday = $_SESSION['birthday'];
    $phone = $_SESSION['phone'];
    $address = $_SESSION['address'];
    $role = 'cashier';

    $employee_id = $_POST['employee_id'];
    $pin = password_hash($_POST['pin'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO employees (full_name, birthday, phone, address, role, employee_id, pin) 
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $fullname, $birthday, $phone, $address, $role, $employee_id, $pin);

    if ($stmt->execute()) {
        $success = true;
       unset($_SESSION['full_name'], $_SESSION['birthday'], $_SESSION['phone'], $_SESSION['address'], $_SESSION['step']);
    } else {
        $error = "Error: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sign Up - Cashier</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        form, .success-box { background: white; padding: 20px; border-radius: 10px; width: 300px; margin: 0 auto; text-align: center; }
        input { width: 100%; padding: 10px; margin: 5px 0; }
        button, .btn { padding: 10px; width: 100%; margin-top: 10px; cursor: pointer; }
        .btn-exit { background: #dc3545; color: white; border: none; text-decoration: none; display: inline-block; padding: 10px 20px; border-radius: 5px; }
        .note { color: #555; font-size: 0.9em; margin-top: 10px; }
        .success-msg { color: green; margin-bottom: 15px; }
    </style>
</head>
<body>

<h2 style="text-align:center;">Cashier Sign Up</h2>

<?php if ($success): ?>
    <div class="success-box">
        <p class="success-msg">✅ Cashier account successfully created!</p>
        <a href="index.php" class="btn-exit">Exit</a>
    </div>

<?php elseif (!isset($_SESSION['step']) || $_SESSION['step'] == 1): ?>
    <!-- Step 1 Form -->
    <form method="POST">
        <input type="hidden" name="step" value="1">
        <input type="text" name="full_name" placeholder="Full Name" required>
        <input type="date" name="birthday" required>
        <input type="text" name="phone" placeholder="Phone Number" required>
        <input type="text" name="address" placeholder="Address" required>
        <button type="submit">Next</button>
        <p class="note">Only cashier accounts can be created here.</p>
    </form>

<?php elseif ($_SESSION['step'] == 2): ?>
    <!-- Step 2 Form -->
    <form method="POST">
        <input type="hidden" name="step" value="2">
        <input type="text" name="employee_id" placeholder="Employee ID" required>
        <input type="password" name="pin" placeholder="PIN Number" minlength="4" maxlength="6" required>
        <button type="submit">Create Cashier Account</button>
    </form>
<?php endif; ?>

</body>
</html>
