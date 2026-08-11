<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo isset($page_title) ? h($page_title) . ' - Book Bank' : 'Book Bank System'; ?></title>
<link rel="stylesheet" href="<?php echo $base ?? ''; ?>css/style.css">
</head>
<body>
<div class="navbar">
    <span class="brand">📚 Book Bank Management System</span>
    <div>
        <?php if (!empty($_SESSION['member_id'])): ?>
            <span>Hi, <?php echo h($_SESSION['member_name']); ?></span>
            <a href="<?php echo $base ?? ''; ?>member/dashboard.php">Dashboard</a>
            <a href="<?php echo $base ?? ''; ?>member/search.php">Search Books</a>
            <a href="<?php echo $base ?? ''; ?>member/my_loans.php">My Loans</a>
            <a href="<?php echo $base ?? ''; ?>logout.php">Logout</a>
        <?php elseif (!empty($_SESSION['librarian_id'])): ?>
            <span>Hi </span>
            <a href="<?php echo $base ?? ''; ?>librarian/dashboard.php">Dashboard</a>
            <a href="<?php echo $base ?? ''; ?>logout.php">Logout</a>
        <?php else: ?>
            <a href="<?php echo $base ?? ''; ?>index.php">Login</a>
            <a href="<?php echo $base ?? ''; ?>register.php">Register</a>
        <?php endif; ?>
    </div>
</div>
<div class="container">
