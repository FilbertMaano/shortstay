<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// filters
$valid_sort = ['host_id', 'host_name', 'total_properties', 'total_bookings', 'total_revenue', 'avg_rating'];
$sort_by = sanitize_input($_GET['sort_by'] ?? 'host_id');
$sort_by = in_array($sort_by, $valid_sort) ? $sort_by : 'host_id';
$order_by = sanitize_input($_GET['order_by'] ?? 'asc');
$order_by = in_array($order_by, ['asc', 'desc']) ? $order_by : 'asc';

try {
    // call the stored procedure for host report
    $stmt = $pdo->prepare("CALL sp_host_report(?, ?)");
    $stmt->execute([$sort_by, $order_by]);
    $hosts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Unable to load hosts.";
}

// save to csv
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $folder = __DIR__ . '/reports';
    if (!is_dir($folder)) mkdir($folder, 0777, true);

    $filename = 'hosts_report_' . date('Y-m-d_H-i-s') . '.csv';
    $filepath = $folder . '/' . $filename;

    try {
        $file = fopen($filepath, 'w');
        fputcsv($file, ['Host ID', 'Host Name', 'Properties', 'Bookings', 'Revenue', 'Avg Rating']);

        foreach ($hosts as $h) {
            fputcsv($file, [
                $h['host_id'],
                $h['host_name'],
                (int)$h['total_properties'],
                (int)$h['total_bookings'],
                number_format($h['total_revenue'], 2),
                number_format($h['avg_rating'] ?? 0, 2)
            ]);
        }

        fclose($file);
        $export_success = "CSV saved as $filename";
    } catch (Exception $e) {
        $export_error = "Error exporting CSV.";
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
                        <a class="nav-link" href="admin.php">Properties</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="host_report.php">Hosts</a>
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
        <h2>Hosts Performance Report</h2>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (isset($export_success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($export_success) ?></div>
        <?php elseif (isset($export_error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($export_error) ?></div>
        <?php endif; ?>

        <form method="get" class="mb-3">
            <div class="row g-3">
                <div class="col-md-2">
                    <label for="sort_by" class="form-label">Sort by</label>
                    <select id="sort_by" name="sort_by" class="form-select">
                        <option value="host_id" <?= $sort_by === 'host_id' ? 'selected' : '' ?>>Host ID</option>
                        <option value="host_name" <?= $sort_by === 'host_name' ? 'selected' : '' ?>>Host Name</option>
                        <option value="total_properties" <?= $sort_by === 'total_properties' ? 'selected' : '' ?>>Properties</option>
                        <option value="total_bookings" <?= $sort_by === 'total_bookings' ? 'selected' : '' ?>>Bookings</option>
                        <option value="total_revenue" <?= $sort_by === 'total_revenue' ? 'selected' : '' ?>>Revenue</option>
                        <option value="avg_rating" <?= $sort_by === 'avg_rating' ? 'selected' : '' ?>>Rating</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="order_by" class="form-label">Order</label>
                    <select id="order_by" name="order_by" class="form-select">
                        <option value="asc" <?= $order_by === 'asc' ? 'selected' : '' ?>>Ascending</option>
                        <option value="desc" <?= $order_by === 'desc' ? 'selected' : '' ?>>Descending</option>
                    </select>
                </div>
                <div class="col-md-2 align-self-end">
                    <button type="submit" class="btn btn-outline-primary w-100">Sort</button>
                </div>
                <div class="col-md-2 align-self-end">
                    <button type="submit" name="export" value="csv" class="btn btn-success w-100">Export CSV</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Total Properties</th>
                        <th>Total Bookings</th>
                        <th>Total Revenue</th>
                        <th>Average Rating</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($hosts)): ?>
                        <tr>
                            <td colspan="6">No host data found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($hosts as $h): ?>
                            <tr>
                                <td><?= htmlspecialchars($h['host_id']) ?></td>
                                <td><?= htmlspecialchars($h['host_name']) ?></td>
                                <td><?= (int)$h['total_properties'] ?></td>
                                <td><?= (int)$h['total_bookings'] ?></td>
                                <td>$<?= number_format($h['total_revenue'], 2) ?></td>
                                <td><?= number_format($h['avg_rating'] ?? 0, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer class="footer bg-body-secondary py-3 mt-auto">
        <div class="container text-center">
            <small>&copy; <?= date('Y') ?> ShortStay. Created by Aldrin Filbert Maano.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>