<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$reservation_id = (int)($_POST['reservation_id'] ?? 0);

$stmt = $conn->prepare("UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ?");
$stmt->bind_param('i', $reservation_id);
$stmt->execute();
$stmt->close();

$_SESSION['flash'] = ['type' => 'success', 'msg' => 'Reservation cancelled.'];
redirect('reservations.php');
