<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'guest') {
    header('Location: login.php');
    exit;
}

$guest_id = $_SESSION['user_id'];
$property_id = intval($_GET['id'] ?? 0);
if ($property_id <= 0) {
    header('Location: guest.php');
    exit;
}

$error = '';
$success = '';

// handles booking request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_property'])) {
    $check_in_date = $_POST['check_in_date'] ?? '';
    $check_out_date = $_POST['check_out_date'] ?? '';
    $number_of_guest = intval($_POST['number_of_guest'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? '';
    if (!$check_in_date || !$check_out_date || $number_of_guest < 1 || !$payment_method) {
        $booking_error = "Please fill all booking fields.";
    } elseif ($check_in_date >= $check_out_date) {
        $booking_error = "Check-out must be after check-in.";
    } elseif ($number_of_guest > 0) {
        try {
            // start of a transaction
            $pdo->beginTransaction();

            // checks if there is overlap with bookings
            $sql = "
                SELECT 1
                FROM booking b
                WHERE b.property_id = ?
                  AND b.check_in_date <= ?
                  AND b.check_out_date >= ?
                LIMIT 1
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $property_id,
                $check_out_date,
                $check_in_date
            ]);

            if ($stmt->fetchColumn()) {
                $booking_error = "Selected dates are already booked.";
                throw new Exception("Selected dates are already booked.");
            }

            // get price
            $stmt = $pdo->prepare("SELECT price_per_night FROM property WHERE property_id = ?");
            $stmt->execute([$property_id]);
            $price_per_night = $stmt->fetchColumn();

            // calculate total price
            $nights = (strtotime($check_out_date) - strtotime($check_in_date)) / 86400;
            $total_price = $price_per_night * $nights;

            // insert booking
            $stmt = $pdo->prepare("
                INSERT INTO booking 
                (property_id, guest_id, check_in_date, check_out_date, number_of_guest, total_price)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$property_id, $guest_id, $check_in_date, $check_out_date, $number_of_guest, $total_price]);
            $booking_id = $pdo->lastInsertId();

            // insert payment 
            $stmt = $pdo->prepare("
                INSERT INTO payment (booking_id, payment_method, amount)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$booking_id, $payment_method, $total_price]);
            // commit
            $pdo->commit();
            $booking_success = "Booking confirmed! Total: $$total_price (Paid via $payment_method)";
        } catch (Exception $e) {
            // if there's an error rollback
            $pdo->rollBack();
            if (!$booking_error) $booking_error = "Booking failed. Try again.";
        }
    }
}
// handles submitting a review
else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $rating = intval($_POST['rating']);
    $comment = sanitize_input($_POST['comment'] ?? '');

    try {
        // insert the review
        $stmt = $pdo->prepare("
                        INSERT INTO review 
                        (property_id, guest_id, rating, comment, date)
                        VALUES (?, ?, ?, ?, CURDATE())
                    ");
        $stmt->execute([
            $property_id,
            $guest_id,
            $rating,
            $comment
        ]);
    } catch (Exception $e) {
        $review_error = "Unable to add review.";
    }
}

try {
    // get the proeprty details
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            COALESCE(AVG(r.rating), 0) AS avg_rating,
            COUNT(r.review_id) AS review_count
        FROM property p
        LEFT JOIN review r ON p.property_id = r.property_id
        WHERE p.property_id = ?
        GROUP BY p.property_id
    ");
    $stmt->execute([$property_id]);
    $property = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$property) {
        $error = "Property not found.";
    } else {
        // get img
        $image_url = "images/properties/{$property_id}.png";
        if (!file_exists($image_url)) {
            $image_url = 'images/properties/0.png';
        }

        // get the amenities and rules
        $amenities = $rules = [];
        if (file_exists($json_path)) {
            $data = json_decode(file_get_contents($json_path), true) ?: [];
            if (isset($data[$property_id])) {
                $amenities = $data[$property_id]['amenities'] ?? [];
                $rules = $data[$property_id]['rules'] ?? [];
            }
        }

        // get the reviews
        $stmt = $pdo->prepare("
            SELECT r.rating, r.comment, r.date, g.first_name, g.last_name
            FROM review r
            JOIN guest g ON r.guest_id = g.guest_id
            WHERE r.property_id = ?
            ORDER BY r.date DESC
        ");
        $stmt->execute([$property_id]);
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // get the host details
        $stmt = $pdo->prepare("
            SELECT 
                h.first_name,
                h.last_name,
                h.email,
                h.phone_number,
                COALESCE(AVG(r.rating), 0) AS host_avg_rating,
                COUNT(r.review_id) AS host_review_count
            FROM host h
            JOIN property p ON h.host_id = p.host_id
            LEFT JOIN review r ON p.property_id = r.property_id
            WHERE p.property_id = ?
            GROUP BY h.host_id
        ");
        $stmt->execute([$property_id]);
        $host = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $error = "Failed to load property.";
}

// get the booked dates
$booked = [];
try {
    $stmt = $pdo->prepare("
        SELECT check_in_date, check_out_date
        FROM booking
        WHERE property_id = ?
    ");
    $stmt->execute([$property_id]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $in  = $row['check_in_date'];
        $out = $row['check_out_date'];

        // create a period from checkin to checkout
        $period = new DatePeriod(
            new DateTime($in),
            new DateInterval('P1D'),
            (new DateTime($out))->modify('+1 day')   // include checkout day
        );

        // loop through the period and add then to booked
        foreach ($period as $date) {
            $ymd = $date->format('Y-m-d');
            $booked[$ymd] = true;
        }
    }
} catch (Exception $e) {
    $error = "Unable to check booking";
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
    <style>

    </style>
</head>

<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-md bg-body-secondary sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <img src="images/logo.png" alt="Logo" width="30" height="24" class="me-2">
                ShortStay
            </a>
            <div class="collapse navbar-collapse justify-content-center">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="guest.php">Properties</a></li>
                    <li class="nav-item"><a class="nav-link" href="guest_bookings.php">Bookings</a></li>
                    <li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
                </ul>
                <a href="logout.php" class="btn btn-outline-primary ms-auto">Logout</a>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <a href="guest.php" class="btn btn-primary">Back</a>
        <?php elseif ($property): ?>
            <div class="row g-4">
                <!-- Left: Details -->
                <div class="col-lg-8">
                    <img src="<?= $image_url ?>" class="img-fluid property-img mb-4" alt="<?= htmlspecialchars($property['title']) ?>">

                    <h1 class="h3 mb-2"><?= htmlspecialchars($property['title']) ?></h1>
                    <p class="text-muted mb-3">
                        <i class="bi bi-geo-alt-fill"></i> <?= htmlspecialchars($property['location']) ?>
                    </p>

                    <div class="d-flex gap-4 mb-4 text-muted">
                        <span><strong><?= $property['number_of_bedroom'] ?></strong> bedroom<?= $property['number_of_bedroom'] > 1 ? 's' : '' ?></span>
                        <span><strong><?= $property['number_of_bathroom'] ?></strong> bathroom<?= $property['number_of_bathroom'] > 1 ? 's' : '' ?></span>
                        <span><strong><?= $property['maximum_number_of_guest'] ?></strong> guest<?= $property['maximum_number_of_guest'] > 1 ? 's' : '' ?></span>
                    </div>

                    <?php if ($amenities): ?>
                        <h5 class="mb-3">Amenities</h5>
                        <div class="row g-3 mb-4">
                            <?php foreach ($amenities as $a): ?>
                                <div class="col-6 col-md-4">
                                    <div class="amenity-item">• <?= htmlspecialchars(trim($a)) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($rules): ?>
                        <h5 class="mb-3">House Rules</h5>
                        <ul class="mb-4">
                            <?php foreach ($rules as $r): ?>
                                <li><?= htmlspecialchars(trim($r)) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <!-- host contact -->
                    <div class="card mb-3 border-0 shadow-sm">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-person-circle text-primary fs-5 me-2"></i>
                                    <div>
                                        <div class="fw-semibold small">
                                            <?= htmlspecialchars($host['first_name'] . ' ' . $host['last_name']) ?>
                                        </div>
                                        <div class="text-muted" style="font-size: 0.75rem;">Host</div>
                                    </div>
                                </div>
                                <div class="text-end small">
                                    <i class="bi bi-star-fill text-warning"></i>
                                    <strong><?= number_format($host['host_avg_rating'], 1) ?></strong>
                                    <span class="text-muted">(<?= $host['host_review_count'] ?>)</span>
                                </div>
                            </div>
                            <hr class="my-2">
                            <div class="small text-muted">
                                <div class="d-flex align-items-center mb-1">
                                    <i class="bi bi-envelope-fill text-primary me-2"></i>
                                    <a href="mailto:<?= htmlspecialchars($host['email']) ?>" class="text-decoration-none text-muted">
                                        <?= htmlspecialchars($host['email']) ?>
                                    </a>
                                </div>
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-telephone-fill text-success me-2"></i>
                                    <a href="tel:<?= htmlspecialchars($host['phone_number']) ?>" class="text-decoration-none text-muted">
                                        <?= htmlspecialchars($host['phone_number']) ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Booking and Availability -->
                <div class="col-lg-4">
                    <!-- booking form -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <?php if ($booking_success): ?>
                                <div class="alert alert-success"><?= $booking_success ?></div>
                            <?php elseif ($booking_error) : ?>
                                <div class="alert alert-danger"><?= $booking_error ?></div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="mb-0">$<?= number_format($property['price_per_night'], 2) ?> <small class="text-muted">/ night</small></h4>
                                <div>
                                    <i class="bi bi-star-fill star"></i>
                                    <strong><?= number_format($property['avg_rating'], 1) ?></strong>
                                </div>
                            </div>

                            <form method="post">
                                <input type="hidden" name="book_property" value="1">
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label small">Check‑in</label>
                                        <input type="date" name="check_in_date" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small">Check‑out</label>
                                        <input type="date" name="check_out_date" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small">Guests</label>
                                        <input type="number" name="number_of_guest" class="form-control form-control-sm"
                                            min="1" max="<?= $property['maximum_number_of_guest'] ?>" value="1" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small">Payment Method</label>
                                        <select name="payment_method" class="form-select form-select-sm" required>
                                            <option value="">Select</option>
                                            <option value="Credit Card">Credit Card</option>
                                            <option value="PayPal">PayPal</option>
                                            <option value="Mobile Pay">Mobile Pay</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Book & Pay Now</button>
                                <p class="small text-center text-muted mt-2 mb-0">Instant confirmation</p>
                            </form>
                        </div>
                    </div>
                    <!-- availability -->
                    <div class="row mt-3">
                        <div class="col-12">
                            <h4 class="mb-4">Availability Calendar</h4>
                            <!-- availability for this month -->
                            <div class="row justify-content-center mb-4">
                                <?php
                                $now = new DateTime();
                                $year = (int)$now->format('Y');
                                $month = (int)$now->format('m');
                                echo render_calendar($year, $month, $booked);
                                ?>
                            </div>
                            <!-- availability for next month -->
                            <div class="row justify-content-center">
                                <?php
                                $next = (new DateTime())->modify('+1 month');
                                $year = (int)$next->format('Y');
                                $month = (int)$next->format('m');
                                echo render_calendar($year, $month, $booked);
                                ?>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        <?php endif; ?>
        <!-- reviews -->
        <div class="mt-2">
            <h5 class="mb-1">Guest Reviews <span class="text-muted">(<?= $property['review_count'] ?>)</span></h5>
            <?php if ($reviews): ?>
                <?php foreach ($reviews as $r): ?>
                    <div class="review-card mb-2">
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
                <p class="text-muted">No reviews yet. Be the first!</p>
            <?php endif; ?>

            <!-- add review -->
            <h5 class="mt-4 mb-3">Add Your Review</h5>
            <?php if ($review_error): ?>
                <div class="alert alert-danger"><?= $review_error ?></div>
            <?php endif; ?>
            <form method="post" class="mb-4">
                <input type="hidden" name="submit_review" value="1">
                <div class="mb-3">
                    <label class="form-label">Rating</label>
                    <select name="rating" class="form-select" required>
                        <option value="">Select rating</option>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>"><?= $i ?> Star<?= $i > 1 ? 's' : '' ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Your Review</label>
                    <textarea name="comment" class="form-control" rows="4" required placeholder="Share your experience..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Submit Review</button>
            </form>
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