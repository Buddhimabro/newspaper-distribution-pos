<?php
session_start();
include "../connection.php";
include "activity_log_helper.php";
header('Content-Type: application/json');
Database::setUpConnection();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$username = trim($input['username'] ?? '');

if (empty($username)) {
    echo json_encode(['success' => false, 'message' => 'Username is required']);
    exit;
}

// Find user
$user = Database::search("SELECT user_id, username FROM user WHERE username = '" . Database::$connection->real_escape_string($username) . "'");

if ($user->num_rows === 0) {
    // For security, don't reveal if user exists
    echo json_encode(['success' => true, 'message' => 'If this username exists, a reset link has been sent.']);
    exit;
}

$userData = $user->fetch_assoc();
$userId = $userData['user_id'];

// Generate secure token (32 bytes = 64 hex chars)
$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Check if reset already exists for this user
$existing = Database::search("SELECT reset_id FROM password_resets WHERE user_id = $userId AND expires_at > NOW()");
if ($existing->num_rows > 0) {
    // Delete old token
    Database::iud("DELETE FROM password_resets WHERE user_id = $userId");
}

// Store reset token
Database::iud("INSERT INTO password_resets (user_id, token, expires_at) VALUES ($userId, '$token', '$expiresAt')");

// Generate reset link
$resetLink = "http://localhost/pos/reset_password_token.php?token=$token";

// Get email - using username@example.com for now
// TODO: Add email field to user table and get from database
$to = $username . "@example.com";

// Email content
$subject = "Password Reset Request - PBK POS";
$message = "
Hi $username,

You requested to reset your password for your PBK POS account.

Click the link below to proceed:
$resetLink

This link will expire in 1 hour from the time you requested the reset.

If you didn't request this, please ignore this email.

---
Do not reply to this email. If you need help, contact your administrator.
PBK POS System
";

$headers = "From: noreply@pbkpos.local\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

// Send email
$emailSent = @mail($to, $subject, $message, $headers);

// Log the action
logActivity('FORGOT_PASSWORD', 'user', $userId, "Password reset requested for user '$username'. Email sent to: $to (" . ($emailSent ? 'success' : 'failed') . ")");

// Always return success message for security (don't reveal if user exists)
$response = [
    'success' => true,
    'message' => 'If this username exists, a password reset link has been sent to the email address on file. Please check your inbox (and spam folder).'
];

echo json_encode($response);
