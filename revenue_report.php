<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get monthly revenue
try {
    // call stored procedure for monthly revenue
    $stmt = $pdo->query("Call sp_monthly_revenue()");
    $monthly_revenue_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $months = array_column($monthly_revenue_data, 'year_month');
    $revenues = array_map(fn($d) => (float)$d['total_revenue'], $monthly_revenue_data);
} catch (PDOException $e) {
    $error = "Unable to get monthly revenue data.";
}

// export to csv 
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $folder = __DIR__ . '/reports';
    $filename = 'revenue_report_' . date('Y-m-d_H-i-s') . '.csv';
    $filepath = $folder . '/' . $filename;

    try {
        $file = fopen($filepath, 'w');
        fputcsv($file, ['Month', 'Total Revenue']);

        foreach ($monthly_revenue_data as $row) {
            fputcsv($file, [
                $row['year_month'],
                number_format($row['total_revenue'], 2)
            ]);
        }

        fclose($file);
        $export_success = "Successfully saved CSV as $filename";
    } catch (Exception $e) {
        $export_error = "Error exporting to CSV.";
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                        <a class="nav-link" href="host_report.php">Hosts</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="revenue_report.php">Revenue</a>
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

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Revenue Dashboard</h2>
                <form method="get" class="d-inline">
                    <button type="submit" name="export" value="csv" class="btn btn-success">
                        Export CSV
                    </button>
                </form>
            </div>

            <!-- monthly revenue chart -->
            <div class="chart-container">
                <h4 class="mb-3">Total Monthly Revenue (Last 12 Months)</h4>
                <canvas id="lineRevenueChart"></canvas>
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer bg-body-secondary py-3 mt-auto">
        <div class="container text-center">
            <small>&copy; <?= date('Y') ?> ShortStay. Created by Aldrin Filbert Maano.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // line chart for monthly revenue
        const lineCtx = document.getElementById("lineRevenueChart").getContext("2d");
        new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($months) ?>,
                datasets: [{
                    label: 'Total Revenue ($)',
                    data: <?= json_encode($revenues) ?>,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: $' + context.parsed.y.toLocaleString('en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Revenue ($)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Month'
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>