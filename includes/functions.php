<?php
// Fine policy: KES 10 per day overdue, loan period 14 days.
define('LOAN_PERIOD_DAYS', 14);
define('FINE_PER_DAY', 10);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape output for safe HTML display. */
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/** Redirect helper. */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/** Require an active member session; bounce to login otherwise. */
function require_member() {
    if (empty($_SESSION['member_id'])) {
        redirect('../index.php');
    }
}

/** Require an active librarian session; bounce to login otherwise. */
function require_librarian() {
    if (empty($_SESSION['librarian_id'])) {
        redirect('../index.php');
    }
}

/**
 * Calculate the fine owed (in KES) for a loan given its due date and
 * an optional return date (defaults to today, i.e. "if returned now").
 */
function calculate_fine($due_date, $return_date = null) {
    $due = new DateTime($due_date);
    $end = $return_date ? new DateTime($return_date) : new DateTime();
    if ($end <= $due) {
        return 0.00;
    }
    $days_overdue = $due->diff($end)->days;
    return round($days_overdue * FINE_PER_DAY, 2);
}

/** Insert a row into notifications for a member. */
function notify_member($conn, $member_id, $message) {
    $stmt = $conn->prepare(
        "INSERT INTO notifications (member_id, message) VALUES (?, ?)"
    );
    $stmt->bind_param('is', $member_id, $message);
    $stmt->execute();
    $stmt->close();
}

/** Insert a row into the transactions audit table. */
function log_transaction($conn, $member_id, $loan_id, $type, $amount = 0.00) {
    $stmt = $conn->prepare(
        "INSERT INTO transactions (member_id, loan_id, transaction_type, amount) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('iisd', $member_id, $loan_id, $type, $amount);
    $stmt->execute();
    $stmt->close();
}
