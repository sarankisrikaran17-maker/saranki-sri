<?php
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: index.php"); exit; }

$conn = new mysqli("localhost", "root", "", "isdn_db");

$role = $_SESSION['role_id'];
$u_email = $_SESSION['email'] ?? '';

// 1. Get Search Term
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// 2. Build Base SQL
// If search is active, we add a WHERE clause using LIKE
if(in_array($role, [1, 2, 3, 4, 6])){
    $sql = "SELECT o.*, p.name AS product_name FROM orders o 
            JOIN products p ON o.product_id = p.product_id";
    if($search !== '') {
        $sql .= " WHERE (p.name LIKE ? OR o.customer_name LIKE ? OR o.order_id LIKE ?)";
    }
} else {
    // Customers can only search within their own orders
    $sql = "SELECT o.*, p.name AS product_name FROM orders o 
            JOIN products p ON o.product_id = p.product_id 
            WHERE o.customer_email = ?";
    if($search !== '') {
        $sql .= " AND (p.name LIKE ? OR o.order_id LIKE ?)";
    }
}

$sql .= " ORDER BY o.order_id DESC";
$stmt = $conn->prepare($sql);

// 3. Bind Parameters Dynamically
if(in_array($role, [1, 2, 3, 4, 6])){
    if($search !== '') {
        $param = "%$search%";
        $stmt->bind_param("sss", $param, $param, $param);
    }
} else {
    if($search !== '') {
        $param = "%$search%";
        $stmt->bind_param("sss", $u_email, $param, $param);
    } else {
        $stmt->bind_param("s", $u_email);
    }
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>ISDN | Search Orders</title>
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8fafc; padding: 40px; margin: 0; }
        .container { max-width: 1200px; margin: auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        
        /* Search Bar Styling */
        .search-section { display: flex; gap: 10px; margin-bottom: 30px; }
        .search-input { flex: 1; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 1rem; }
        .btn-search { background: #2563eb; color: white; border: none; padding: 0 25px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-clear { background: #64748b; color: white; text-decoration: none; padding: 12px 20px; border-radius: 8px; font-size: 0.9rem; }

        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f5f9; padding: 12px; text-align: left; color: #475569; font-size: 0.85rem; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; }
        .status { padding: 5px 10px; border-radius: 20px; font-weight: bold; font-size: 11px; }
        .Pending { background: #fef3c7; color: #92400e; }
        .Shipped { background: #dbeafe; color: #1e40af; }
        .Delivered { background: #d1fae5; color: #065f46; }
    </style>
</head>
<body>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>National Order Registry</h2>
        <a href="javascript:history.back()" style="text-decoration:none; color:#64748b;">← Back</a>
    </div>

    <form method="GET" class="search-section">
        <input type="text" name="search" class="search-input" placeholder="Search by Product, Customer Name or Order ID..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn-search">Search</button>
        <?php if($search !== ''): ?>
            <a href="view_orders.php" class="btn-clear">Clear Filter</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Product</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>#ORD-<?= $row['order_id'] ?></td>
                    <td style="font-weight:600; color:#2563eb;"><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= htmlspecialchars($row['customer_name'] ?? 'N/A') ?></td>
                    <td>LKR <?= number_format($row['total_amount'], 2) ?></td>
                    <td>
                        <span class="status <?= $row['order_status'] ?>">
                            <?= strtoupper($row['order_status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center; padding:40px; color:#94a3b8;">No orders match your search criteria.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>