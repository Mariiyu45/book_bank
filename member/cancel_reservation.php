<?php
require '../includes/functions.php';
require '../config/db.php';
require_member();

$member_id = $_SESSION['member_id'];
$reservation_id = (int)($_POST['reservation_id'] ?? 0);

$stmt = $conn->prepare(
    "UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ? AND member_id = ?"
);
$stmt->bind_param('ii', $reservation_id, $member_id);
$stmt->execute();
$stmt->close();

$_SESSION['flash'] = ['type' => 'success', 'msg' => 'Reservation cancelled.'];
redirect('my_loans.php');
