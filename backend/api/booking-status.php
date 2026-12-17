<?php
header("Content-Type: application/json");

require_once __DIR__ . "/../../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Method not allowed."
    ]);
    exit;
}

$reference = strtoupper(trim($_POST["booking_id"] ?? ""));
$phone = trim($_POST["phone"] ?? "");

if (!preg_match('/^BC-(\d{4,})$/', $reference, $matches)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Enter a valid reference, e.g. BC-0001."
    ]);
    exit;
}

$booking_id = (int) $matches[1];

if ($booking_id < 1 || $phone === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Enter your booking reference and phone number."
    ]);
    exit;
}

try {

    $stmt = $pdo->prepare("
        SELECT
            id,
            customer_name,
            service,
            booking_date,
            booking_time,
            status
        FROM bookings
        WHERE id = ? AND phone = ?
        LIMIT 1
    ");

    $stmt->execute([$booking_id, $phone]);

    $booking = $stmt->fetch();

    if (!$booking) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Booking not found. Check your details."
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "booking" => [
            "reference" => "BC-" . str_pad(
                $booking["id"],
                4,
                "0",
                STR_PAD_LEFT
            ),
            "customer_name" => $booking["customer_name"],
            "service" => $booking["service"],
            "booking_date" => $booking["booking_date"],
            "booking_time" => $booking["booking_time"],
            "status" => $booking["status"]
        ]
    ]);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to check booking status."
    ]);
}
