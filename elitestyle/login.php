<?php
require_once 'includes/header.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

$error = '';
$redirect = $_SESSION['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (loginUser($username, $password)) {
        transferCartToUser(getUserId());
        unset($_SESSION['redirect']);
        header("Location: $redirect");
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<section class="auth-form">
    <h2>Login</h2>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="post">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <button type="submit">Login</button>
        </div>
        <div class="form-links">
            <a href="register.php">Don't have an account? Register</a>
            <a href="forgot-password.php">Forgot password?</a>
        </div>
    </form>
</section>

<?php
require_once 'includes/footer.php';
?>