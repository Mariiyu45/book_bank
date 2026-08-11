<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$base = '../';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$members = $conn->query(
    "SELECT m.*,
        (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.member_id AND l.status IN ('issued','overdue')) AS active_loans
     FROM members m ORDER BY m.name ASC"
);

$page_title = 'Members';
require '../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?php echo h($flash['type']); ?>"><?php echo h($flash['msg']); ?></div>
<?php endif; ?>

<div class="layout">
    <div class="sidebar">
        <h4 style="margin-top:0;">Manage</h4>
        <a href="dashboard.php">Dashboard</a>
        <a href="books.php">Books</a>
        <a href="members.php"><strong>Members</strong></a>
        <a href="loans.php">Loans &amp; Returns</a>
        <a href="reservations.php">Reservations</a>
        <a href="fines.php">Fines</a>
    </div>

    <div class="main">
        <div class="card">
            <h3 style="margin-top:0;">Registered Members</h3>
            <table>
                <tr><th>Name</th><th>Email</th><th>Phone</th><th>Registered</th><th>Active Loans</th><th>Status</th><th></th></tr>
                <?php while ($m = $members->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($m['name']); ?></td>
                    <td><?php echo h($m['email']); ?></td>
                    <td><?php echo h($m['phone']); ?></td>
                    <td><?php echo h($m['registration_date']); ?></td>
                    <td><?php echo (int)$m['active_loans']; ?></td>
                    <td>
                        <span class="badge <?php echo $m['status'] === 'active' ? 'available' : 'overdue'; ?>">
                            <?php echo h(ucfirst($m['status'])); ?>
                        </span>
                    </td>
                    <td>
                        <form action="toggle_member.php" method="POST">
                            <input type="hidden" name="member_id" value="<?php echo (int)$m['member_id']; ?>">
                            <button type="submit" class="btn small secondary">
                                <?php echo $m['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
