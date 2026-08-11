<?php
require '../includes/functions.php';
require '../config/db.php';
require_member();

$member_id = $_SESSION['member_id'];
$loan_id = (int)($_POST['loan_id'] ?? 0);

try {
    $stmt = $conn->prepare(
        "SELECT l.*, b.title FROM loans l JOIN books b ON b.book_id = l.book_id
         WHERE l.loan_id = ? AND l.member_id = ? AND l.status IN ('issued','overdue')"
    );
    $stmt->bind_param('ii', $loan_id, $member_id);
    $stmt->execute();
    $loan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$loan) {
        throw new Exception('Loan not found.');
    }
    if ($loan['due_date'] < date('Y-m-d')) {
        throw new Exception('"' . $loan['title'] . '" is overdue and cannot be renewed online. Please return it and settle any fine at the librarian\'s desk.');
    }

    $new_due = date('Y-m-d', strtotime($loan['due_date'] . ' +' . LOAN_PERIOD_DAYS . ' days'));
    $stmt = $conn->prepare("UPDATE loans SET due_date = ? WHERE loan_id = ?");
    $stmt->bind_param('si', $new_due, $loan_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['flash_dashboard'] = ['type' => 'success', 'msg' => '"' . $loan['title'] . '" renewed. New due date: ' . $new_due . '.'];
} catch (Exception $e) {
    $_SESSION['flash_dashboard'] = ['type' => 'error', 'msg' => $e->getMessage()];
}

redirect('dashboard.php');
