<?php
require '../includes/functions.php';
require '../config/db.php';
require_member();

$base = '../';

$q = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
$author = trim($_GET['author'] ?? '');
$availability = $_GET['availability'] ?? '';

$conditions = [];
$params = [];
$types = '';

if ($q !== '') {
    $conditions[] = "(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $like = "%$q%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}
if ($category !== '') {
    $conditions[] = "b.category_id = ?";
    $params[] = $category;
    $types .= 'i';
}
if ($author !== '') {
    $conditions[] = "b.author LIKE ?";
    $params[] = "%$author%";
    $types .= 's';
}
if ($availability === 'available') {
    $conditions[] = "b.available_copies > 0";
} elseif ($availability === 'unavailable') {
    $conditions[] = "b.available_copies = 0";
}

$where = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$sql = "SELECT b.*, c.category_name FROM books b
        LEFT JOIN categories c ON c.category_id = b.category_id
        $where ORDER BY b.title ASC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$results = $stmt->get_result();

$categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$page_title = 'Search Books';
require '../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?php echo h($flash['type']); ?>"><?php echo h($flash['msg']); ?></div>
<?php endif; ?>

<div class="layout">
    <div class="sidebar">
        <h4 style="margin-top:0;">Filters</h4>
        <form method="GET">
            <input type="hidden" name="q" value="<?php echo h($q); ?>">
            <div class="form-group">
                <label>Category</label>
                <select name="category" onchange="this.form.submit()">
                    <option value="">All</option>
                    <?php while ($c = $categories->fetch_assoc()): ?>
                        <option value="<?php echo (int)$c['category_id']; ?>" <?php echo ($category == $c['category_id']) ? 'selected' : ''; ?>>
                            <?php echo h($c['category_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Author</label>
                <input type="text" name="author" value="<?php echo h($author); ?>">
            </div>
            <div class="form-group">
                <label>Availability</label>
                <select name="availability" onchange="this.form.submit()">
                    <option value="">Any</option>
                    <option value="available" <?php echo $availability==='available'?'selected':''; ?>>Available now</option>
                    <option value="unavailable" <?php echo $availability==='unavailable'?'selected':''; ?>>Currently unavailable</option>
                </select>
            </div>
            <button type="submit" class="btn small" style="width:100%;">Apply</button>
        </form>
    </div>

    <div class="main">
        <div class="card">
            <form method="GET" style="display:flex; gap:8px;">
                <input type="text" name="q" value="<?php echo h($q); ?>" placeholder="Search by title, author, ISBN..." style="flex:1; padding:9px; border:1px solid #ccd3d9; border-radius:6px;">
                <button type="submit" class="btn">Search</button>
            </form>
        </div>

        <div class="card">
            <table>
                <tr><th>Title</th><th>Author</th><th>Category</th><th>Available</th><th></th></tr>
                <?php if ($results->num_rows === 0): ?>
                    <tr><td colspan="5" style="color:#667;">No books matched your search.</td></tr>
                <?php endif; ?>
                <?php while ($b = $results->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($b['title']); ?></td>
                    <td><?php echo h($b['author']); ?></td>
                    <td><?php echo h($b['category_name'] ?? '—'); ?></td>
                    <td>
                        <?php if ($b['available_copies'] > 0): ?>
                            <span class="badge available"><?php echo (int)$b['available_copies']; ?> / <?php echo (int)$b['total_copies']; ?> available</span>
                        <?php else: ?>
                            <span class="badge borrowed">0 / <?php echo (int)$b['total_copies']; ?> available</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($b['available_copies'] > 0): ?>
                            <form action="borrow.php" method="POST" style="display:inline;">
                                <input type="hidden" name="book_id" value="<?php echo (int)$b['book_id']; ?>">
                                <button type="submit" class="btn small">Borrow</button>
                            </form>
                        <?php else: ?>
                            <form action="reserve.php" method="POST" style="display:inline;">
                                <input type="hidden" name="book_id" value="<?php echo (int)$b['book_id']; ?>">
                                <button type="submit" class="btn small secondary">Reserve</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
