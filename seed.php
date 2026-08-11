<?php
/**
 * Run this ONCE in the browser (http://localhost/bookbank/seed.php) after
 * importing sql/schema.sql, to create demo login accounts. Delete this
 * file afterwards - it should never ship to a real deployment.
 */
require 'config/db.php';

$messages = [];

// Demo librarian
$check = $conn->prepare("SELECT librarian_id FROM librarians WHERE email = ?");
$email = 'admin@bookbank.local';
$check->bind_param('s', $email);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO librarians (name, designation, email, password) VALUES (?, 'Head Librarian', ?, ?)");
    $name = 'Mr. Chrispinus Ambani';
    $stmt->bind_param('sss', $name, $email, $hash);
    $stmt->execute();
    $messages[] = "Created librarian login -> admin@bookbank.local / admin123";
} else {
    $messages[] = "Librarian demo account already exists.";
}
$check->close();

// Demo member
$check = $conn->prepare("SELECT member_id FROM members WHERE email = ?");
$email2 = 'jane@student.tuk.ac.ke';
$check->bind_param('s', $email2);
$check->execute();
if ($check->get_result()->num_rows === 0) {
    $hash2 = password_hash('student123', PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO members (name, email, phone, address, password) VALUES (?, ?, '0700000000', 'Nairobi', ?)");
    $name2 = 'Jane Wanjiru';
    $stmt->bind_param('sss', $name2, $email2, $hash2);
    $stmt->execute();
    $messages[] = "Created member login -> jane@student.tuk.ac.ke / student123";
} else {
    $messages[] = "Member demo account already exists.";
}
$check->close();

header('Content-Type: text/plain');
foreach ($messages as $m) {
    echo $m . "\n";
}
echo "\nDone. Delete seed.php now, then go to index.php to log in.\n";
