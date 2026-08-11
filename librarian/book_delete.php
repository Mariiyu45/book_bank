<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$book_id = (int)($_POST['book_id'] ?? 0);

$check = $conn->prepare("SELECT COUNT(*) c FROM loans WHERE book_id = ? AND status IN ('issued','overdue')");
$check->bind_param('i', $book_id);
$check->execute();
$active = $check->get_result()->fetch_assoc()['c'];
$check->close();

if ($active > 0) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Cannot delete this book — it has copies currently on loan.'];
} else {
    $stmt = $conn->prepare("DELETE FROM books WHERE book_id = ?");
    $stmt->bind_param('i', $book_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Book deleted.'];
}

redirect('books.php');
