<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

// Get statistics with COALESCE to handle NULL values
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM orders) as total_orders,
        (SELECT COUNT(*) FROM orders WHERE status = 'pending') as pending_orders,
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM return_requests WHERE status = 'pending') as pending_returns,
        COALESCE((SELECT SUM(total_amount) FROM orders WHERE status = 'completed'), 0) as revenue
")->fetch_assoc();

// Get recent orders
$recentOrders = $conn->query("
    SELECT o.order_id, o.total_amount, o.status, o.created_at, 
           CONCAT(u.first_name, ' ', u.last_name) as customer_name 
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    ORDER BY o.created_at DESC LIMIT 5
");

// Get pending returns
$pendingReturns = $conn->query("
    SELECT r.request_id, o.order_id, 
           CONCAT(u.first_name, ' ', u.last_name) as customer_name, 
           r.reason, r.created_at as requested_at
    FROM return_requests r
    JOIN orders o ON r.order_id = o.order_id
    JOIN users u ON o.user_id = u.user_id
    WHERE r.status = 'pending'
    ORDER BY r.created_at DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | EliteStyle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --accent: #f72585;
            --success: #4cc9f0;
            --warning: #f8961e;
            --danger: #ef233c;
            --dark: #2b2d42;
            --dark-light: #8d99ae;
            --light: #edf2f4;
            --white: #ffffff;
            --gray: #e9ecef;
            --text-light: #f8f9fa;
            --text-dark: #212529;
            --border-radius: 0.375rem;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            color: var(--text-dark);
            line-height: 1.5;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .admin-sidebar {
            width: 280px;
            background: var(--white);
            color: var(--text-dark);
            padding: 1.5rem 1rem;
            position: fixed;
            height: 100vh;
            border-right: 1px solid var(--gray);
            box-shadow: var(--shadow-sm);
            z-index: 1000;
        }

        .admin-sidebar h2 {
            color: var(--dark);
            padding: 0 0.5rem;
            margin-bottom: 2rem;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            font-weight: 700;
        }

        .admin-sidebar h2 i {
            margin-right: 0.75rem;
            color: var(--primary);
        }

        .admin-sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .admin-sidebar nav a {
            display: flex;
            align-items: center;
            color: var(--dark-light);
            padding: 0.75rem 1rem;
            border-radius: var(--border-radius);
            text-decoration: none;
            transition: all 0.2s ease;
            font-weight: 500;
        }

        .admin-sidebar nav a:hover {
            background: var(--primary-light);
            color: var(--white);
        }

        .admin-sidebar nav a.active {
            background: var(--primary);
            color: var(--white);
            font-weight: 600;
        }

        .admin-sidebar nav a i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        /* Main Content Styles */
        .admin-main {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            transition: all 0.3s;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 1.8rem;
            color: var(--dark);
            font-weight: 700;
        }

        .welcome-message {
            color: var(--dark-light);
            margin-bottom: 1.5rem;
            font-size: 1rem;
        }

        .alert {
            padding: 0.75rem 1.25rem;
            margin-bottom: 1rem;
            border-radius: var(--border-radius);
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        /* Stats Cards */
        .stat-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid var(--primary);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }

        .stat-card .icon {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .stat-card h3 {
            color: var(--dark-light);
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-card p {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            color: var(--dark);
        }

        /* Content Cards */
        .card {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .card-header h2 {
            font-size: 1.4rem;
            color: var(--dark);
            font-weight: 600;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray);
        }

        th {
            background: var(--light);
            font-weight: 600;
            color: var(--dark);
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
        }

        tr:hover {
            background: rgba(67, 97, 238, 0.05);
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-align: center;
        }

        .badge-pending {
            background-color: rgba(248, 150, 30, 0.1);
            color: var(--warning);
        }

        .badge-processing {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary);
        }

        .badge-shipped {
            background-color: rgba(76, 201, 240, 0.1);
            color: var(--success);
        }

        .badge-completed {
            background-color: rgba(60, 179, 113, 0.1);
            color: #3cb371;
        }

        .badge-cancelled {
            background-color: rgba(239, 35, 60, 0.1);
            color: var(--danger);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.6rem 1.2rem;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn i {
            margin-right: 0.5rem;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--white);
        }

        .btn-primary:hover {
            background: var(--secondary);
            transform: translateY(-1px);
        }

        .btn-success {
            background: var(--success);
            color: var(--white);
        }

        .btn-danger {
            background: var(--danger);
            color: var(--white);
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }

        .btn-group {
            display: flex;
            gap: 0.5rem;
        }

        /* Utility Classes */
        .text-muted {
            color: var(--dark-light);
        }

        .text-success {
            color: var(--success);
        }

        .text-danger {
            color: var(--danger);
        }

        .mt-3 {
            margin-top: 1.5rem;
        }

        /* Responsive Adjustments */
        @media (max-width: 1200px) {
            .admin-sidebar {
                width: 240px;
            }
            .admin-main {
                margin-left: 240px;
            }
        }

        @media (max-width: 992px) {
            .stat-cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 1rem;
            }
            .admin-main {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        @media (max-width: 576px) {
            .stat-cards {
                grid-template-columns: 1fr;
            }
            table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h2><i class="fas fa-crown"></i>EliteStyle</h2>
            <nav>
                <a href="dashboard.php" class="active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="orders.php">
                    <i class="fas fa-shopping-bag"></i> Orders
                </a>
                <a href="products.php">
                    <i class="fas fa-tshirt"></i> Products
                </a>
                <a href="users.php">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="returns.php">
                    <i class="fas fa-exchange-alt"></i> Returns
                </a>
                <a href="analytics.php">
                    <i class="fas fa-chart-line"></i> Analytics
                </a>
                <a href="settings.php">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <a href="manage-offers.php">
                    <i class="fas fa-tag"></i> Manage Offers
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="admin-main">
            <div class="page-header">
                <h1>Dashboard Overview</h1>
                <div class="welcome-message">
                    Welcome back, <strong><?= htmlspecialchars($_SESSION['admin_username']) ?></strong>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stat-cards">
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-shopping-bag"></i></div>
                    <h3>Total Orders</h3>
                    <p><?= $stats['total_orders'] ?></p>
                </div>
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-clock"></i></div>
                    <h3>Pending Orders</h3>
                    <p><?= $stats['pending_orders'] ?></p>
                </div>
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-users"></i></div>
                    <h3>Total Users</h3>
                    <p><?= $stats['total_users'] ?></p>
                </div>
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-exchange-alt"></i></div>
                    <h3>Pending Returns</h3>
                    <p><?= $stats['pending_returns'] ?></p>
                </div>
                <div class="stat-card">
                    <div class="icon"><i class="fas fa-dollar-sign"></i></div>
                    <h3>Total Revenue</h3>
                    <p>$<?= number_format($stats['revenue'], 2) ?></p>
                </div>
            </div>
            
            <!-- Recent Orders -->
            <div class="card">
                <div class="card-header">
                    <h2>Recent Orders</h2>
                    <a href="orders.php" class="btn btn-primary">View All</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $recentOrders->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $order['order_id'] ?></td>
                            <td><?= htmlspecialchars($order['customer_name']) ?></td>
                            <td>$<?= number_format($order['total_amount'], 2) ?></td>
                            <td>
                                <span class="badge badge-<?= $order['status'] ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </td>
                            <td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pending Returns -->
            <div class="card">
                <div class="card-header">
                    <h2>Pending Returns</h2>
                    <a href="returns.php" class="btn btn-primary">View All</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Return ID</th>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Reason</th>
                            <th>Requested</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($return = $pendingReturns->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= $return['request_id'] ?></td>
                            <td>#<?= $return['order_id'] ?></td>
                            <td><?= htmlspecialchars($return['customer_name']) ?></td>
                            <td><?= htmlspecialchars($return['reason']) ?></td>
                            <td><?= date('M j, Y', strtotime($return['requested_at'])) ?></td>
                            <td>
                                <div class="btn-group">
                                    <button class="btn btn-success btn-sm" onclick="processReturn(<?= $return['request_id'] ?>, 'approved')">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="processReturn(<?= $return['request_id'] ?>, 'rejected')">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    function processReturn(returnId, action) {
        if (confirm(`Are you sure you want to ${action} this return request?`)) {
            fetch('process-return.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    return_id: returnId,
                    action: action
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`Return request ${action} successfully!`);
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while processing the request.');
            });
        }
    }
    </script>
</body>
</html>