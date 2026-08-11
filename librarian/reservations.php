<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$base = '../';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$reservations = $conn->query(
    "SELECT r.*, m.name AS member_name, m.email, b.title, b.available_copies
     FROM reservations r JOIN members m ON m.member_id = r.member_id JOIN books b ON b.book_id = r.book_id
     WHERE r.status IN ('pending','notified') ORDER BY r.reservation_date ASC"
);

$page_title = 'Reservations';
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
        <a href="members.php">Members</a>
        <a href="loans.php">Loans &amp; Returns</a>
        <a href="reservations.php"><strong>Reservations</strong></a>
        <a href="fines.php">Fines</a>
    </div>

    <div class="main">
        <div class="card">
            <h3 style="margin-top:0;">Active Reservations</h3>
            <table>
                <tr><th>Member</th><th>Book</th><th>Reserved On</th><th>Status</th><th></th></tr>
                <?php if ($reservations->num_rows === 0): ?>
                    <tr><td colspan="5" style="color:#667;">No active reservations.</td></tr>
                <?php endif; ?>
                <?php while ($r = $reservations->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($r['member_name']); ?><br><small style="color:#889;"><?php echo h($r['email']); ?></small></td>
                    <td><?php echo h($r['title']); ?></td>
                    <td><?php echo h($r['reservation_date']); ?></td>
                    <td>
                        <?php if ($r['status'] === 'notified'): ?>
                            <span class="badge available">Ready for pickup</span>
                        <?php else: ?>
                            <span class="badge reserved">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['status'] === 'notified'): ?>
                            <form action="fulfill_reservation.php" method="POST" style="display:inline;">
                                <input type="hidden" name="reservation_id" value="<?php echo (int)$r['reservation_id']; ?>">
                                <button type="submit" class="btn small">Issue to Member</button>
                            </form>
                        <?php endif; ?>
                        <form action="cancel_reservation_admin.php" method="POST" style="display:inline;">
                            <input type="hidden" name="reservation_id" value="<?php echo (int)$r['reservation_id']; ?>">
                            <button type="submit" class="btn small danger">Cancel</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
