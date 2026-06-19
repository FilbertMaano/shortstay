<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'host') {
    header('Location: login.php');
    exit;
}

$host_id = $_SESSION['user_id'];

$property_filter = $_GET['property_id'] ?? 'all';
$payment_filter = $_GET['payment_method'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';
$sort_by = $_GET['sort_by'] ?? 'booking_id';
$order = $_GET['order'] ?? 'desc';

$allowed_sort = ['booking_id', 'property_title', 'guest_name', 'check_in_date', 'check_out_date', 'number_of_guest', 'total_price', 'payment_method', 'status'];
$allowed_payment = ['Credit Card', 'PayPal', 'Mobile Pay'];
$allowed_order = ['asc', 'desc'];

$sort_by = in_array($sort_by, $allowed_sort) ? $sort_by : 'booking_id';
$order = in_array($order, $allowed_order) ? $order : 'desc';
$payment_filter = in_array($payment_filter, $allowed_payment) ? $payment_filter : 'all';

// get all properties of the host
$properties = [];
try {
    $stmt = $pdo->prepare("SELECT property_id, title FROM property WHERE host_id = ? ORDER BY title");
    $stmt->execute([$host_id]);
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Unable to load propeties.";
}

// get all the booking, depending on the host
$sql = "
    SELECT 
        b.booking_id,
        p.title AS property_title,
        CONCAT(g.first_name, ' ', g.last_name) AS guest_name,
        b.check_in_date,
        b.check_out_date,
        b.number_of_guest,
        b.total_price,
        pm.payment_method AS payment_method,
        CASE 
            WHEN b.check_in_date > CURDATE() THEN 'Upcoming'
            WHEN b.check_in_date <= CURDATE() AND b.check_out_date >= CURDATE() THEN 'Current'
            ELSE 'Past'
        END AS status
    FROM booking b
    JOIN property p ON b.property_id = p.property_id
    JOIN guest g ON b.guest_id = g.guest_id
    LEFT JOIN payment pm ON b.booking_id = pm.booking_id
    WHERE p.host_id = ?
";

$params = [$host_id];

// add filters
if ($property_filter !== 'all') {
    $sql .= " AND p.property_id = ?";
    $params[] = $property_filter;
}
if ($payment_filter !== 'all') {
    $sql .= " AND pm.payment_method = ?";
    $params[] = $payment_filter;
}
if ($status_filter !== 'all') {
    $sql .= " AND 
    (CASE 
        WHEN b.check_in_date > CURDATE() THEN 'Upcoming'
        WHEN b.check_in_date <= CURDATE() AND b.check_out_date >= CURDATE() THEN 'Current'
        ELSE 'Past'
     END) = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY $sort_by $order";

// get all the bookings of the host
// follows all filters
$bookings = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Unable to load bookings.";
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
            <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="host.php">Properties</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="host_bookings.php">Bookings</a>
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
        <h2>My Bookings</h2>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php else: ?>
            <form method="get" class="mb-3">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="property_id" class="form-label">Property</label>
                        <select id="property_id" name="property_id" class="form-select">
                            <option value="all" <?= $property_filter === 'all' ? 'selected' : '' ?>>All Properties</option>
                            <?php foreach ($properties as $prop): ?>
                                <option value="<?= $prop['property_id'] ?>" <?= $property_filter == $prop['property_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($prop['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="payment_method" class="form-label">Payment Mode</label>
                        <select id="payment_method" name="payment_method" class="form-select">
                            <option value="all" <?= $payment_filter === 'all' ? 'selected' : '' ?>>All</option>
                            <option value="Credit Card" <?= $payment_filter === 'Credit Card' ? 'selected' : '' ?>>Credit Card</option>
                            <option value="PayPal" <?= $payment_filter === 'PayPal' ? 'selected' : '' ?>>PayPal</option>
                            <option value="Mobile Pay" <?= $payment_filter === 'Mobile Pay' ? 'selected' : '' ?>>Mobile Pay</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label">Booking Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All</option>
                            <option value="Upcoming" <?= $status_filter === 'Upcoming' ? 'selected' : '' ?>>Upcoming</option>
                            <option value="Current" <?= $status_filter === 'Current' ? 'selected' : '' ?>>Current</option>
                            <option value="Past" <?= $status_filter === 'Past' ? 'selected' : '' ?>>Past</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="sort_by" class="form-label">Sort by</label>
                        <select id="sort_by" name="sort_by" class="form-select">
                            <option value="booking_id" <?= $sort_by === 'booking_id' ? 'selected' : '' ?>>Booking ID</option>
                            <option value="property_title" <?= $sort_by === 'property_title' ? 'selected' : '' ?>>Property</option>
                            <option value="guest_name" <?= $sort_by === 'guest_name' ? 'selected' : '' ?>>Guest</option>
                            <option value="check_in_date" <?= $sort_by === 'check_in_date' ? 'selected' : '' ?>>Check-in</option>
                            <option value="check_out_date" <?= $sort_by === 'check_out_date' ? 'selected' : '' ?>>Check-out</option>
                            <option value="number_of_guest" <?= $sort_by === 'number_of_guest' ? 'selected' : '' ?>>Guests</option>
                            <option value="total_price" <?= $sort_by === 'total_price' ? 'selected' : '' ?>>Price</option>
                            <option value="payment_method" <?= $sort_by === 'payment_method' ? 'selected' : '' ?>>Payment</option>
                            <option value="status" <?= $sort_by === 'status' ? 'selected' : '' ?>>Status</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="order" class="form-label">Order</label>
                        <select id="order" name="order" class="form-select">
                            <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>Ascending</option>
                            <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>Descending</option>
                        </select>
                    </div>
                    <div class="col-md-1 align-self-end">
                        <button type="submit" class="btn btn-outline-primary w-100">Apply</button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Booking ID</th>
                            <th>Property</th>
                            <th>Guest Name</th>
                            <th>Check-in</th>
                            <th>Check-out</th>
                            <th>Guests</th>
                            <th>Total Price</th>
                            <th>Payment Mode</th>
                            <th>Booking Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bookings)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted">No bookings found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bookings as $b): ?>
                                <tr>
                                    <td><strong>#<?= $b['booking_id'] ?></strong></td>
                                    <td><?= htmlspecialchars($b['property_title']) ?></td>
                                    <td><?= htmlspecialchars($b['guest_name']) ?></td>
                                    <td><?= date('M j, Y', strtotime($b['check_in_date'])) ?></td>
                                    <td><?= date('M j, Y', strtotime($b['check_out_date'])) ?></td>
                                    <td><span class="badge bg-light text-dark"><?= $b['number_of_guest'] ?></span></td>
                                    <td><strong>$<?= number_format($b['total_price'], 2) ?></strong></td>
                                    <?php
                                    // change color depening on payment_method
                                    if ($b['payment_method'] === 'Credit Card') {
                                        $payment_color = 'info';
                                    } elseif ($b['payment_method'] === 'PayPal') {
                                        $payment_color = 'warning';
                                    } else {
                                        $payment_color  = 'success';
                                    }

                                    // change color depening on status
                                    if ($b['status'] === 'Upcoming') {
                                        $status_color = 'primary';
                                    } elseif ($b['status'] === 'Current') {
                                        $status_color = 'success';
                                    } else {
                                        $status_color = 'secondary';
                                    }
                                    ?>
                                    <td>
                                        <span class="badge bg-<?= htmlspecialchars($payment_color) ?>">
                                            <?= htmlspecialchars($b['payment_method']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= htmlspecialchars($status_color) ?>">
                                            <?= htmlspecialchars($b['status']) ?>
                                        </span>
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