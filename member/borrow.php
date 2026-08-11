<?php
require '../includes/functions.php';
require '../config/db.php';
require_member();

$member_id = $_SESSION['member_id'];
$book_id = (int)($_POST['book_id'] ?? 0);

$conn->begin_transaction();
try {
    // Lock the book row for this transaction to avoid a race between two members
    $stmt = $conn->prepare("SELECT title, available_copies FROM books WHERE book_id = ? FOR UPDATE");
    $stmt->bind_param('i', $book_id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$book) {
        throw new Exception('Book not found.');
    }
    if ($book['available_copies'] < 1) {
        throw new Exception('No copies of "' . $book['title'] . '" are currently available. Please reserve it instead.');
    }

    $issue_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+' . LOAN_PERIOD_DAYS . ' days'));

    $stmt = $conn->prepare(
        "INSERT INTO loans (member_id, book_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, 'issued')"
    );
    $stmt->bind_param('iiss', $member_id, $book_id, $issue_date, $due_date);
    $stmt->execute();
    $loan_id = $stmt->insert_id;
    $stmt->close();

    $new_available = $book['available_copies'] - 1;
    $new_status = $new_available > 0 ? 'available' : 'borrowed';
    $stmt = $conn->prepare("UPDATE books SET available_copies = ?, status = ? WHERE book_id = ?");
    $stmt->bind_param('isi', $new_available, $new_status, $book_id);
    $stmt->execute();
    $stmt->close();

    log_transaction($conn, $member_id, $loan_id, 'issue');

    $conn->commit();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'You have borrowed "' . $book['title'] . '". Due date: ' . $due_date . '.'];
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['flash'] = ['type' => 'error', 'msg' => $e->getMessage()];
}

redirect('search.php');
