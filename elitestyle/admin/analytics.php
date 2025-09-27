<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

// Get analytics data
$salesData = $conn->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as order_count,
        COALESCE(SUM(total_amount), 0) as revenue
    FROM orders
    WHERE status = 'completed'
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
")->fetch_all(MYSQLI_ASSOC);

$popularProducts = $conn->query("
    SELECT 
        p.product_id,
        p.name,
        COUNT(oi.order_id) as sales_count,
        SUM(oi.quantity) as total_quantity
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    GROUP BY p.product_id, p.name
    ORDER BY sales_count DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

// Fixed customer segments query
$customerSegments = $conn->query("
    SELECT 
        CASE 
            WHEN order_count > 5 THEN 'VIP'
            WHEN order_count > 2 THEN 'Regular'
            ELSE 'New'
        END as segment,
        COUNT(*) as customer_count,
        COALESCE(SUM(total_spent), 0) as total_spent
    FROM (
        SELECT 
            u.user_id,
            COUNT(o.order_id) as order_count,
            SUM(o.total_amount) as total_spent
        FROM users u
        LEFT JOIN orders o ON u.user_id = o.user_id
        GROUP BY u.user_id
    ) as user_stats
    GROUP BY segment
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard | EliteStyle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Use the same CSS as dashboard.php */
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

        /* Include all the CSS from dashboard.php here */
        /* ... */

        .chart-container {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            height: 400px;
        }

        .chart-header {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chart-header h3 {
            font-size: 1.2rem;
            color: var(--dark);
            font-weight: 600;
        }

        .chart-wrapper {
            position: relative;
            height: 350px;
            width: 100%;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .metric-card {
            background: var(--white);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
        }

        .metric-card h3 {
            color: var(--dark-light);
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .metric-card p {
            font-size: 1.8rem;
            font-weight: 700;
            margin: 0;
            color: var(--dark);
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="page-header">
                <h1>Analytics Dashboard</h1>
                <div class="welcome-message">
                    Data insights for <?= date('F Y') ?>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <h3>Total Revenue (30 days)</h3>
                    <p>$<?= number_format(array_sum(array_column($salesData, 'revenue')), 2) ?></p>
                </div>
                <div class="metric-card">
                    <h3>Total Orders (30 days)</h3>
                    <p><?= number_format(array_sum(array_column($salesData, 'order_count'))) ?></p>
                </div>
                <div class="metric-card">
                    <h3>Average Order Value</h3>
                    <p>$<?= number_format(array_sum(array_column($salesData, 'revenue')) / max(1, array_sum(array_column($salesData, 'order_count'))), 2) ?></p>
                </div>
            </div>

            <!-- Sales Trend Chart -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3>Sales Trend</h3>
                    <select id="sales-period" class="btn btn-sm">
                        <option value="12">Last 12 Months</option>
                        <option value="6">Last 6 Months</option>
                        <option value="3">Last 3 Months</option>
                    </select>
                </div>
                <div class="chart-wrapper">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>

            <!-- Customer Segments -->
            <div class="chart-container">
                <div class="chart-header">
                    <h3>Customer Segments</h3>
                </div>
                <div class="chart-wrapper">
                    <canvas id="customerChart"></canvas>
                </div>
            </div>

            <!-- Product Performance -->
            <div class="card">
                <div class="card-header">
                    <h2>Top Performing Products</h2>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Sales Count</th>
                            <th>Total Quantity</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($popularProducts as $product): ?>
                        <tr>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td><?= $product['sales_count'] ?></td>
                            <td><?= $product['total_quantity'] ?></td>
                            <td>
                                <div class="progress" style="height: 10px; background: var(--gray); border-radius: 5px;">
                                    <div class="progress-bar" style="height: 100%; width: <?= min(100, ($product['sales_count'] / max(1, $popularProducts[0]['sales_count'])) * 100) ?>%; background: var(--primary); border-radius: 5px;"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    // Sales Trend Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($salesData, 'month')) ?>,
            datasets: [{
                label: 'Revenue',
                data: <?= json_encode(array_column($salesData, 'revenue')) ?>,
                borderColor: 'rgba(67, 97, 238, 1)',
                backgroundColor: 'rgba(67, 97, 238, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Customer Segments Chart
    const customerCtx = document.getElementById('customerChart').getContext('2d');
    const customerChart = new Chart(customerCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($customerSegments, 'segment')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($customerSegments, 'customer_count')) ?>,
                backgroundColor: [
                    'rgba(76, 201, 240, 0.7)',
                    'rgba(67, 97, 238, 0.7)',
                    'rgba(248, 150, 30, 0.7)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                }
            }
        }
    });

    // Period selector
    document.getElementById('sales-period').addEventListener('change', function() {
        // In a real implementation, you would fetch new data based on the selected period
        alert('In a full implementation, this would update the chart with new data for ' + this.value + ' months');
    });
    </script>
</body>
</html>