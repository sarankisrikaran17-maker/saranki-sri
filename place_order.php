<?php
session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: index.php");
    exit;
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "isdn_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("DB Error: ".$conn->connect_error);

$message = '';

// Fetch products
$products_res = $conn->query("SELECT * FROM products");

// Fetch drivers
$drivers_res = $conn->query("SELECT user_id, name FROM users WHERE role_id=5");
$drivers = [];
while($d = $drivers_res->fetch_assoc()){
    $drivers[] = $d;
}

if(isset($_POST['place_order'])){
    $product_id = (int)$_POST['product_id'];
    $quantity   = (int)$_POST['quantity'];
    $customer_name  = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);

    $stmt = $conn->prepare("SELECT name, stock, price FROM products WHERE product_id=?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();

    if(!$product){
        $message = "Product not found!";
    } elseif($quantity > $product['stock']){
        $message = "Only {$product['stock']} units available.";
    } elseif(count($drivers) == 0){
        $message = "No drivers available!";
    } else {
        $total_amount = $product['price'] * $quantity;
        $tracking_number = "ISDN-" . strtoupper(bin2hex(random_bytes(4)));

        $stmt2 = $conn->prepare("INSERT INTO orders (customer_name, customer_email, product_id, total_amount, order_status, tracking_number) VALUES (?, ?, ?, ?, 'Pending', ?)");
        $stmt2->bind_param("ssids", $customer_name, $customer_email, $product_id, $total_amount, $tracking_number);
        
        if($stmt2->execute()){
            $order_id = $stmt2->insert_id;

            // Update Stock
            $new_stock = $product['stock'] - $quantity;
            $conn->query("UPDATE products SET stock=$new_stock WHERE product_id=$product_id");

            // Assign Driver
            $driver_id = $drivers[$order_id % count($drivers)]['user_id'];
            $stmt4 = $conn->prepare("INSERT INTO delivery (order_id, driver_id, status) VALUES (?, ?, 'Pending')");
            $stmt4->bind_param("ii", $order_id, $driver_id);
            $stmt4->execute();

            $message = "Order successful! Tracking: $tracking_number";
        } else {
            $message = "Error: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>ISDN | New Order</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --navy: #0f172a; --blue: #2563eb; --bg: #f8fafc; }
        body { margin: 0; font-family: 'Inter', sans-serif; background: var(--bg); display: flex; }
        .sidebar { width: 250px; height: 100vh; background: var(--navy); padding: 25px; color: #fff; position: fixed; }
        .sidebar h2 { font-size: 1.2rem; color: var(--blue); margin-bottom: 30px; text-align: center; }
        .sidebar a { display: block; color: #94a3b8; text-decoration: none; padding: 12px; border-radius: 8px; margin-bottom: 5px; }
        .sidebar a.active { background: var(--blue); color: #fff; }
        .main { margin-left: 250px; padding: 50px; width: 100%; display: flex; justify-content: center; }
        .card { background: #fff; padding: 40px; border-radius: 15px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); width: 100%; max-width: 500px; }
        .form-group { margin-bottom: 15px; display: flex; flex-direction: column; }
        label { font-size: 0.8rem; font-weight: 600; margin-bottom: 5px; color: #64748b; }
        input, select { padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 1rem; }
        button { width: 100%; padding: 15px; background: var(--blue); color: #fff; border: none; border-radius: 8px; font-weight: 700; cursor: pointer; margin-top: 10px; }
        .alert { padding: 15px; background: #ecfdf5; color: #065f46; border-radius: 8px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>IslandLink</h2>
    <a href="customer_dashboard.php">Dashboard</a>
    <a href="place_order.php" class="active">New Order</a>
    <a href="view_orders.php">My Orders</a>
    <a href="logout.php" style="margin-top:50px; color:#f87171;">Sign Out</a>
</div>

<div class="main">
    <div class="card">
        <h2>Place Order</h2>
        <?php if($message): ?> <div class="alert"><?= $message ?></div> <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Company/Name</label>
                <input type="text" name="customer_name" value="<?= htmlspecialchars($_SESSION['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="customer_email" value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Select Product</label>
                <select name="product_id" required>
                    <option value="">-- Choose Item --</option>
                    <?php while($row = $products_res->fetch_assoc()): ?>
                        <option value="<?= $row['product_id'] ?>"><?= htmlspecialchars($row['name']) ?> (LKR <?= number_format($row['price'], 2) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" name="quantity" min="1" required>
            </div>
            <button type="submit" name="place_order">Dispatch Order</button>
        </form>
    </div>
</div>

</body>
</html>