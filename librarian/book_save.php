<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$book_id = $_POST['book_id'] ?? null;
$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$isbn = trim($_POST['isbn'] ?? '');
$category_id = $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;
$publisher = trim($_POST['publisher'] ?? '');
$edition = trim($_POST['edition'] ?? '');
$year = $_POST['year'] !== '' ? (int)$_POST['year'] : null;
$total_copies = max(1, (int)($_POST['total_copies'] ?? 1));

if ($title === '' || $author === '') {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Title and author are required.'];
    redirect('books.php');
}

if ($book_id) {
    // Editing: adjust available_copies by the same delta as total_copies changed,
    // never letting available drop below 0 or exceed the new total.
    $stmt = $conn->prepare("SELECT total_copies, available_copies FROM books WHERE book_id = ?");
    $stmt->bind_param('i', $book_id);
    $stmt->execute();
    $current = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$current) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Book not found.'];
        redirect('books.php');
    }

    $delta = $total_copies - $current['total_copies'];
    $new_available = max(0, min($total_copies, $current['available_copies'] + $delta));
    $status = $new_available > 0 ? 'available' : 'borrowed';

    $stmt = $conn->prepare(
        "UPDATE books SET title=?, author=?, isbn=?, category_id=?, publisher=?, edition=?, year=?, total_copies=?, available_copies=?, status=? WHERE book_id=?"
    );
    $stmt->bind_param('sssissiiisi', $title, $author, $isbn, $category_id, $publisher, $edition, $year, $total_copies, $new_available, $status, $book_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Book updated.'];
} else {
    $status = 'available';
    $stmt = $conn->prepare(
        "INSERT INTO books (title, author, isbn, category_id, publisher, edition, year, total_copies, available_copies, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param('sssissiiis', $title, $author, $isbn, $category_id, $publisher, $edition, $year, $total_copies, $total_copies, $status);
    $stmt->execute();
    $stmt->close();

    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Book added.'];
}

redirect('books.php');
