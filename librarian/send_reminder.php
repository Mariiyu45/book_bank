<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$loan_id = (int)($_POST['loan_id'] ?? 0);

$stmt = $conn->prepare(
    "SELECT l.member_id, b.title, l.due_date FROM loans l JOIN books b ON b.book_id = l.book_id WHERE l.loan_id = ?"
);
$stmt->bind_param('i', $loan_id);
$stmt->execute();
$loan = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($loan) {
    $msg = 'Reminder: "' . $loan['title'] . '" was due on ' . $loan['due_date'] . '. Please return it to avoid further fines.';
    notify_member($conn, $loan['member_id'], $msg);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Reminder sent to member.'];
} else {
    $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Loan not found.'];
}

redirect('dashboard.php');
