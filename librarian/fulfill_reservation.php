<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$reservation_id = (int)($_POST['reservation_id'] ?? 0);

$conn->begin_transaction();
try {
    $stmt = $conn->prepare(
        "SELECT r.*, b.title FROM reservations r JOIN books b ON b.book_id = r.book_id
         WHERE r.reservation_id = ? AND r.status = 'notified' FOR UPDATE"
    );
    $stmt->bind_param('i', $reservation_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$res) {
        throw new Exception('Reservation not found or not ready for pickup.');
    }

    $issue_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+' . LOAN_PERIOD_DAYS . ' days'));

    $stmt = $conn->prepare(
        "INSERT INTO loans (member_id, book_id, issue_date, due_date, status) VALUES (?, ?, ?, ?, 'issued')"
    );
    $stmt->bind_param('iiss', $res['member_id'], $res['book_id'], $issue_date, $due_date);
    $stmt->execute();
    $loan_id = $stmt->insert_id;
    $stmt->close();

    $stmt = $conn->prepare("UPDATE reservations SET status = 'fulfilled' WHERE reservation_id = ?");
    $stmt->bind_param('i', $reservation_id);
    $stmt->execute();
    $stmt->close();

    // Book status: still no free copy, but no longer "reserved" limbo unless another reservation queued
    $remaining = $conn->prepare("SELECT COUNT(*) c FROM reservations WHERE book_id = ? AND status = 'pending'");
    $remaining->bind_param('i', $res['book_id']);
    $remaining->execute();
    $has_more = $remaining->get_result()->fetch_assoc()['c'] > 0;
    $remaining->close();

    $status = $has_more ? 'reserved' : 'borrowed';
    $stmt = $conn->prepare("UPDATE books SET status = ? WHERE book_id = ?");
    $stmt->bind_param('si', $status, $res['book_id']);
    $stmt->execute();
    $stmt->close();

    log_transaction($conn, $res['member_id'], $loan_id, 'issue');

    $conn->commit();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => '"' . $res['title'] . '" issued to member. Due date: ' . $due_date . '.'];
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['flash'] = ['type' => 'error', 'msg' => $e->getMessage()];
}

redirect('reservations.php');
