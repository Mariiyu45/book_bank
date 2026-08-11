<?php
require '../includes/functions.php';
require '../config/db.php';
require_member();

$base = '../';
$member_id = $_SESSION['member_id'];

// Summary strip counts
$active_loans = $conn->query("SELECT COUNT(*) c FROM loans WHERE member_id=$member_id AND status IN ('issued','overdue')")->fetch_assoc()['c'];
$active_reservations = $conn->query("SELECT COUNT(*) c FROM reservations WHERE member_id=$member_id AND status IN ('pending','notified')")->fetch_assoc()['c'];
$due_soon = $conn->query("SELECT COUNT(*) c FROM loans WHERE member_id=$member_id AND status IN ('issued','overdue') AND due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)")->fetch_assoc()['c'];
$fine_due = $conn->query("SELECT COALESCE(SUM(fine_amount),0) f FROM loans WHERE member_id=$member_id AND status IN ('issued','overdue')")->fetch_assoc()['f'];

// Current loans (with live fine estimate)
$loans = $conn->query(
    "SELECT l.loan_id, b.title, b.author, l.issue_date, l.due_date, l.status
     FROM loans l JOIN books b ON b.book_id = l.book_id
     WHERE l.member_id = $member_id AND l.status IN ('issued','overdue')
     ORDER BY l.due_date ASC"
);

$categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");

$flash = $_SESSION['flash_dashboard'] ?? null;
unset($_SESSION['flash_dashboard']);

$page_title = 'Dashboard';
require '../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?php echo h($flash['type']); ?>"><?php echo h($flash['msg']); ?></div>
<?php endif; ?>

<div class="kpi-strip">
    <div class="kpi-box"><div class="value"><?php echo (int)$active_loans; ?></div><div class="label">Current Loans</div></div>
    <div class="kpi-box"><div class="value"><?php echo (int)$active_reservations; ?></div><div class="label">Reservations</div></div>
    <div class="kpi-box"><div class="value"><?php echo (int)$due_soon; ?></div><div class="label">Due Soon (3 days)</div></div>
    <div class="kpi-box"><div class="value">KES <?php echo number_format($fine_due, 2); ?></div><div class="label">Fine Due</div></div>
</div>

<div class="card">
    <form action="search.php" method="GET" style="display:flex; gap:8px;">
        <input type="text" name="q" placeholder="Search by title, author, ISBN, or category..." style="flex:1; padding:10px; border:1px solid #ccd3d9; border-radius:6px;">
        <button type="submit" class="btn">Search</button>
    </form>
</div>

<div class="card">
    <h3 style="margin-top:0;">My Current Loans</h3>
    <?php if ($loans->num_rows === 0): ?>
        <p style="color:#667;">You have no books borrowed right now.</p>
    <?php else: ?>
    <table>
        <tr><th>Title</th><th>Author</th><th>Issued</th><th>Due</th><th>Status</th><th></th></tr>
        <?php while ($row = $loans->fetch_assoc()):
            $overdue = $row['due_date'] < date('Y-m-d');
        ?>
        <tr>
            <td><?php echo h($row['title']); ?></td>
            <td><?php echo h($row['author']); ?></td>
            <td><?php echo h($row['issue_date']); ?></td>
            <td><?php echo h($row['due_date']); ?></td>
            <td><span class="badge <?php echo $overdue ? 'overdue' : 'borrowed'; ?>"><?php echo $overdue ? 'Overdue' : 'Issued'; ?></span></td>
            <td>
                <form action="renew.php" method="POST" style="display:inline;">
                    <input type="hidden" name="loan_id" value="<?php echo (int)$row['loan_id']; ?>">
                    <button type="submit" class="btn small secondary">Renew</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php endif; ?>
</div>

<div class="card">
    <h3 style="margin-top:0;">Browse by Category</h3>
    <?php while ($c = $categories->fetch_assoc()): ?>
        <a href="search.php?category=<?php echo (int)$c['category_id']; ?>" class="btn small secondary" style="margin:0 6px 6px 0;">
            <?php echo h($c['category_name']); ?>
        </a>
    <?php endwhile; ?>
</div>

<?php require '../includes/footer.php'; ?>
