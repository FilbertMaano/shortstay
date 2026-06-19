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
$prop = [];
$property_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($property_id <= 0) {
    header('Location: host.php');
    exit;
}

try {
    // get the property
    $stmt = $pdo->prepare("SELECT title, location, number_of_bedroom, number_of_bathroom, maximum_number_of_guest, price_per_night FROM property WHERE property_id = ? AND host_id = ?");
    $stmt->execute([$property_id, $host_id]);
    if ($stmt->rowCount() === 0) {
        header('Location: host.php');
        exit;
    }

    $prop = $stmt->fetch(PDO::FETCH_ASSOC);
    // get the json data (amenities, rules)
    $json_data = file_exists($json_path) ? file_get_contents($json_path) : '';
    $data = json_decode($json_data, true);
    if (!is_array($data)) $data = [];

    $amenities = implode(', ', $data[$property_id]['amenities']);
    $rules = implode(', ', $data[$property_id]['rules']);
} catch (Exception $e) {
    header('Location: host.php');
    exit;
}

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
    }

    if (isset($_FILES['property_image']) && ($_FILES['property_image']['error'] === UPLOAD_ERR_OK)) {
        $fileType = mime_content_type($_FILES['property_image']['tmp_name']);
        if ($fileType !== 'image/png') {
            $error = 'Only PNG images are allowed for property photo.';
        }
    }

    if (!$error) {
        try {
            // updates the property
            $stmt = $pdo->prepare(
                "UPDATE property 
                SET title = ?, 
                location = ?, 
                number_of_bedroom = ?, 
                number_of_bathroom = ?, 
                maximum_number_of_guest = ?, 
                price_per_night = ? 
                WHERE property_id = ? AND host_id = ?"
            );
            $stmt->execute([
                $title,
                $location,
                $number_of_bedroom,
                $number_of_bathroom,
                $maximum_number_of_guest,
                $price_per_night,
                $property_id,
                $host_id
            ]);

            // update the image
            if (isset($_FILES['property_image']) && ($_FILES['property_image']['error'] === UPLOAD_ERR_OK)) {
                $targetDir = 'images/properties/';
                $targetFile = $targetDir . $property_id . '.png';

                if (!move_uploaded_file($_FILES['property_image']['tmp_name'], $targetFile)) {
                    $error = 'Failed to save uploaded image.';
                }
            }

            // update json file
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
                header("Location: edit_property.php?id=$property_id&success=1");
                exit;
            }
        } catch (Exception $e) {
            $error = 'Error editing property. Please try again.';
        }
    }

    $prop = [
        'title' => $title,
        'location' => $location,
        'number_of_bedroom' => $number_of_bedroom,
        'number_of_bathroom' => $number_of_bathroom,
        'maximum_number_of_guest' => $maximum_number_of_guest,
        'price_per_night' => $price_per_night
    ];
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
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
        <h2>Edit Property</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="alert alert-success">Property updates successfully!</div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="title" class="form-label">Property Title</label>
                <input type="text" id="title" name="title" class="form-control" required value="<?= htmlspecialchars($prop['title'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="location" class="form-label">Location</label>
                <input type="text" id="location" name="location" class="form-control" required value="<?= htmlspecialchars($prop['location'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="number_of_bedroom" class="form-label">Number of Bedrooms</label>
                <input type="number" id="number_of_bedroom" name="number_of_bedroom" min="1" class="form-control" required value="<?= htmlspecialchars($prop['number_of_bedroom'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="number_of_bathroom" class="form-label">Number of Bathrooms</label>
                <input type="number" id="number_of_bathroom" name="number_of_bathroom" min="0" class="form-control" required value="<?= htmlspecialchars($prop['number_of_bathroom'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="maximum_number_of_guest" class="form-label">Maximum Number of Guests</label>
                <input type="number" id="maximum_number_of_guest" name="maximum_number_of_guest" min="1" class="form-control" required value="<?= htmlspecialchars($prop['maximum_number_of_guest'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="price_per_night" class="form-label">Price Per Night</label>
                <input type="number" id="price_per_night" name="price_per_night" min="0" step="0.01" class="form-control" required value="<?= htmlspecialchars($prop['price_per_night'] ?? '') ?>" />
            </div>
            <div class="mb-3">
                <label for="amenities" class="form-label">Amenities (comma separated)</label>
                <input type="text" id="amenities" name="amenities" class="form-control" value="<?= htmlspecialchars($amenities ?? '') ?>" placeholder="WiFi, TV, Parking" required />
            </div>
            <div class="mb-3">
                <label for="rules" class="form-label">Rules (comma separated)</label>
                <input type="text" id="rules" name="rules" class="form-control" value="<?= htmlspecialchars($rules ?? '') ?>" placeholder="No smoking, No pets" required />
            </div>

            <div class="mb-3">
                <?php
                $image_path = 'images/properties/' . $property_id . '.png';
                if (file_exists($image_path)) : ?>
                    <div class="mb-3">
                        <label class="form-label">Current Photo</label><br />
                        <img src="<?= htmlspecialchars($image_path) ?>" alt="Property Image" class="img-thumbnail" style="max-width: 300px;">
                    </div>
                <?php endif; ?>
                <label for="property_image" class="form-label">Change Photo (PNG only)</label>
                <input type="file" id="property_image" name="property_image" accept="image/png" class="form-control" />
            </div>
            <button type="submit" class="btn btn-primary">Update Property</button>
        </form>
        <hr>
        <div class="mt-2">
            <?php
            // get the reviews for this property
            $reviews = [];
            try {
                $stmt = $pdo->prepare("
                    SELECT r.rating, r.comment, r.date, g.first_name, g.last_name 
                    FROM review r
                    JOIN guest g ON r.guest_id = g.guest_id
                    WHERE r.property_id = ?
                    ORDER BY r.date DESC
                ");
                $stmt->execute([$property_id]);
                $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $review_error = "Unable to load property reviews.";
            }

            ?>
            <h5 class="mb-3">Guest Reviews <span class="text-muted">(<?= Count($reviews) ?>)</span></h5>
            <?php if ($review_error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($review_error) ?></div>
            <?php else: ?>
                <?php if ($reviews): ?>
                    <?php foreach ($reviews as $r): ?>
                        <div class="review-card mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?></strong><br>
                                    <small class="text-muted"><?= date('M j, Y', strtotime($r['date'])) ?></small>
                                </div>
                                <div class="text-warning">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi <?= $i <= $r['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p class="mt-2 mb-0"><?= nl2br(htmlspecialchars($r['comment'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No reviews yet.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
    <footer class="footer bg-body-secondary py-3 mt-auto">
        <div class="container text-center">&copy; <?= date('Y') ?> ShortStay by Aldrin Filbert Maano</div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>