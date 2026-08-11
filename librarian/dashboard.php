<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$base = '../';

$total_books = $conn->query("SELECT COALESCE(SUM(total_copies),0) c FROM books")->fetch_assoc()['c'];
$active_loans = $conn->query("SELECT COUNT(*) c FROM loans WHERE status IN ('issued','overdue')")->fetch_assoc()['c'];
$overdue_count = $conn->query("SELECT COUNT(*) c FROM loans WHERE status IN ('issued','overdue') AND due_date < CURDATE()")->fetch_assoc()['c'];
$pending_reservations = $conn->query("SELECT COUNT(*) c FROM reservations WHERE status = 'pending'")->fetch_assoc()['c'];

$inventory = $conn->query(
    "SELECT b.book_id, b.title, b.author, b.available_copies, b.total_copies, b.status, c.category_name
     FROM books b LEFT JOIN categories c ON c.category_id = b.category_id ORDER BY b.title ASC LIMIT 10"
);

$overdue = $conn->query(
    "SELECT l.loan_id, m.name AS member_name, m.email, b.title, l.due_date
     FROM loans l JOIN members m ON m.member_id = l.member_id JOIN books b ON b.book_id = l.book_id
     WHERE l.status IN ('issued','overdue') AND l.due_date < CURDATE()
     ORDER BY l.due_date ASC"
);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$page_title = 'Librarian Dashboard';
require '../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?php echo h($flash['type']); ?>"><?php echo h($flash['msg']); ?></div>
<?php endif; ?>

<div class="layout">
    <div class="sidebar">
        <h4 style="margin-top:0;">Manage</h4>
        <a href="dashboard.php"><strong>Dashboard</strong></a>
        <a href="books.php">Books</a>
        <a href="members.php">Members</a>
        <a href="loans.php">Loans &amp; Returns</a>
        <a href="reservations.php">Reservations</a>
        <a href="fines.php">Fines</a>
    </div>

    <div class="main">
        <div class="kpi-strip">
            <div class="kpi-box"><div class="value"><?php echo (int)$total_books; ?></div><div class="label">Total Books</div></div>
            <div class="kpi-box"><div class="value"><?php echo (int)$active_loans; ?></div><div class="label">Active Loans</div></div>
            <div class="kpi-box"><div class="value"><?php echo (int)$overdue_count; ?></div><div class="label">Overdue Items</div></div>
            <div class="kpi-box"><div class="value"><?php echo (int)$pending_reservations; ?></div><div class="label">Pending Reservations</div></div>
        </div>

        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0;">Inventory (latest 10)</h3>
                <a href="books.php" class="btn small">Manage All Books</a>
            </div>
            <table>
                <tr><th>Title</th><th>Author</th><th>Category</th><th>Available</th><th>Status</th></tr>
                <?php while ($b = $inventory->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($b['title']); ?></td>
                    <td><?php echo h($b['author']); ?></td>
                    <td><?php echo h($b['category_name'] ?? '—'); ?></td>
                    <td><?php echo (int)$b['available_copies']; ?> / <?php echo (int)$b['total_copies']; ?></td>
                    <td><span class="badge <?php echo h($b['status']); ?>"><?php echo h(ucfirst($b['status'])); ?></span></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">Overdue Loans Needing Action</h3>
            <?php if ($overdue->num_rows === 0): ?>
                <p style="color:#667;">No overdue loans right now.</p>
            <?php else: ?>
            <table>
                <tr><th>Member</th><th>Book</th><th>Due Date</th><th></th></tr>
                <?php while ($o = $overdue->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($o['member_name']); ?><br><small style="color:#889;"><?php echo h($o['email']); ?></small></td>
                    <td><?php echo h($o['title']); ?></td>
                    <td><span class="badge overdue"><?php echo h($o['due_date']); ?></span></td>
                    <td>
                        <form action="send_reminder.php" method="POST">
                            <input type="hidden" name="loan_id" value="<?php echo (int)$o['loan_id']; ?>">
                            <button type="submit" class="btn small secondary">Send Reminder</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
