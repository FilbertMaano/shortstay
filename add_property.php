<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'host') {
    header('Location: login.php');
    exit;
}

$host_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize_input($_POST['title'] ?? '');
    $location = sanitize_input($_POST['location'] ?? '');
    $number_of_bedroom = intval($_POST['number_of_bedroom'] ?? 0);
    $number_of_bathroom = intval($_POST['number_of_bathroom'] ?? 0);
    $maximum_number_of_guest = intval($_POST['maximum_number_of_guest'] ?? 0);
    $price_per_night = floatval($_POST['price_per_night'] ?? 0);

    $amenities = $_POST['amenities'] ?? '';
    $rules = $_POST['rules'] ?? '';

    if (!$title || !$location || !$amenities || !$rules || $number_of_bedroom <= 0 || $number_of_bathroom < 0 || $maximum_number_of_guest <= 0 || $price_per_night <= 0) {
        $error = 'Please fill in all required fields with valid values.';
    } elseif (!isset($_FILES['property_image']) || $_FILES['property_image']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'Property image is required.';
    } elseif ($_FILES['property_image']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Error uploading the image.';
    } else {
        $fileType = mime_content_type($_FILES['property_image']['tmp_name']);
        if ($fileType !== 'image/png') {
            $error = 'Only PNG images are allowed for property photo.';
        }
    }

    if (!$error) {
        try {
            // add the property to the database
            $stmt = $pdo->prepare("INSERT INTO property (host_id, title, location, number_of_bedroom, number_of_bathroom, maximum_number_of_guest, price_per_night) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$host_id, $title, $location, $number_of_bedroom, $number_of_bathroom, $maximum_number_of_guest, $price_per_night]);
            $property_id = $pdo->lastInsertId();

            // upload the image of the property
            $targetDir = 'images/properties/';
            $targetFile = $targetDir . $property_id . '.png';

            if (!move_uploaded_file($_FILES['property_image']['tmp_name'], $targetFile)) {
                $error = 'Failed to save uploaded image.';
            }

            // add to the json file
            $amenities_array = array_filter(array_map('trim', explode(',', $amenities)));
            $rules_array = array_filter(array_map('trim', explode(',', $rules)));

            $json_data = file_exists($json_path) ? file_get_contents($json_path) : '';
            $data = json_decode($json_data, true);
            if (!is_array($data)) $data = [];

            $data[$property_id] = [
                'amenities' => $amenities_array,
                'rules' => $rules_array
            ];

            if (file_put_contents($json_path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX) === false) {
                $error = "Failed to save amenities and rules.";
            }

            if (!$error) {
                header("Location: host.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Error saving property. Please try again.';
        }
    }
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
                        <a class="nav-link active" aria-current="page" href="host.php">Properties</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="host_bookings.php">Bookings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">Profile</a>
                    </li>
                </ul>
                <div class="ms-auto">
                    <a href="logout.php" class="btn btn-outline-primary">Logout</a>
                </div>
            </div>
        </div>
    </nav>
    <main class="container flex-grow-1 py-4">
        <h2>Add New Property</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="title" class="form-label">Property Title</label>
                <input type="text" id="title" name="title" class="form-control" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="location" class="form-label">Location</label>
                <input type="text" id="location" name="location" class="form-control" required value="<?= htmlspecialchars($_POST['location'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="number_of_bedroom" class="form-label">Number of Bedrooms</label>
                <input type="number" id="number_of_bedroom" name="number_of_bedroom" min="1" class="form-control" required value="<?= htmlspecialchars($_POST['number_of_bedroom'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="number_of_bathroom" class="form-label">Number of Bathrooms</label>
                <input type="number" id="number_of_bathroom" name="number_of_bathroom" min="0" class="form-control" required value="<?= htmlspecialchars($_POST['number_of_bathroom'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="maximum_number_of_guest" class="form-label">Maximum Number of Guests</label>
                <input type="number" id="maximum_number_of_guest" name="maximum_number_of_guest" min="1" class="form-control" required value="<?= htmlspecialchars($_POST['maximum_number_of_guest'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="price_per_night" class="form-label">Price Per Night</label>
                <input type="number" id="price_per_night" name="price_per_night" min="0" step="0.01" class="form-control" required value="<?= htmlspecialchars($_POST['price_per_night'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="amenities" class="form-label">Amenities (comma separated)</label>
                <input type="text" id="amenities" name="amenities" class="form-control" value="<?= htmlspecialchars($_POST['amenities'] ?? '') ?>" placeholder="WiFi, TV, Parking" required />
            </div>
            <div class="mb-3">
                <label for="rules" class="form-label">Rules (comma separated)</label>
                <input type="text" id="rules" name="rules" class="form-control" value="<?= htmlspecialchars($_POST['rules'] ?? '') ?>" placeholder="No smoking, No pets" required />
            </div>

            <div class="mb-3">
                <label for="property_image" class="form-label">Photo (PNG only)</label>
                <input type="file" id="property_image" name="property_image" accept="image/png" class="form-control" required />
            </div>
            <button type="submit" class="btn btn-primary">Add Property</button>
        </form>
    </main>
    <footer class="footer bg-body-secondary py-3 mt-auto">
        <div class="container text-center">&copy; <?= date('Y') ?> ShortStay by Aldrin Filbert Maano</div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>