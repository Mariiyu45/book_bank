<?php
require '../includes/functions.php';
require '../config/db.php';
require_member();

$base = '../';
$member_id = $_SESSION['member_id'];

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$loans = $conn->query(
    "SELECT l.*, b.title, b.author FROM loans l JOIN books b ON b.book_id = l.book_id
     WHERE l.member_id = $member_id ORDER BY l.issue_date DESC"
);

$reservations = $conn->query(
    "SELECT r.*, b.title, b.available_copies FROM reservations r JOIN books b ON b.book_id = r.book_id
     WHERE r.member_id = $member_id AND r.status IN ('pending','notified') ORDER BY r.reservation_date DESC"
);

$page_title = 'My Loans';
require '../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?php echo h($flash['type']); ?>"><?php echo h($flash['msg']); ?></div>
<?php endif; ?>

<div class="card">
    <h3 style="margin-top:0;">Loan History</h3>
    <table>
        <tr><th>Title</th><th>Author</th><th>Issued</th><th>Due</th><th>Returned</th><th>Status</th><th>Fine</th></tr>
        <?php if ($loans->num_rows === 0): ?>
            <tr><td colspan="7" style="color:#667;">No loan history yet.</td></tr>
        <?php endif; ?>
        <?php while ($l = $loans->fetch_assoc()):
            $is_overdue = $l['status'] !== 'returned' && $l['due_date'] < date('Y-m-d');
            $live_fine = $l['status'] === 'returned' ? $l['fine_amount'] : calculate_fine($l['due_date']);
            $badge = $l['status'] === 'returned' ? 'available' : ($is_overdue ? 'overdue' : 'borrowed');
            $label = $l['status'] === 'returned' ? 'Returned' : ($is_overdue ? 'Overdue' : 'Issued');
        ?>
        <tr>
            <td><?php echo h($l['title']); ?></td>
            <td><?php echo h($l['author']); ?></td>
            <td><?php echo h($l['issue_date']); ?></td>
            <td><?php echo h($l['due_date']); ?></td>
            <td><?php echo h($l['return_date'] ?? '—'); ?></td>
            <td><span class="badge <?php echo $badge; ?>"><?php echo $label; ?></span></td>
            <td><?php echo $live_fine > 0 ? 'KES ' . number_format($live_fine, 2) : '—'; ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<div class="card">
    <h3 style="margin-top:0;">My Reservations</h3>
    <table>
        <tr><th>Title</th><th>Reserved On</th><th>Status</th><th></th></tr>
        <?php if ($reservations->num_rows === 0): ?>
            <tr><td colspan="4" style="color:#667;">You have no active reservations.</td></tr>
        <?php endif; ?>
        <?php while ($r = $reservations->fetch_assoc()): ?>
        <tr>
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
                <form action="cancel_reservation.php" method="POST">
                    <input type="hidden" name="reservation_id" value="<?php echo (int)$r['reservation_id']; ?>">
                    <button type="submit" class="btn small danger">Cancel</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<?php require '../includes/footer.php'; ?>
