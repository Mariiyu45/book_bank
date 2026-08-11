<?php
require '../includes/functions.php';
require '../config/db.php';
require_member();

$member_id = $_SESSION['member_id'];
$book_id = (int)($_POST['book_id'] ?? 0);

try {
    $stmt = $conn->prepare("SELECT title, available_copies FROM books WHERE book_id = ?");
    $stmt->bind_param('i', $book_id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$book) {
        throw new Exception('Book not found.');
    }
    if ($book['available_copies'] > 0) {
        throw new Exception('"' . $book['title'] . '" is currently available — you can borrow it directly instead of reserving.');
    }

    // Prevent duplicate active reservations by the same member for the same book
    $stmt = $conn->prepare(
        "SELECT reservation_id FROM reservations WHERE member_id = ? AND book_id = ? AND status IN ('pending','notified')"
    );
    $stmt->bind_param('ii', $member_id, $book_id);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        throw new Exception('You already have an active reservation for "' . $book['title'] . '".');
    }

    $stmt = $conn->prepare(
        "INSERT INTO reservations (member_id, book_id, status) VALUES (?, ?, 'pending')"
    );
    $stmt->bind_param('ii', $member_id, $book_id);
    $stmt->execute();
    $stmt->close();

    $book_status = 'reserved';
    $upd = $conn->prepare("UPDATE books SET status = ? WHERE book_id = ? AND available_copies = 0");
    $upd->bind_param('si', $book_status, $book_id);
    $upd->execute();
    $upd->close();

    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'You have reserved "' . $book['title'] . '". You will be notified when a copy becomes available.'];
} catch (Exception $e) {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => $e->getMessage()];
}

redirect('search.php');
