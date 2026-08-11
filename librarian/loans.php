<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$base = '../';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$active_loans = $conn->query(
    "SELECT l.loan_id, m.name AS member_name, m.email, b.title, l.issue_date, l.due_date
     FROM loans l JOIN members m ON m.member_id = l.member_id JOIN books b ON b.book_id = l.book_id
     WHERE l.status IN ('issued','overdue') ORDER BY l.due_date ASC"
);

$returned = $conn->query(
    "SELECT l.loan_id, m.name AS member_name, b.title, l.issue_date, l.due_date, l.return_date, l.fine_amount
     FROM loans l JOIN members m ON m.member_id = l.member_id JOIN books b ON b.book_id = l.book_id
     WHERE l.status = 'returned' ORDER BY l.return_date DESC LIMIT 15"
);

$page_title = 'Loans & Returns';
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
        <a href="loans.php"><strong>Loans &amp; Returns</strong></a>
        <a href="reservations.php">Reservations</a>
        <a href="fines.php">Fines</a>
    </div>

    <div class="main">
        <div class="card">
            <h3 style="margin-top:0;">Active Loans</h3>
            <table>
                <tr><th>Member</th><th>Book</th><th>Issued</th><th>Due</th><th>Fine (live)</th><th></th></tr>
                <?php if ($active_loans->num_rows === 0): ?>
                    <tr><td colspan="6" style="color:#667;">No active loans.</td></tr>
                <?php endif; ?>
                <?php while ($l = $active_loans->fetch_assoc()):
                    $fine = calculate_fine($l['due_date']);
                    $overdue = $fine > 0;
                ?>
                <tr>
                    <td><?php echo h($l['member_name']); ?><br><small style="color:#889;"><?php echo h($l['email']); ?></small></td>
                    <td><?php echo h($l['title']); ?></td>
                    <td><?php echo h($l['issue_date']); ?></td>
                    <td><span class="badge <?php echo $overdue ? 'overdue' : 'borrowed'; ?>"><?php echo h($l['due_date']); ?></span></td>
                    <td><?php echo $fine > 0 ? 'KES ' . number_format($fine, 2) : '—'; ?></td>
                    <td>
                        <form action="return_book.php" method="POST">
                            <input type="hidden" name="loan_id" value="<?php echo (int)$l['loan_id']; ?>">
                            <button type="submit" class="btn small">Mark Returned</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">Recently Returned</h3>
            <table>
                <tr><th>Member</th><th>Book</th><th>Issued</th><th>Returned</th><th>Fine Charged</th></tr>
                <?php while ($r = $returned->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($r['member_name']); ?></td>
                    <td><?php echo h($r['title']); ?></td>
                    <td><?php echo h($r['issue_date']); ?></td>
                    <td><?php echo h($r['return_date']); ?></td>
                    <td><?php echo $r['fine_amount'] > 0 ? 'KES ' . number_format($r['fine_amount'], 2) : '—'; ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
