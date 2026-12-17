<?php

header("Content-Type: application/json");

require_once __DIR__ . "/../../config/db.php";

// Allow POST requests only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

// Collect form data
$name = trim($_POST["customer_name"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$email = trim($_POST["email"] ?? "");
$service = trim($_POST["service"] ?? "");
$date = trim($_POST["booking_date"] ?? "");
$time = trim($_POST["booking_time"] ?? "");
$message = trim($_POST["message"] ?? "");

// Validate required fields
if (
    $name === "" ||
    $phone === "" ||
    $service === "" ||
    $date === "" ||
    $time === ""
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please complete all required fields."
    ]);
    exit;
}

// Validate email if provided
if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid email address."
    ]);
    exit;
}

// Validate date and time formats
$dateObject = DateTime::createFromFormat("!Y-m-d", $date);
$timeObject = DateTime::createFromFormat("!H:i", $time);

if (
    !$dateObject ||
    $dateObject->format("Y-m-d") !== $date ||
    !$timeObject ||
    $timeObject->format("H:i") !== $time
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Please provide a valid appointment date and time."
    ]);
    exit;
}

try {
    $sql = "INSERT INTO bookings
        (customer_name, phone, email, service,
         booking_date, booking_time, message)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $name,
        $phone,
        $email ?: null,
        $service,
        $date,
        $time,
        $message
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Booking submitted successfully!",
        "booking_id" => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    // Duplicate active appointment slot
    if (
        $e->getCode() === "23000" ||
        (isset($e->errorInfo[1]) && (int)$e->errorInfo[1] === 1062)
    ) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "message" => "Sorry, that appointment slot is already booked. Please choose another date or time."
        ]);
        exit;
    }

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to process booking. Please try again later."
    ]);
}
