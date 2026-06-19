<?php
session_start();
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? '';

    if (empty($email)) {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (empty($password)) {
        $error = "Password is required.";
    } elseif (empty($user_type)) {
        $error = "Please select a user type.";
    } elseif (!in_array($user_type, ['host', 'guest', 'admin'])) {
        $error = "Invalid user type selected.";
    } else {
        try {
            $table = $user_type;
            $id_column = ($user_type === 'admin') ? 'admin_id' : ($user_type === 'guest' ? 'guest_id' : 'host_id');

            $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user[$id_column];
                $_SESSION['user_type'] = $user_type;

                switch ($user_type) {
                    case 'host':
                        header("Location: host.php");
                        exit;
                    case 'guest':
                        header("Location: guest.php");
                        exit;
                    case 'admin':
                        header("Location: admin.php");
                        exit;
                    default:
                        header("Location: login.php");
                        exit;
                }
            } else {
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error = "An error occurred. Please try again.";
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
    <form method="POST" action="login.php">
        <img class="mb-2 d-block mx-auto" src="images/logo.png" alt="Logo" width="72" height="57">
        <h1 class="h3 mb-3 fw-normal text-center">Please sign in</h1>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="form-floating mb-2">
            <input type="email" class="form-control" id="floatingInput" name="email" placeholder="name@example.com">
            <label for="floatingInput">Email address</label>
        </div>

        <div class="form-floating mb-3">
            <input type="password" class="form-control" id="floatingPassword" name="password" placeholder="Password">
            <label for="floatingPassword">Password</label>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Sign in as:</label>
            <div class="d-flex justify-content-between">
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="user_type" id="roleGuest" value="guest" checked>
                    <label class="form-check-label" for="roleGuest">Guest</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="user_type" id="roleHost" value="host">
                    <label class="form-check-label" for="roleHost">Host</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="user_type" id="roleAdmin" value="admin">
                    <label class="form-check-label" for="roleAdmin">Admin</label>
                </div>
            </div>
        </div>

        <button class="btn btn-primary w-100 py-2" type="submit">Sign in</button>
        <p class="mt-3 text-center">Don't have an account?
            <a href="signup.php">Sign up here!</a>
        </p>
    </form>
</body>

</html>