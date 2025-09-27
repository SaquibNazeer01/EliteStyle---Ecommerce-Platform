<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/admin-auth.php';
$adminAuth->requireAuth();

// Handle user status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $userId = (int)$_POST['user_id'];
    $status = $conn->real_escape_string($_POST['status']);
    
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
    $stmt->bind_param("si", $status, $userId);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "User status updated successfully";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating user: " . $conn->error;
        $_SESSION['message_type'] = "error";
    }
    
    header("Location: users.php");
    exit();
}

// Get all users with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Check if status column exists, if not add it with default 'active' status
$checkColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'status'");
if ($checkColumn->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive', 'banned') DEFAULT 'active'");
}

$users = $conn->query("
    SELECT user_id, username, email, CONCAT(first_name, ' ', last_name) as full_name, 
           address, phone, created_at, COALESCE(status, 'active') as status 
    FROM users
    ORDER BY created_at DESC
    LIMIT $perPage OFFSET $offset
");

$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$totalPages = ceil($totalUsers / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Manage Users | EliteStyle</title>
    <?php include  '../includes/head.php'; ?>
</head>
<body>
    <div class="admin-container">
        <?php include  '../includes/sidebar.php'; ?>
        
        <div class="admin-main">
            <div class="page-header">
                <h1>User Management</h1>
            </div>

            <?php if (isset($_SESSION['message'])): ?>
                <div class="alert alert-<?= $_SESSION['message_type'] ?>">
                    <?= $_SESSION['message'] ?>
                </div>
                <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2>All Users</h2>
                    <div class="filters">
                        <input type="text" id="search-users" placeholder="Search users..." class="form-control">
                    </div>
                </div>

                <table id="users-table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($users->num_rows > 0): ?>
                            <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $user['user_id'] ?></td>
                                <td><?= htmlspecialchars($user['full_name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= $user['phone'] ? htmlspecialchars($user['phone']) : 'N/A' ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                        <select name="status" onchange="this.form.submit()" class="status-select <?= $user['status'] ?>">
                                            <option value="active" <?= $user['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= $user['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                            <option value="banned" <?= $user['status'] == 'banned' ? 'selected' : '' ?>>Banned</option>
                                        </select>
                                        <input type="submit" name="update_user" style="display:none;">
                                    </form>
                                </td>
                                <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="user-details.php?id=<?= $user['user_id'] ?>" class="btn btn-sm">View</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No users found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ($totalPages > 1): ?>
                <div class="pagination mt-3">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="btn btn-sm <?= $i == $page ? 'btn-primary' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    // Live search functionality
    document.getElementById('search-users').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('#users-table tbody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });

    // Color status selects based on value
    document.querySelectorAll('.status-select').forEach(select => {
        select.classList.add(select.value);
        
        select.addEventListener('change', function() {
            // Remove all status classes
            this.classList.remove('active', 'inactive', 'banned');
            // Add the new status class
            this.classList.add(this.value);
        });
    });
    </script>

    <style>
    .alert {
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-radius: 4px;
    }

    .alert-success {
        background-color: #E8F5E9;
        color: #4CAF50;
    }

    .alert-error {
        background-color: #FFEBEE;
        color: #F44336;
    }

    .status-select {
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        border: 1px solid #ddd;
        font-size: 0.8rem;
        cursor: pointer;
        transition: all 0.3s;
    }

    .status-select.active {
        background-color: #E8F5E9;
        color: #4CAF50;
        border-color: #C8E6C9;
    }

    .status-select.inactive {
        background-color: #FFF3E0;
        color: #FF9800;
        border-color: #FFE0B2;
    }

    .status-select.banned {
        background-color: #FFEBEE;
        color: #F44336;
        border-color: #FFCDD2;
    }

    .text-center {
        text-align: center;
    }
    </style>
</body>
</html>