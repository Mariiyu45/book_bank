<?php
require 'includes/functions.php';
require 'config/db.php';

$base = '';
$error = '';

if (!empty($_SESSION['member_id'])) redirect('member/dashboard.php');
if (!empty($_SESSION['librarian_id'])) redirect('librarian/dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'member';
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } elseif ($role === 'member') {
        $stmt = $conn->prepare("SELECT member_id, name, password, status FROM members WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($result && password_verify($password, $result['password'])) {
            if ($result['status'] !== 'active') {
                $error = 'This account is inactive. Please contact the librarian.';
            } else {
                $_SESSION['member_id'] = $result['member_id'];
                $_SESSION['member_name'] = $result['name'];
                redirect('member/dashboard.php');
            }
        } else {
            $error = 'Invalid email or password.';
        }
    } else { // librarian
        $stmt = $conn->prepare("SELECT librarian_id, name, password FROM librarians WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($result && password_verify($password, $result['password'])) {
            $_SESSION['librarian_id'] = $result['librarian_id'];
            $_SESSION['librarian_name'] = $result['name'];
            redirect('librarian/dashboard.php');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$page_title = 'Login';
require 'includes/header.php';
?>

<div class="login-wrap">
    <div class="card">
        <h2 style="margin-top:0;">Sign in to Book Bank</h2>

        <?php if ($error): ?>
            <div class="alert error"><?php echo h($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="role-toggle">
                <label><input type="radio" name="role" value="member" checked><span>Member</span></label>
                <label><input type="radio" name="role" value="librarian"><span>Librarian</span></label>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn" style="width:100%;">Sign In</button>
        </form>

        <p style="font-size:0.85em; color:#667; margin-top:14px;">
            Librarian accounts are provisioned by the System Administrator, not
            self-registered. Members can <a href="register.php">create an account here</a>.
        </p>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
