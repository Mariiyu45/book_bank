<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$loan_id = (int)($_POST['loan_id'] ?? 0);

$conn->begin_transaction();
try {
    $stmt = $conn->prepare(
        "SELECT l.*, b.title, b.available_copies, b.total_copies FROM loans l
         JOIN books b ON b.book_id = l.book_id WHERE l.loan_id = ? FOR UPDATE"
    );
    $stmt->bind_param('i', $loan_id);
    $stmt->execute();
    $loan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$loan || $loan['status'] === 'returned') {
        throw new Exception('Loan not found or already returned.');
    }

    $return_date = date('Y-m-d');
    $fine = calculate_fine($loan['due_date'], $return_date);

    $stmt = $conn->prepare(
        "UPDATE loans SET return_date = ?, status = 'returned', fine_amount = ? WHERE loan_id = ?"
    );
    $stmt->bind_param('sdi', $return_date, $fine, $loan_id);
    $stmt->execute();
    $stmt->close();

    log_transaction($conn, $loan['member_id'], $loan_id, 'return');
    if ($fine > 0) {
        log_transaction($conn, $loan['member_id'], $loan_id, 'fine', $fine);
    }

    // Check for a pending reservation on this book (oldest first)
    $stmt = $conn->prepare(
        "SELECT reservation_id, member_id FROM reservations
         WHERE book_id = ? AND status = 'pending' ORDER BY reservation_date ASC LIMIT 1 FOR UPDATE"
    );
    $stmt->bind_param('i', $loan['book_id']);
    $stmt->execute();
    $next_reservation = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($next_reservation) {
        // Copy stays checked out logically (reserved for that member), not added back to available pool
        $stmt = $conn->prepare("UPDATE reservations SET status = 'notified' WHERE reservation_id = ?");
        $stmt->bind_param('i', $next_reservation['reservation_id']);
        $stmt->execute();
        $stmt->close();

        $status = 'reserved';
        $stmt = $conn->prepare("UPDATE books SET status = ? WHERE book_id = ?");
        $stmt->bind_param('si', $status, $loan['book_id']);
        $stmt->execute();
        $stmt->close();

        notify_member($conn, $next_reservation['member_id'], 'Good news! "' . $loan['title'] . '" is now available for you to pick up.');
        $_SESSION['flash'] = ['type' => 'success', 'msg' => '"' . $loan['title'] . '" returned. A reserved copy is now held for the next member in line.'];
    } else {
        $new_available = min($loan['total_copies'], $loan['available_copies'] + 1);
        $status = 'available';
        $stmt = $conn->prepare("UPDATE books SET available_copies = ?, status = ? WHERE book_id = ?");
        $stmt->bind_param('isi', $new_available, $status, $loan['book_id']);
        $stmt->execute();
        $stmt->close();

        $_SESSION['flash'] = ['type' => 'success', 'msg' => '"' . $loan['title'] . '" returned.' . ($fine > 0 ? ' Fine of KES ' . number_format($fine, 2) . ' recorded.' : '')];
    }

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['flash'] = ['type' => 'error', 'msg' => $e->getMessage()];
}

redirect('loans.php');
