<?php
/**
 * contact.php - receives the contact form of the homepage
 * Validates on the server, then saves the message in messages_contact.
 * Requires config/db.php (defines $pdo).
 */
require_once __DIR__ . '/config/db.php';

// Only accept form submissions (not someone typing the address in the browser)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#contact');
    exit;
}

// 1. Read the fields and remove any HTML tags
$nom     = strip_tags(trim($_POST['name'] ?? ''));
$email   = trim($_POST['email'] ?? '');
$sujet   = strip_tags(trim($_POST['subject'] ?? ''));
$message = strip_tags(trim($_POST['message'] ?? ''));

// 2. Validate every field on the server (same rules as main.js, plus maximum lengths)
$valid =
    mb_strlen($nom) >= 2      && mb_strlen($nom) <= 100 &&
    filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 150 &&
    mb_strlen($sujet) >= 3    && mb_strlen($sujet) <= 200 &&
    mb_strlen($message) >= 10 && mb_strlen($message) <= 5000;

if (!$valid) {
    header('Location: index.php?contact=error#contact');
    exit;
}

// 3. Save with a prepared statement (blocks SQL injection)
try {
    $stmt = $pdo->prepare(
        "INSERT INTO messages_contact (nom, email, sujet, message) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$nom, $email, $sujet, $message]);
} catch (PDOException $e) {
    header('Location: index.php?contact=error#contact');
    exit;
}

// 4. Go back to the contact section with a success flag
header('Location: index.php?contact=ok#contact');
exit;