<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize_input($_POST['first_name'] ?? '');
    $last_name = sanitize_input($_POST['last_name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone = sanitize_input($_POST['phone_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? '';

    if (empty($first_name)) {
        $error = "First name is required.";
    } elseif (strlen($first_name) > 100) {
        $error = "First name is too long.";
    } elseif (empty($last_name)) {
        $error = "Last name is required.";
    } elseif (strlen($last_name) > 100) {
        $error = "Last name is too long.";
    } elseif (empty($email)) {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($phone) < 7) {
        $error = "Phone number is too short.";
    } elseif (strlen($phone) > 20) {
        $error = "Phone number is too long.";
    } elseif (empty($password)) {
        $error = "Password is required.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (strlen($password) > 255) {
        $error = "Password is too long.";
    } elseif (empty($user_type)) {
        $error = "Please select a user type.";
    } elseif (!in_array($user_type, ['host', 'guest'])) {
        $error = "Invalid user type selected.";
    } else {
        try {
            $table = $user_type;
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO `$table` (first_name, last_name, email, phone_number, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$first_name, $last_name, $email, $phone, $password_hash]);
            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            $error = "Error: Email already exists.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="shortcut icon" href="images/logo.png">
    <link rel="stylesheet" href="style.css">
    <title>ShortStay</title>
</head>

<body class="d-flex align-items-center justify-content-center py-4 bg-body-tertiary min-vh-100">
    <form method="POST" action="signup.php">
        <img class="mb-2 d-block mx-auto" src="images/logo.png" alt="Logo" width="72" height="57">
        <h1 class="h3 mb-3 fw-normal text-center">Sign Up</h1>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="form-floating mb-2">
            <input type="text" class="form-control" id="firstName" name="first_name" placeholder="First Name" value="<?= isset($_POST['first_name']) ? htmlspecialchars($_POST['first_name']) : '' ?>">
            <label for="firstName">First Name</label>
        </div>

        <div class="form-floating mb-2">
            <input type="text" class="form-control" id="lastName" name="last_name" placeholder="Last Name" value="<?= isset($_POST['last_name']) ? htmlspecialchars($_POST['last_name']) : '' ?>">
            <label for="lastName">Last Name</label>
        </div>

        <div class="form-floating mb-2">
            <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            <label for="email">Email address</label>
        </div>

        <div class="form-floating mb-2">
            <input type="text" class="form-control" id="phoneNumber" name="phone_number" placeholder="Phone Number" value="<?= isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : '' ?>">
            <label for="phoneNumber">Phone Number</label>
        </div>

        <div class="form-floating mb-3">
            <input type="password" class="form-control" id="password" name="password" placeholder="Password">
            <label for="password">Password</label>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Sign up as:</label>
            <div class="d-flex justify-content-between">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="user_type" id="roleGuest" value="guest" checked>
                    <label class="form-check-label" for="roleGuest">Guest</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="user_type" id="roleHost" value="host">
                    <label class="form-check-label" for="roleHost">Host</label>
                </div>
            </div>
        </div>

        <button class="btn btn-primary w-100 py-2" type="submit">Sign Up</button>
        <p class="mt-3 text-center">Already have an account? <a href="login.php">Sign in here!</a></p>
    </form>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>

</html>