<?php
require 'includes/functions.php';
require 'config/db.php';

$base = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Name, email, and password are required.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $conn->prepare("SELECT member_id FROM members WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'An account with that email already exists.';
        }
        $stmt->close();

        if (!$error) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                "INSERT INTO members (name, email, phone, address, password) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('sssss', $name, $email, $phone, $address, $hash);
            if ($stmt->execute()) {
                $success = 'Account created successfully. You can now sign in.';
            } else {
                $error = 'Registration failed: ' . $conn->error;
            }
            $stmt->close();
        }
    }
}

$page_title = 'Register';
require 'includes/header.php';
?>

<div class="login-wrap">
    <div class="card">
        <h2 style="margin-top:0;">Member Registration</h2>

        <?php if ($error): ?><div class="alert error"><?php echo h($error); ?></div><?php endif; ?>
        <?php if ($success): ?>
            <div class="alert success"><?php echo h($success); ?> <a href="index.php">Go to login</a></div>
        <?php else: ?>
        <form method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone">
            </div>
            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm" required>
            </div>
            <button type="submit" class="btn" style="width:100%;">Create Account</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
