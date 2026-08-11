<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$base = '../';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Outstanding fines: overdue active loans (live-calculated) + returned loans with unpaid fine_amount > 0
$outstanding = $conn->query(
    "SELECT l.loan_id, m.member_id, m.name AS member_name, b.title, l.due_date, l.status,
            CASE WHEN l.status = 'returned' THEN l.fine_amount ELSE NULL END AS stored_fine
     FROM loans l JOIN members m ON m.member_id = l.member_id JOIN books b ON b.book_id = l.book_id
     WHERE (l.status IN ('issued','overdue') AND l.due_date < CURDATE())
        OR (l.status = 'returned' AND l.fine_amount > 0)
     ORDER BY l.due_date ASC"
);

$page_title = 'Fines';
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
        <a href="reservations.php">Reservations</a>
        <a href="fines.php"><strong>Fines</strong></a>
    </div>

    <div class="main">
        <div class="card">
            <h3 style="margin-top:0;">Fines</h3>
            <table>
                <tr><th>Member</th><th>Book</th><th>Due Date</th><th>Fine</th><th>Loan Status</th></tr>
                <?php if ($outstanding->num_rows === 0): ?>
                    <tr><td colspan="5" style="color:#667;">No fines to display.</td></tr>
                <?php endif; ?>
                <?php while ($f = $outstanding->fetch_assoc()):
                    $fine = $f['stored_fine'] !== null ? $f['stored_fine'] : calculate_fine($f['due_date']);
                ?>
                <tr>
                    <td><?php echo h($f['member_name']); ?></td>
                    <td><?php echo h($f['title']); ?></td>
                    <td><?php echo h($f['due_date']); ?></td>
                    <td>KES <?php echo number_format($fine, 2); ?></td>
                    <td>
                        <span class="badge <?php echo $f['status'] === 'returned' ? 'available' : 'overdue'; ?>">
                            <?php echo h(ucfirst($f['status'])); ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
            <p style="color:#667; font-size:0.85em; margin-top:10px;">
                Fines on active (not-yet-returned) loans are calculated live at KES <?php echo FINE_PER_DAY; ?>/day
                past the due date, and are finalised automatically when the book is marked returned.
            </p>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
