<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'host') {
    header('Location: login.php');
    exit;
}

$host_id = $_SESSION['user_id'];
$properties = [];

$sort_by = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'property_id';
$order = isset($_GET['order']) ? $_GET['order'] : 'asc';

// get property details
try {
    $sql = "
    SELECT 
    p.property_id, 
    p.title, 
    p.location,
    COALESCE(r.avg_rating, 0) AS avg_rating,
    COALESCE(b.total_revenue, 0) AS total_revenue
FROM property p
LEFT JOIN (
    SELECT property_id, AVG(rating) AS avg_rating
    FROM review
    GROUP BY property_id
) r ON p.property_id = r.property_id
LEFT JOIN (
    SELECT property_id, SUM(total_price) AS total_revenue
    FROM booking
    GROUP BY property_id
) b ON p.property_id = b.property_id
WHERE p.host_id = ?
ORDER BY $sort_by $order
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$host_id]);
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Unable to load properties. Please try again later.";
}

// get host stats
$host_stats = [];
try {
    $sql = "
   SELECT 
    COUNT(DISTINCT p.property_id) AS total_properties,
    COALESCE(AVG(r.avg_rating), 0) AS overall_avg_rating,
    COALESCE(SUM(b.total_revenue), 0) AS total_revenue,
    COALESCE(SUM(b.total_bookings), 0) AS total_bookings
FROM property p
LEFT JOIN (
    SELECT property_id, AVG(rating) AS avg_rating
    FROM review
    GROUP BY property_id
) r ON p.property_id = r.property_id
LEFT JOIN (
    SELECT property_id, 
           SUM(total_price) AS total_revenue,
           COUNT(booking_id) AS total_bookings
    FROM booking
    GROUP BY property_id
) b ON p.property_id = b.property_id
WHERE p.host_id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$host_id]);
    $host_stats = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Unable to load host statistics.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="images/logo.png">
    <link rel="stylesheet" href="style.css">
    <title>ShortStay</title>
</head>

<body class="bg-body-tertiary d-flex flex-column min-vh-100">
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
    <main class="container mt-4 flex-grow-1">
        <div class="mb-4">
            <h3>Host Statistics</h3>
            <div class="row">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><?= $host_stats['total_properties'] ?></h5>
                            <p class="card-text">Total Properties</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><?= number_format($host_stats['overall_avg_rating'], 1) ?> / 5</h5>
                            <p class="card-text">Average Rating</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title">$<?= number_format($host_stats['total_revenue'], 2) ?></h5>
                            <p class="card-text">Total Revenue</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><?= $host_stats['total_bookings'] ?></h5>
                            <p class="card-text">Total Bookings</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <h2>My Properties</h2>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php else: ?>
            <a href="add_property.php" class="btn btn-primary mb-3">Add Property</a>
            <form method="get" class="mb-3">
                <div class="row">
                    <div class="col-md-2">
                        <label for="sort_by" class="form-label">Sort by</label>
                        <select id="sort_by" name="sort_by" class="form-select">
                            <option value="property_id" <?= ($sort_by == 'property_id') ? 'selected' : '' ?>>Default</option>
                            <option value="title" <?= ($sort_by == 'title') ? 'selected' : '' ?>>Title</option>
                            <option value="location" <?= ($sort_by == 'location') ? 'selected' : '' ?>>Location</option>
                            <option value="avg_rating" <?= ($sort_by == 'avg_rating') ? 'selected' : '' ?>>Average Rating</option>
                            <option value="total_revenue" <?= ($sort_by == 'total_revenue') ? 'selected' : '' ?>>Total Revenue</option>

                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="order" class="form-label">Order</label>
                        <select id="order" name="order" class="form-select">
                            <option value="asc" <?= ($order == 'asc') ? 'selected' : '' ?>>Ascending</option>
                            <option value="desc" <?= ($order == 'desc') ? 'selected' : '' ?>>Descending</option>
                        </select>
                    </div>
                    <div class="col-md-1 align-self-end">
                        <button type="submit" class="btn btn-outline-primary w-100">Sort</button>
                    </div>
                </div>
            </form>

            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>No.</th>
                        <th>Title</th>
                        <th>Location</th>
                        <th>Avg Rating</th>
                        <th>Total Revenue</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $row_num = 1;
                    foreach ($properties as $prop): ?>
                        <tr>
                            <td><?= $row_num++ ?></td>
                            <td><?= htmlspecialchars($prop['title']) ?></td>
                            <td><?= htmlspecialchars($prop['location']) ?></td>
                            <td><?= number_format($prop['avg_rating'], 1) ?> / 5</td>
                            <td>$<?= number_format($prop['total_revenue'], 2) ?></td>
                            <td>
                                <a href="edit_property.php?id=<?= $prop['property_id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                <a href="delete_property.php?id=<?= $prop['property_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

    <footer class="footer bg-body-secondary py-3">
        <div class="container text-center">
            <small>
                &copy; <?= date('Y') ?> ShortStay. Created by Aldrin Filbert Maano.
            </small>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>