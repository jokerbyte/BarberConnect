<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/db.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = $_SESSION["action_message"] ?? "";
unset($_SESSION["action_message"]);

// Search and filter inputs
$search = trim($_GET["search"] ?? "");
$statusFilter = $_GET["status"] ?? "";

$allowedStatuses = ["pending", "confirmed", "rejected"];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = "";
}

// Dashboard statistics: always show all bookings
$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'confirmed') AS confirmed,
        SUM(status = 'rejected') AS rejected
    FROM bookings
");

$stats = $statsStmt->fetch();

$total = (int)($stats["total"] ?? 0);
$pending = (int)($stats["pending"] ?? 0);
$confirmed = (int)($stats["confirmed"] ?? 0);
$rejected = (int)($stats["rejected"] ?? 0);

// Build filtered booking query
$sql = "
    SELECT id, customer_name, phone, service,
           booking_date, booking_time, status, message
    FROM bookings
    WHERE 1 = 1
";

$params = [];

if ($search !== "") {
    $sql .= " AND (customer_name LIKE ? OR phone LIKE ?)";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
}

if ($statusFilter !== "") {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY booking_date DESC, booking_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$bookings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>BarberConnect Admin Dashboard</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    background: #101010;
    color: white;
    font-family: Arial, sans-serif;
    padding: 20px;
}

header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 30px;
}

h1, h2 {
    color: #d4af37;
}

a {
    text-decoration: none;
}

.logout {
    color: #d4af37;
    border: 1px solid #d4af37;
    padding: 10px 15px;
    border-radius: 6px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 15px;
    margin: 20px 0 30px;
}

.card {
    background: #1c1c1c;
    border: 1px solid #333;
    border-radius: 10px;
    padding: 20px;
}

.card p {
    color: #aaa;
    margin-bottom: 10px;
}

.card strong {
    font-size: 28px;
    color: #d4af37;
}

.notice {
    background: #263c2c;
    color: #a9f0b8;
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 18px 0;
    background: #1c1c1c;
    padding: 15px;
    border-radius: 10px;
}

.filters input,
.filters select {
    background: #101010;
    color: white;
    border: 1px solid #444;
    padding: 12px;
    border-radius: 6px;
    min-width: 150px;
    flex: 1;
}

.filters button,
.clear-filter {
    padding: 12px 18px;
    border: none;
    border-radius: 6px;
    background: #d4af37;
    color: #111;
    font-weight: bold;
    cursor: pointer;
}

.clear-filter {
    display: inline-block;
}

.results {
    color: #aaa;
    margin-bottom: 12px;
    font-size: 14px;
}

.table-wrap {
    overflow-x: auto;
    background: #1c1c1c;
    padding: 15px;
    border-radius: 10px;
    margin-top: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #333;
    text-align: left;
}

th {
    color: #d4af37;
}

td {
    color: #ddd;
}

.status {
    text-transform: capitalize;
    font-weight: bold;
}

.actions {
    display: flex;
    gap: 8px;
}

.actions button {
    padding: 8px 11px;
    border: none;
    border-radius: 5px;
    font-weight: bold;
    cursor: pointer;
}

.approve {
    background: #267c43;
    color: white;
}

.reject {
    background: #a83232;
    color: white;
}

.actions button:hover,
.filters button:hover {
    opacity: 0.8;
}

.empty {
    padding: 25px;
    text-align: center;
    color: #aaa;
}

@media(max-width: 600px) {
    body {
        padding: 12px;
    }

    .filters {
        flex-direction: column;
    }

    .filters input,
    .filters select {
        width: 100%;
    }
}
</style>
</head>

<body>

<header>
    <div>
        <h1>BarberConnect</h1>
        <p>
            Welcome,
            <?= htmlspecialchars($_SESSION["admin_username"]) ?>
        </p>
    </div>

    <a class="logout" href="logout.php">Logout</a>
</header>

<h2>Dashboard Overview</h2>

<?php if ($message): ?>
    <div class="notice">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<section class="cards">

    <div class="card">
        <p>Total Bookings</p>
        <strong><?= $total ?></strong>
    </div>

    <div class="card">
        <p>Pending</p>
        <strong><?= $pending ?></strong>
    </div>

    <div class="card">
        <p>Confirmed</p>
        <strong><?= $confirmed ?></strong>
    </div>

    <div class="card">
        <p>Rejected</p>
        <strong><?= $rejected ?></strong>
    </div>

</section>

<h2>Customer Bookings</h2>

<form method="GET" action="dashboard.php" class="filters">

    <input
        type="text"
        name="search"
        placeholder="Search name or phone..."
        value="<?= htmlspecialchars($search) ?>"
    >

    <select name="status">
        <option value="">All statuses</option>

        <option value="pending"
            <?= $statusFilter === "pending" ? "selected" : "" ?>>
            Pending
        </option>

        <option value="confirmed"
            <?= $statusFilter === "confirmed" ? "selected" : "" ?>>
            Confirmed
        </option>

        <option value="rejected"
            <?= $statusFilter === "rejected" ? "selected" : "" ?>>
            Rejected
        </option>
    </select>

    <button type="submit">Search / Filter</button>

    <a href="dashboard.php" class="clear-filter">
        Clear
    </a>

</form>

<p class="results">
    Showing <?= count($bookings) ?> matching booking(s).
</p>

<div class="table-wrap">

<table>

<thead>
<tr>
    <th>ID</th>
    <th>Customer</th>
    <th>Phone</th>
    <th>Service</th>
    <th>Date</th>
    <th>Time</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>

<?php if (empty($bookings)): ?>

<tr>
    <td colspan="8" class="empty">
        No matching bookings found.
    </td>
</tr>

<?php else: ?>

<?php foreach ($bookings as $booking): ?>

<tr>
    <td><?= (int)$booking["id"] ?></td>

    <td>
        <?= htmlspecialchars($booking["customer_name"]) ?>
    </td>

    <td>
        <?= htmlspecialchars($booking["phone"]) ?>
    </td>

    <td>
        <?= htmlspecialchars($booking["service"]) ?>
    </td>

    <td>
        <?= htmlspecialchars($booking["booking_date"]) ?>
    </td>

    <td>
        <?= htmlspecialchars($booking["booking_time"]) ?>
    </td>

    <td class="status">
        <?= htmlspecialchars($booking["status"]) ?>
    </td>

    <td>

    <?php if ($booking["status"] === "pending"): ?>

        <div class="actions">

            <form method="POST" action="booking-action.php">
                <input type="hidden" name="booking_id"
                       value="<?= (int)$booking["id"] ?>">

                <input type="hidden" name="status"
                       value="confirmed">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                <button class="approve" type="submit">
                    Approve
                </button>
            </form>

            <form method="POST" action="booking-action.php">
                <input type="hidden" name="booking_id"
                       value="<?= (int)$booking["id"] ?>">

                <input type="hidden" name="status"
                       value="rejected">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

                <button class="reject" type="submit">
                    Reject
                </button>
            </form>

        </div>

    <?php else: ?>

        <span>Completed action</span>

    <?php endif; ?>

    </td>
</tr>

<?php endforeach; ?>

<?php endif; ?>

</tbody>
</table>

</div>

</body>
</html>
