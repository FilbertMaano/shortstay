<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], ['host', 'guest'])) {
    header('Location: login.php');
    exit;
}

$user_type = $_SESSION['user_type'];
$user_id = $_SESSION['user_id'];
$error = '';

try {
    // get user details
    $stmt = $pdo->prepare("SELECT first_name, last_name, email, phone_number, password FROM $user_type WHERE {$user_type}_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $error = "User not found.";
    }
} catch (PDOException $e) {
    $error = "Unable to load profile.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = sanitize_input($_POST['first_name'] ?? '');
    $last_name = sanitize_input($_POST['last_name'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $phone_number = sanitize_input($_POST['phone_number'] ?? '');
    $password = trim($_POST['password'] ?? '');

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
    } elseif (strlen($phone_number) < 7 || strlen($phone_number) > 20) {
        $error = "Phone number length is invalid.";
    } else {
        if (!empty($password)) {

            if (strlen($password) < 8) {
                $error = "Password must be at least 8 characters long.";
            } elseif (strlen($password) > 255) {
                $error = "Password is too long.";
            } else {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
            }
        } else {
            $password_hash = $user['password'];
        }


        if (!$error) {
            try {
                // update the user details if there are no errors
                $stmt = $pdo->prepare("UPDATE $user_type SET first_name=?, last_name=?, email=?, phone_number=?, password=? WHERE {$user_type}_id=?");
                $stmt->execute([$first_name, $last_name, $email, $phone_number, $password_hash, $user_id]);
                header('Location: profile.php?updated=1');
                exit;
            } catch (PDOException $e) {
                $error = "Error updating profile.";
            }
        }
    }

    $user = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone_number' => $phone_number
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="shortcut icon" href="images/logo.png">
    <link rel="stylesheet" href="style.css">
    <title>ShortStay</title>
</head>

<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-md bg-body-secondary">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="images/logo.png" alt="Logo" width="30" height="24" class="me-2">
                ShortStay
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" aria-current="page" href="<?= "$user_type.php" ?>">Properties</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $user_type . "_bookings.php" ?>">Bookings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">Profile</a>
                    </li>
                </ul>
                <div class="ms-auto">
                    <a href="logout.php" class="btn btn-outline-primary">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container flex-grow-1 py-4">
        <h2>Edit Profile</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="alert alert-success">Profile updated successfully!</div>
        <?php endif; ?>
        <form method="post" action="profile.php">
            <div class="mb-3">
                <label for="firstName" class="form-label">First Name</label>
                <input type="text" id="firstName" name="first_name" class="form-control" required maxlength="100" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="lastName" class="form-label">Last Name</label>
                <input type="text" id="lastName" name="last_name" class="form-control" required maxlength="100" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($user['email'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="phoneNumber" class="form-label">Phone Number</label>
                <input type="text" id="phoneNumber" name="phone_number" class="form-control" required maxlength="20" value="<?= htmlspecialchars($user['phone_number'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control" minlength="8" maxlength="255" />
            </div>
            <button type="submit" class="btn btn-primary">Update Profile</button>
        </form>
    </main>

    <footer class="footer bg-body-secondary py-3 mt-auto">
        <div class="container text-center">
            <small>&copy; <?= date('Y') ?> ShortStay. Created by Aldrin Filbert Maano.</small>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>