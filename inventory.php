<?php
session_start();

// 1. Security Check: Only Admin (1) and RDC Coordinator (3) can manage inventory
if(!isset($_SESSION['user_id']) || ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 3)){ 
    header("Location: index.php");
    exit;
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "isdn_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("Database Connection Failed: ".$conn->connect_error);

$message = '';

// 2. Handle Stock Synchronization (Update)
if(isset($_POST['update_stock'])){
    $product_id = (int)$_POST['product_id'];
    $new_quantity = (int)$_POST['quantity'];

    // Update the products table directly (Centralized Inventory Model)
    $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE product_id = ?");
    $stmt->bind_param("ii", $new_quantity, $product_id);

    if($stmt->execute()){
        $message = "Stock level synchronized successfully!";
    } else {
        $message = "Error updating stock: " . $conn->error;
    }
}

// 3. Fetch all products to display current stock levels
$res = $conn->query("SELECT product_id, name, price, stock FROM products ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISDN | Inventory Control</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-navy: #0f172a;
            --accent-blue: #3b82f6;
            --bg-gray: #f8fafc;
            --healthy: #10b981;
            --low: #f59e0b;
            --critical: #ef4444;
        }

        body { margin: 0; font-family: 'Inter', sans-serif; background-color: var(--bg-gray); color: #1e293b; }
        
        .header { background: #fff; padding: 20px 40px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .container { padding: 40px; max-width: 1200px; margin: auto; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 25px; background: #dcfce7; color: #166534; font-weight: 500; }
        
        .inventory-table { width: 100%; background: #fff; border-collapse: collapse; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        .inventory-table th { background: #f1f5f9; padding: 15px; text-align: left; font-size: 0.85rem; text-transform: uppercase; color: #64748b; }
        .inventory-table td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        
        .stock-input { width: 80px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 6px; text-align: center; font-weight: 600; }
        .sync-btn { background: var(--accent-blue); color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .sync-btn:hover { background: #2563eb; }

        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; }
        .healthy { background: #d1fae5; color: #065f46; }
        .low { background: #fef3c7; color: #92400e; }
        .critical { background: #fee2e2; color: #991b1b; }

        .back-link { text-decoration: none; color: #64748b; font-weight: 500; }
    </style>
</head>
<body>

<div class="header">
    <div>
        <h2 style="margin:0;">Inventory Control Center</h2>
        <p style="margin:5px 0 0; color: #64748b; font-size: 0.9rem;">Update and monitor stock levels across the national network.</p>
    </div>
    <a href="admin_dashboard.php" class="back-link">← Back to Dashboard</a>
</div>

<div class="container">
    <?php if($message): ?>
        <div class="alert"><?= $message ?></div>
    <?php endif; ?>

    <table class="inventory-table">
        <thead>
            <tr>
                <th>Product Info</th>
                <th>Price (LKR)</th>
                <th>Current Stock</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
                <?php 
                    // Logic for status badges
                    $status_class = 'healthy';
                    $status_text = 'IN STOCK';
                    if($row['stock'] <= 0) { $status_class = 'critical'; $status_text = 'OUT OF STOCK'; }
                    elseif($row['stock'] < 15) { $status_class = 'low'; $status_text = 'LOW STOCK'; }
                ?>
                <tr>
                    <td>
                        <div style="font-weight: 600;">#PRD-<?= $row['product_id'] ?></div>
                        <div style="color: #64748b; font-size: 0.9rem;"><?= htmlspecialchars($row['name']) ?></div>
                    </td>
                    <td><?= number_format($row['price'], 2) ?></td>
                    <form method="POST">
                        <td>
                            <input type="number" name="quantity" class="stock-input" value="<?= $row['stock'] ?>" min="0">
                        </td>
                        <td>
                            <span class="status-badge <?= $status_class ?>"><?= $status_text ?></span>
                        </td>
                        <td>
                            <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                            <button type="submit" name="update_stock" class="sync-btn">Sync Stock</button>
                        </td>
                    </form>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

</body>
</html>