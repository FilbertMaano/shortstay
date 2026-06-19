<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'guest') {
    header('Location: login.php');
    exit;
}

$search = $_GET['search'] ?? '';
$check_in_filter = $_GET['check_in'] ?? '';
$check_out_filter = $_GET['check_out'] ?? '';
$guests_filter = $_GET['maximum_number_of_guest'] ?? '';
$beds_filter = $_GET['number_of_bedroom'] ?? '';
$baths_filter = $_GET['number_of_bathroom'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'avg_rating';
$order = $_GET['order'] ?? 'desc';

$allowed_sort = ['avg_rating', 'price_per_night', 'title'];
$allowed_order = ['asc', 'desc'];
$sort_by = in_array($sort_by, $allowed_sort) ? $sort_by : 'avg_rating';
$order = in_array($order, $allowed_order) ? $order : 'desc';

// select all the properties
$sql = "
    SELECT
        p.property_id,
        p.title,
        p.location,
        p.price_per_night,
        p.number_of_bedroom,
        p.number_of_bathroom,
        p.maximum_number_of_guest,
        COALESCE(AVG(r.rating), 0) AS avg_rating,
        CONCAT('images/properties/', p.property_id, '.png') AS image_url
    FROM property p
    LEFT JOIN review r ON p.property_id = r.property_id
    WHERE 1=1
";
$params = [];

// add filters
if ($search !== '') {
    if ($search !== '') {
        // use fulltext index
        $sql .= " AND MATCH(p.title, p.location) AGAINST(? IN BOOLEAN MODE)";
        $params[] = $search . '*';
    }
}
if ($check_in_filter !== '' && $check_out_filter !== '') {
    // check if dates are available
    $sql .= " AND p.property_id NOT IN (
        SELECT b.property_id
        FROM booking b
        WHERE b.check_in_date < ? AND b.check_out_date > ?
    )";
    $params[] = $check_out_filter;
    $params[] = $check_in_filter;
}
if ($guests_filter !== '') {
    $sql .= " AND p.maximum_number_of_guest >= ?";
    $params[] = $guests_filter;
}
if ($beds_filter !== '') {
    $sql .= " AND p.number_of_bedroom >= ?";
    $params[] = $beds_filter;
}
if ($baths_filter !== '') {
    $sql .= " AND p.number_of_bathroom >= ?";
    $params[] = $baths_filter;
}
if ($min_price !== '') {
    $sql .= " AND p.price_per_night >= ?";
    $params[] = $min_price;
}
if ($max_price !== '') {
    $sql .= " AND p.price_per_night <= ?";
    $params[] = $max_price;
}

$sql .= " GROUP BY p.property_id";
$sql .= " ORDER BY $sort_by $order";

// get all the properties
// follows the filters
$properties = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Unable to load properties.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="shortcut icon" href="images/logo.png">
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
                        <a class="nav-link active" aria-current="page" href="guest.php">Properties</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="guest_bookings.php">Bookings</a>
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
        <h2 class="mb-4">Find Your Stay</h2>

        <form method="get" class="mb-4">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Check-in</label>
                    <input type="date" name="check_in" class="form-control" value="<?= $check_in_filter ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Check-out</label>
                    <input type="date" name="check_out" class="form-control" value="<?= $check_out_filter ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">Guests</label>
                    <input type="number" name="maximum_number_of_guest" class="form-control" min="1" placeholder="1" value="<?= $guests_filter ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">Beds</label>
                    <select name="number_of_bedroom" class="form-select">
                        <option value="">Any</option>
                        <option value="1" <?= $beds_filter === '1' ? 'selected' : '' ?>>1+</option>
                        <option value="2" <?= $beds_filter === '2' ? 'selected' : '' ?>>2+</option>
                        <option value="3" <?= $beds_filter === '3' ? 'selected' : '' ?>>3+</option>
                        <option value="4" <?= $beds_filter === '4' ? 'selected' : '' ?>>4+</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label">Baths</label>
                    <select name="number_of_bathroom" class="form-select">
                        <option value="">Any</option>
                        <option value="1" <?= $baths_filter === '1' ? 'selected' : '' ?>>1+</option>
                        <option value="2" <?= $baths_filter === '2' ? 'selected' : '' ?>>2+</option>
                        <option value="3" <?= $baths_filter === '3' ? 'selected' : '' ?>>3+</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label">Min $</label>
                    <input type="number" name="min_price" class="form-control" min="0" value="<?= $min_price ?>">
                </div>
                <div class="col-md-1">
                    <label class="form-label">Max $</label>
                    <input type="number" name="max_price" class="form-control" min="0" value="<?= $max_price ?>">
                </div>
                <div class="col-md-1 align-self-end">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
                <div class="col-md-1 align-self-end">
                    <a href="guest.php" class="btn btn-outline-secondary w-100">Clear</a>
                </div>
            </div>
        </form>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="text-muted mb-0"><?= count($properties) ?> properties found</p>
            <form method="get" class="d-inline">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <input type="hidden" name="check_in" value="<?= $check_in_filter ?>">
                <input type="hidden" name="check_out" value="<?= $check_out_filter ?>">
                <input type="hidden" name="maximum_number_of_guest" value="<?= $guests_filter ?>">
                <input type="hidden" name="number_of_bedroom" value="<?= $beds_filter ?>">
                <input type="hidden" name="number_of_bathroom" value="<?= $baths_filter ?>">
                <input type="hidden" name="min_price" value="<?= $min_price ?>">
                <input type="hidden" name="max_price" value="<?= $max_price ?>">
                <select name="sort_by" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()">
                    <option value="avg_rating" <?= $sort_by === 'avg_rating' ? 'selected' : '' ?>>Rating</option>
                    <option value="price_per_night" <?= $sort_by === 'price_per_night' ? 'selected' : '' ?>>Price</option>
                    <option value="title" <?= $sort_by === 'title' ? 'selected' : '' ?>>Name</option>
                </select>
                <select name="order" class="form-select form-select-sm d-inline w-auto" onchange="this.form.submit()">
                    <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>High to Low</option>
                    <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>Low to High</option>
                </select>
            </form>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif (empty($properties)): ?>
            <div class="text-center py-5">
                <p class="text-muted">No properties match your search.</p>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-5 g-4 mb-3">
                <?php foreach ($properties as $p): ?>
                    <div class="col">
                        <a href="property_details.php?id=<?= $p['property_id'] ?>" class="text-decoration-none">
                            <div class="card property-card h-100 shadow-sm border-0">
                                <img src="<?= file_exists($p['image_url']) ? $p['image_url'] : 'images/properties/0.png' ?>"
                                    class="card-img-top property-cover-img"
                                    alt="<?= htmlspecialchars($p['title']) ?>">
                                <div class="card-body d-flex flex-column">
                                    <h6 class="card-title text-dark mb-1"><?= htmlspecialchars($p['title']) ?></h6>
                                    <p class="text-muted small mb-2"><?= htmlspecialchars($p['location']) ?></p>
                                    <div class="d-flex gap-3 text-muted small mb-2">
                                        <span class="amenity-item"><?= $p['number_of_bedroom'] ?> bed</span>
                                        <span class="amenity-item"><?= $p['number_of_bathroom'] ?> bath</span>
                                        <span class="amenity-item"><?= $p['maximum_number_of_guest'] ?> guests</span>
                                    </div>
                                    <div class="mt-auto">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-dark">$<?= number_format($p['price_per_night']) ?><small class="text-muted">/night</small></span>
                                            <span class="text-dark">
                                                <i class="bi bi-star-fill star"></i>
                                                <?= number_format($p['avg_rating'], 1) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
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