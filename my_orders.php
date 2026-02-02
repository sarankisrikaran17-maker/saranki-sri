<?php
// 1. Session start - ithu thaan first line-ah irukkanum
session_start();

// 2. Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "isdn_db";

$conn = new mysqli($host, $user, $pass, $db);

// Connection error check
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 3. User Login Check
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// 4. Email check (Error thavirkka)
$user_email = isset($_SESSION['email']) ? $_SESSION['email'] : "";

// 5. Fetch Orders for specific person (Retail Customer [cite: 20])
$sql = "SELECT o.*, p.name AS product_name 
        FROM orders o 
        JOIN products p ON o.product_id = p.product_id 
        WHERE o.customer_email = ? 
        ORDER BY o.order_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders | ISDN Network</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f7f6; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        h2 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background-color: #34495e; color: white; padding: 12px; text-align: left; }
        td { padding: 15px; border-bottom: 1px solid #eee; color: #333; }
        tr:hover { background-color: #f9f9f9; }

        /* Workflow Status Badges */
        .badge { padding: 6px 12px; border-radius: 50px; font-size: 11px; font-weight: bold; text-transform: uppercase; display: inline-block; }
        .Receive { background: #e0f2fe; color: #0369a1; } /* Blue */
        .Process { background: #fef3c7; color: #92400e; } /* Amber */
        .Pick { background: #fae8ff; color: #86198f; }    /* Purple */
        .Pack { background: #ede9fe; color: #5b21b6; }    /* Indigo */
        .Inventory { background: #dcfce7; color: #166534; } /* Green */
        .Ship { background: #dbeafe; color: #1e40af; border: 1px solid #1e40af; } /* Dark Blue */
        
        .no-data { text-align: center; padding: 40px; color: #7f8c8d; }
    </style>
</head>
<body>

<div class="container">
    <h2>Ennudaiya Orders (Order History)</h2>
    <p>Logged in as: <strong><?= htmlspecialchars($user_email) ?></strong></p>

    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Product Name</th>
                <th>Quantity</th>
                <th>Total (LKR)</th>
                <th>Fulfillment Stage</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>#ORD-<?= $row['order_id'] ?></td>
                    <td style="font-weight: 600;"><?= htmlspecialchars($row['product_name']) ?></td>
                    
                    <td>
                        <?php 
                            if(isset($row['quantity'])) echo $row['quantity']; 
                            elseif(isset($row['qty'])) echo $row['qty']; 
                            else echo "1"; 
                        ?>
                    </td>
                    
                    <td><?= number_format($row['total_amount'], 2) ?></td>
                    
                    <td>
                        <span class="badge <?= $row['order_status'] ?>">
                            <?= strtoupper($row['order_status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="no-data">Neenga innum entha order-um seiyala. (No orders found)</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 20px;">
        <a href="customer_dashboard.php" style="text-decoration: none; color: #3498db; font-weight: bold;">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>