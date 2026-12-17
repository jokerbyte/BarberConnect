<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token
$token = $_POST["csrf_token"] ?? "";

if (
    !isset($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Invalid security token.");
}

$booking_id = filter_input(
    INPUT_POST,
    "booking_id",
    FILTER_VALIDATE_INT
);

$status = $_POST["status"] ?? "";

$allowed_statuses = ["confirmed", "rejected"];

if (!$booking_id || !in_array($status, $allowed_statuses, true)) {
    http_response_code(400);
    exit("Invalid booking request.");
}

try {
    $stmt = $pdo->prepare("
        UPDATE bookings
        SET status = ?
        WHERE id = ? AND status = 'pending'
    ");

    $stmt->execute([$status, $booking_id]);

    $_SESSION["action_message"] =
        $stmt->rowCount() === 1
        ? "Booking successfully updated."
        : "Booking was not found or is no longer pending.";

    header("Location: dashboard.php");
    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to update booking.");
}
