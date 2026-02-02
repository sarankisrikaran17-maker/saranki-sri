<?php
session_start();

// 1. Security Check: Only Executive Admins (Role ID 1) can access this page
if(!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1){
    header("Location: index.php");
    exit;
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "isdn_db";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISDN | Executive Admin Control</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-navy: #0f172a;
            --sidebar-width: 260px;
            --accent-blue: #2563eb;
            --bg-light: #f1f5f9;
        }

        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-light);
            display: flex;
        }

        /* Sidebar Navigation */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--primary-navy);
            height: 100vh;
            position: fixed;
            color: white;
            padding-top: 30px;
            display: flex;
            flex-direction: column;
        }

        .sidebar h2 {
            text-align: center;
            font-size: 1.5rem;
            letter-spacing: 2px;
            margin-bottom: 30px;
            color: var(--accent-blue);
        }

        .sidebar a {
            color: #94a3b8;
            text-decoration: none;
            padding: 15px 25px;
            display: block;
            transition: 0.3s;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left: 4px solid var(--accent-blue);
        }

        .sidebar a.logout {
            margin-top: auto;
            color: #f87171;
            padding-bottom: 30px;
        }

        /* Main Content Area */
        .main-content {
            margin-left: var(--sidebar-width);
            flex: 1;
            padding: 40px;
        }

        .welcome-header { margin-bottom: 40px; }
        .welcome-header h2 { color: var(--primary-navy); margin: 0; }
        .welcome-header p { color: #64748b; margin-top: 5px; }

        /* Metric Cards */
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        }

        .card h3 {
            margin: 0;
            font-size: 0.85rem;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .card p {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-navy);
            margin: 10px 0 0 0;
        }

        @media (max-width: 768px) {
            .sidebar { width: 70px; }
            .sidebar h2, .sidebar a span { display: none; }
            .main-content { margin-left: 70px; }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>ISDN</h2>
    <a href="admin_dashboard.php" class="active">Dashboard Overview</a>
    <a href="add_product.php">Add New Product</a>
    <a href="view_orders.php">Order Tracking</a>
    <a href="inventory.php">Inventory Control</a>
    <a href="driver_dashboard.php">Driver Management</a>
    <a href="delivery.php">Delivery Status</a>
    <a href="report.php">System Reports</a>
    <a class="logout" href="logout.php">System Logout</a>
</div>

<div class="main-content">
    <div class="welcome-header">
        <h2>Executive Overview</h2>
        <p>Real-time data from across all Regional Distribution Centres.</p>
    </div>

    <div class="cards">
        <div class="card">
            <h3>Total SKUs</h3>
            <p><?php 
                $res = $conn->query("SELECT COUNT(*) as total FROM products");
                echo $res->fetch_assoc()['total']; 
            ?></p>
        </div>

        <div class="card">
            <h3>Live Orders</h3>
            <p><?php 
                $res = $conn->query("SELECT COUNT(*) as total FROM orders");
                echo $res->fetch_assoc()['total']; 
            ?></p>
        </div>

        <div class="card">
            <h3>Platform Users</h3>
            <p><?php 
                $res = $conn->query("SELECT COUNT(*) as total FROM users");
                echo $res->fetch_assoc()['total']; 
            ?></p>
        </div>
        
        <div class="card">
            <h3>Active Drivers</h3>
            <p><?php 
                $res = $conn->query("SELECT COUNT(*) as total FROM users WHERE role_id = 5");
                echo $res->fetch_assoc()['total']; 
            ?></p>
        </div>
    </div>
</div>

</body>
</html>