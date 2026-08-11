<?php
require '../includes/functions.php';
require '../config/db.php';
require_librarian();

$member_id = (int)($_POST['member_id'] ?? 0);

$stmt = $conn->prepare("SELECT status FROM members WHERE member_id = ?");
$stmt->bind_param('i', $member_id);
$stmt->execute();
$m = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($m) {
    $new_status = $m['status'] === 'active' ? 'inactive' : 'active';
    $stmt = $conn->prepare("UPDATE members SET status = ? WHERE member_id = ?");
    $stmt->bind_param('si', $new_status, $member_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Member status updated to ' . $new_status . '.'];
}

redirect('members.php');
