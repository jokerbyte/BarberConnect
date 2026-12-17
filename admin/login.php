<?php
session_start();

require_once __DIR__ . "/../config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Please enter your username and password.";
    } else {

        $stmt = $pdo->prepare(
            "SELECT id, username, password_hash
             FROM admin_users
             WHERE username = ?"
        );

        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin["password_hash"])) {

            session_regenerate_id(true);

            $_SESSION["admin_id"] = $admin["id"];
            $_SESSION["admin_username"] = $admin["username"];

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | BarberConnect</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: #101010;
            color: #fff;
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background: #1a1a1a;
            border: 1px solid #b58a36;
            border-radius: 14px;
            padding: 35px;
            width: 100%;
            max-width: 420px;
        }

        h1 {
            color: #d4af37;
            text-align: center;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #aaa;
            margin-bottom: 30px;
        }

        label {
            display: block;
            margin: 15px 0 8px;
        }

        input {
            width: 100%;
            padding: 13px;
            background: #292929;
            border: 1px solid #444;
            border-radius: 6px;
            color: white;
            outline: none;
        }

        input:focus {
            border-color: #d4af37;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            background: #d4af37;
            color: #111;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #f0ca58;
        }

        .error {
            background: #421f1f;
            color: #ffaaaa;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .brand {
            color: #aaa;
            text-align: center;
            margin-top: 25px;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="login-card">

    <h1>BarberConnect</h1>

    <p class="subtitle">Administrator Portal</p>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label for="username">Username</label>

        <input
            type="text"
            id="username"
            name="username"
            required
            autocomplete="username"
        >

        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">LOGIN TO DASHBOARD</button>

    </form>

    <p class="brand">BarberConnect &copy; 2026</p>

</div>

</body>
</html>
