<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$base = '../';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$edit_book = null;
if (!empty($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM books WHERE book_id = ?");
    $stmt->bind_param('i', $_GET['edit']);
    $stmt->execute();
    $edit_book = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name");
$books = $conn->query(
    "SELECT b.*, c.category_name FROM books b LEFT JOIN categories c ON c.category_id = b.category_id ORDER BY b.title ASC"
);

$page_title = 'Manage Books';
require '../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert <?php echo h($flash['type']); ?>"><?php echo h($flash['msg']); ?></div>
<?php endif; ?>

<div class="layout">
    <div class="sidebar">
        <h4 style="margin-top:0;">Manage</h4>
        <a href="dashboard.php">Dashboard</a>
        <a href="books.php"><strong>Books</strong></a>
        <a href="members.php">Members</a>
        <a href="loans.php">Loans &amp; Returns</a>
        <a href="reservations.php">Reservations</a>
        <a href="fines.php">Fines</a>
    </div>

    <div class="main">
        <div class="card">
            <h3 style="margin-top:0;"><?php echo $edit_book ? 'Edit Book' : 'Add New Book'; ?></h3>
            <form action="book_save.php" method="POST">
                <?php if ($edit_book): ?>
                    <input type="hidden" name="book_id" value="<?php echo (int)$edit_book['book_id']; ?>">
                <?php endif; ?>
                <div class="layout" style="align-items:flex-start;">
                    <div style="flex:1;">
                        <div class="form-group"><label>Title</label>
                            <input type="text" name="title" required value="<?php echo h($edit_book['title'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Author</label>
                            <input type="text" name="author" required value="<?php echo h($edit_book['author'] ?? ''); ?>"></div>
                        <div class="form-group"><label>ISBN</label>
                            <input type="text" name="isbn" value="<?php echo h($edit_book['isbn'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Category</label>
                            <select name="category_id">
                                <option value="">— None —</option>
                                <?php $categories->data_seek(0); while ($c = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$c['category_id']; ?>" <?php echo (isset($edit_book['category_id']) && $edit_book['category_id'] == $c['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo h($c['category_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div style="flex:1;">
                        <div class="form-group"><label>Publisher</label>
                            <input type="text" name="publisher" value="<?php echo h($edit_book['publisher'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Edition</label>
                            <input type="text" name="edition" value="<?php echo h($edit_book['edition'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Year</label>
                            <input type="number" name="year" value="<?php echo h($edit_book['year'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Total Copies</label>
                            <input type="number" name="total_copies" min="1" required value="<?php echo h($edit_book['total_copies'] ?? 1); ?>"></div>
                    </div>
                </div>
                <button type="submit" class="btn"><?php echo $edit_book ? 'Save Changes' : 'Add Book'; ?></button>
                <?php if ($edit_book): ?><a href="books.php" class="btn secondary">Cancel</a><?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">All Books</h3>
            <table>
                <tr><th>Title</th><th>Author</th><th>Category</th><th>Copies</th><th>Status</th><th></th></tr>
                <?php while ($b = $books->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($b['title']); ?></td>
                    <td><?php echo h($b['author']); ?></td>
                    <td><?php echo h($b['category_name'] ?? '—'); ?></td>
                    <td><?php echo (int)$b['available_copies']; ?> / <?php echo (int)$b['total_copies']; ?></td>
                    <td><span class="badge <?php echo h($b['status']); ?>"><?php echo h(ucfirst($b['status'])); ?></span></td>
                    <td>
                        <a href="books.php?edit=<?php echo (int)$b['book_id']; ?>" class="btn small secondary">Edit</a>
                        <form action="book_delete.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this book? This cannot be undone.');">
                            <input type="hidden" name="book_id" value="<?php echo (int)$b['book_id']; ?>">
                            <button type="submit" class="btn small danger">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>
