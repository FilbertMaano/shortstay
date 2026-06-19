<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$valid_sort = ['property_id', 'total_revenue', 'total_bookings', 'avg_rating', 'title', 'location', 'amenities'];
$json_data = file_exists($json_path) ? json_decode(file_get_contents($json_path), true) : [];

$hosts = [];
// get all the host
try {
    $stmt = $pdo->prepare("SELECT host_id, CONCAT(first_name, ' ', last_name) AS full_name FROM host;");
    $stmt->execute();
    $hosts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error loading hosts.";
}

// process filters
$host_id = intval($_GET['host_id']);
$host_id = $host_id <= 0 ? null : $host_id;
$sort_by = sanitize_input($_GET['sort_by']);
$sort_by = in_array($sort_by, $valid_sort) ? $sort_by : 'property_id';
$order_by = sanitize_input($_GET['order_by']);
$order_by = in_array($order_by, ['asc', 'desc']) ? $order_by : 'asc';

try {
    // call the stored procedure for property report
    // get the properties, use the filters
    $stmt = $pdo->prepare("CALL sp_property_report(?, ?, ?)");
    $stmt->execute([
        $host_id,
        $sort_by,
        $order_by
    ]);
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Unable to load the properties.";
}

// add the img path and amenity count for each property
// combining the diffrent types of data
foreach ($properties as &$row) {
    $id = $row['property_id'];
    $row['amenity_count'] = count($json_data[$id]['amenities'] ?? []);
    $img_path = "images/properties/{$id}.png";
    $row['img_path'] = file_exists($img_path) ? $img_path : 'No image.';
}
unset($row);

// sort by amenities
if ($sort_by === 'amenities') {
    usort($properties, function ($a, $b) use ($order_by) {
        $cmp = $b['amenity_count'] <=> $a['amenity_count'];
        return $order_by === 'asc' ? -$cmp : $cmp;
    });
}

// export to csv
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $folder = __DIR__ . '/reports';
    $filename = 'properties_report_' . date('Y-m-d_H-i-s') . '.csv';
    $filepath = $folder . '/' . $filename;

    try {
        $file = fopen($filepath, 'w');

        fputcsv($file, ['ID', 'Title', 'Location', 'Revenue', 'Bookings', 'Rating', 'Amenities', 'Image']);

        // put data for each property
        foreach ($properties as $p) {
            fputcsv($file, [
                $p['property_id'],
                $p['title'],
                $p['location'],
                number_format($p['total_revenue'], 2),
                (int)$p['total_bookings'],
                number_format($p['avg_rating'] ?? 0, 2),
                $p['amenity_count'] ?? 0,
                $p['img_path']
            ]);
        }

        fclose($file);
        $export_success = "Successfully saved CSV as $filename";
    } catch (Exception $e) {
        $export_error = "Error exporting to csv.";
    }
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-center">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="admin.php">Properties</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="host_report.php">Hosts</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="revenue_report.php">Revenue</a>
                    </li>
                </ul>
                <div class="ms-auto">
                    <a href="logout.php" class="btn btn-outline-primary">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container mt-4 flex-grow-1">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php else: ?>
            <?php if (isset($export_error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($export_error) ?></div>
            <?php elseif (isset($export_success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($export_success) ?></div>
            <?php endif; ?>
            <h2>Properties Performance Report</h2>
            <form method="get" class="mb-3">
                <div class="row g-3">
                    <div class="col-md-2">
                        <label for="host_id" class="form-label">Host</label>
                        <select name="host_id" class="form-select">
                            <option value="">All Host</option>
                            <?php foreach ($hosts as $host): ?>
                                <option value="<?= $host['host_id'] ?>" <?= ($host_id == $host['host_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($host['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="sort_by" class="form-label">Sort by</label>
                        <select id="sort_by" name="sort_by" class="form-select">
                            <option value="property_id" <?= $sort_by === 'property_id' ? 'selected' : '' ?>>ID</option>
                            <option value="title" <?= $sort_by === 'title' ? 'selected' : '' ?>>Title</option>
                            <option value="location" <?= $sort_by === 'location' ? 'selected' : '' ?>>Location</option>
                            <option value="total_revenue" <?= $sort_by === 'total_revenue' ? 'selected' : '' ?>>Total Revenue</option>
                            <option value="total_bookings" <?= $sort_by === 'total_bookings' ? 'selected' : '' ?>>Total Bookings</option>
                            <option value="avg_rating" <?= $sort_by === 'avg_rating' ? 'selected' : '' ?>>Average Rating</option>
                            <option value="amenities" <?= $sort_by === 'amenities' ? 'selected' : '' ?>>Amenities</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="order_by" class="form-label">Order</label>
                        <select id="order_by" name="order_by" class="form-select">
                            <option value="asc" <?= $order_by === 'asc' ? 'selected' : '' ?>>Ascending</option>
                            <option value="desc" <?= $order_by === 'desc' ? 'selected' : '' ?>>Descending</option>
                        </select>
                    </div>
                    <div class="col-md-1 align-self-end">
                        <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
                    </div>
                    <div class="col-md-2 align-self-end">
                        <button type="submit" name="export" value="csv" class="btn btn-success w-100">
                            Export CSV
                        </button>

                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Location</th>
                            <th>Revenue</th>
                            <th>Bookings</th>
                            <th>Rating</th>
                            <th>Amenities</th>
                            <th>Image</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($properties)): ?>
                            <tr>
                                <td colspan="8">No properties found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($properties as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['property_id']) ?></td>
                                    <td><?= htmlspecialchars($p['title']) ?></td>
                                    <td><?= htmlspecialchars($p['location']) ?></td>
                                    <td>$<?= number_format($p['total_revenue'], 2) ?></td>
                                    <td><?= (int)$p['total_bookings'] ?></td>
                                    <td><?= number_format($p['avg_rating'] ?? 0, 2) ?></td>
                                    <td><?= $p['amenity_count'] ?? 0 ?></td>
                                    <td>
                                        <!-- display img, open when clicked -->
                                        <?php if (!empty($p['img_path']) && $p['img_path'] !== 'No image.'): ?>
                                            <a href="<?= htmlspecialchars($p['img_path']) ?>" target="_blank" style="display:inline-block; max-width:80px;">
                                                <img src="<?= htmlspecialchars($p['img_path']) ?>" alt="Property Image" class="img-fluid rounded" style="max-width: 80px; cursor: pointer;">
                                            </a>
                                        <?php else: ?>
                                            No image.
                                        <?php endif; ?>
                                    </td>

                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer bg-body-secondary py-3 mt-auto">
        <div class="container text-center">
            <small>&copy; <?= date('Y') ?> ShortStay. Created by Aldrin Filbert Maano.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>