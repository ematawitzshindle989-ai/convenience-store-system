<?php
session_start();
if (!isset($_SESSION['employee'])) {
    header("Location: ../login.php");
    exit;
}


include __DIR__ . '/../config.php';
$role = $_SESSION['employee']['role'];
$search = $_GET['search'] ?? '';

if (!empty($search)) {
    $stmt = $pdo->prepare("SELECT * FROM inventory 
                           WHERE product_name LIKE ? 
                              OR category LIKE ? 
                              OR id LIKE ?");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM inventory");
}

// 🔹 function for rendering rows
function renderProducts($stmt)
{
    if ($stmt->rowCount() === 0) {
        echo "<tr><td colspan='10' style='text-align:center;'>No products found</td></tr>";
        return;
    }

    $today = date("Y-m-d");
    $thresholdDate = date("Y-m-d", strtotime("+7 days")); // how many days before expiry to warn

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // ✅ Default status
        $status = "<span style='color:green;'>●</span> Good";

        // ✅ Expired check
        if (!empty($row['expiry_date']) && $row['expiry_date'] < $today) {
            $status = "<span style='color:red;'>●</span> Expired";
        }
        // ✅ Expiring soon check
        elseif (!empty($row['expiry_date']) && $row['expiry_date'] >= $today && $row['expiry_date'] <= $thresholdDate) {
            $status = "<span style='color:gold;'>●</span> Expiring Soon";
        }
        // ✅ Low stock check
        elseif ($row['stock'] < 20) {
            $status = "<span style='color:orange;'>●</span> Low Stock";
        }

        echo "<tr>
            <td><input type='checkbox' class='selectBox' data-id='{$row['id']}'
                data-name='{$row['product_name']}'
                data-category='{$row['category']}'
                data-cost='{$row['cost']}'
                data-price='{$row['price']}'
                data-stock='{$row['stock']}'
                data-stockin='{$row['stock_in_date']}'
                data-expiry='{$row['expiry_date']}' style='display:none;'></td>
            <td>{$row['id']}</td>
            <td>{$row['product_name']}</td>
            <td>{$row['category']}</td>
            <td>₱" . number_format($row['cost'], 2) . "</td>
            <td>₱" . number_format($row['price'], 2) . "</td>
            <td>{$row['stock']}</td>
            <td>{$row['stock_in_date']}</td>
            <td>{$row['expiry_date']}</td>
            <td>{$status}</td>
        </tr>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Inventory and Sales Management</title>
    <link rel="stylesheet" href="../assets/css/inventory.css">
</head>

<body>


<div class="inventory-container">
   <div class="header-bar">
    <!-- 🔍 Search Form -->
    <form method="GET" action="inventory.php" class="search-form">
        <input type="text" name="search" placeholder="Search by Product Name..." 
               value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>
 
     <div class="dashboard-link">
    <a href="../index.php" class="btn btn-secondary">Dashboard</a>
</div>
</div>

<!-- 📋 Scrollable Table Container -->
<div style="max-height: 400px; overflow-y: auto; border: 1px solid #ccc; border-radius: 8px;">
    <table class="inventory-table table table-striped" id="productTable" style="width: 100%; border-collapse: collapse;">
        <thead style="position: sticky; top: 0; background-color: #007bff; color: white; z-index: 1;">
            <tr>
                <th></th>
                <th>ID</th>
                <th>Name</th>
                <th>Category</th>
                <th>Cost</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Stock In Date</th>
                <th>Expiry Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php renderProducts($stmt); ?>
        </tbody>
    </table>
    
</div>
    <?php if (in_array($role, ['owner', 'manager'])): ?>
<div class="button-group">
        <button id="selectBtn" class="btn-info">Select</button>
        <button id="createBtn" class="btn-success">Create</button>
        <button id="updateBtn" class="btn-warning">Update</button>
        <button id="deleteBtn" class="btn-danger">Delete</button>
    </div>
 <?php endif; ?>
 
<!-- 🔹 Create Form -->
<div id="createForm" class="modal" style="display:none;">
    <form method="POST" action="crud.php" class="modal-content">
        <h3>Add Product</h3>

        <label for="product_name">Product Name</label>
        <input type="text" id="product_name" name="product_name" required>

        <label for="category">Category</label>
        <input type="text" id="category" name="category" required>

        <label for="cost">Cost</label>
        <input type="number" id="cost" name="cost" required>

        <label for="price">Price</label>
        <input type="number" id="price" name="price" required>

        <label for="stock">Stock</label>
        <input type="number" id="stock" name="stock" required>

        <label for="stock_in_date">Stock In Date</label>
        <input type="date" id="stock_in_date" name="stock_in_date" required>

        <label for="expiry_date">Expiry Date</label>
        <input type="date" id="expiry_date" name="expiry_date" required>

        <div class="form-buttons">
            <button type="submit" name="create" class="btn-success">Save</button>
            <button type="button" id="closeCreate" class="btn-close">Cancel</button>
        </div>
    </form>
</div>

<!-- 🔹 Update Form -->
<div id="updateForm" class="modal" style="display:none;">
    <form method="POST" action="crud.php" class="modal-content">
        <h3>Update Product</h3>

        <input type="hidden" name="id" id="editId">

        <label>Product Name</label>
        <input type="text" name="product_name" id="editName" required>

        <label>Category</label>
        <input type="text" name="category" id="editCategory" required>

        <label>Cost</label>
        <input type="number" name="cost" id="editCost" required>

        <label>Price</label>
        <input type="number" name="price" id="editPrice" required>

        <label>Stock</label>
        <input type="number" name="stock" id="editStock" required>

        <label>Stock In Date</label>
        <input type="date" name="stock_in_date" id="editStockIn" required>

        <label>Expiry Date</label>
        <input type="date" name="expiry_date" id="editExpiry" required>

        <div class="form-buttons">
            <button type="submit" name="update" class="btn-warning">Update</button>
            <button type="button" id="closeUpdate" class="btn-close">Cancel</button>
        </div>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {

    // Toggle checkbox visibility
    document.getElementById('selectBtn').addEventListener('click', function () {
        document.querySelectorAll('.selectBox').forEach(cb => {
            cb.style.display = cb.style.display === 'none' ? 'inline-block' : 'none';
        });
    });

    // Show/close Create form
    document.getElementById('createBtn').addEventListener('click', () => {
        document.getElementById('createForm').style.display = 'flex';
    });
    document.getElementById('closeCreate').addEventListener('click', () => {
        document.getElementById('createForm').style.display = 'none';
    });

    // Show Update form
    document.getElementById('updateBtn').addEventListener('click', function () {
        const selected = Array.from(document.querySelectorAll('.selectBox')).filter(cb => cb.checked);
        if (selected.length !== 1) {
            alert("Please select exactly one product to update.");
            return;
        }

        const cb = selected[0];
        document.getElementById('editId').value = cb.dataset.id;
        document.getElementById('editName').value = cb.dataset.name;
        document.getElementById('editCategory').value = cb.dataset.category;
        document.getElementById('editCost').value = cb.dataset.cost;
        document.getElementById('editPrice').value = cb.dataset.price;
        document.getElementById('editStock').value = cb.dataset.stock;
        document.getElementById('editStockIn').value = cb.dataset.stockin;
        document.getElementById('editExpiry').value = cb.dataset.expiry;

        document.getElementById('updateForm').style.display = 'flex';
    });

    // Close Update form
    document.getElementById('closeUpdate').addEventListener('click', function () {
        document.getElementById('updateForm').style.display = 'none';
    });

    // Delete product
    document.getElementById('deleteBtn').addEventListener('click', function () {
        const selected = Array.from(document.querySelectorAll('.selectBox')).filter(cb => cb.checked);
        if (selected.length !== 1) {
            alert("Please select exactly one product to delete.");
            return;
        }

        if (confirm("Do you really want to delete this product?")) {
            const formData = new FormData();
            formData.append('delete', true);
            formData.append('id', selected[0].dataset.id);

            fetch('crud.php', {
                method: 'POST',
                body: formData
            }).then(() => location.reload());
        }
    });

});
</script>

</body>
</html>
