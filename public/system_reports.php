<?php
/**
 * System Reports & Analytics
 * Admin dashboard for clinic statistics and reporting
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();

if (!$auth->isSessionValid()) {
    header('Location: login.php');
    exit;
}

if (!$auth->hasRole(['admin'])) {
    http_response_code(403);
    die('Access Denied');
}

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();

// Get date range for reports
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Revenue statistics
$revenue = $db->query("
    SELECT 
        SUM(cost) as total_revenue,
        COUNT(*) as total_treatments,
        AVG(cost) as avg_cost
    FROM treatments
    WHERE treatment_date BETWEEN ? AND ?
", [$start_date, $end_date])->fetch_assoc();

// Appointment statistics
$appointments = $db->query("
    SELECT 
        status,
        COUNT(*) as count
    FROM appointments
    WHERE appointment_date BETWEEN ? AND ?
    GROUP BY status
", [$start_date, $end_date])->get_result();

// Most active vets
$top_vets = $db->query("
    SELECT 
        v.vet_id,
        v.first_name,
        v.last_name,
        COUNT(a.appointment_id) as appointment_count,
        COUNT(t.treatment_id) as treatment_count
    FROM veterinarians v
    LEFT JOIN appointments a ON v.vet_id = a.vet_id AND a.appointment_date BETWEEN ? AND ?
    LEFT JOIN treatments t ON v.vet_id = t.vet_id AND t.treatment_date BETWEEN ? AND ?
    WHERE v.is_active = TRUE
    GROUP BY v.vet_id
    ORDER BY appointment_count DESC
    LIMIT 10
", [$start_date, $end_date, $start_date, $end_date])->get_result();

// Treatment statistics
$treatments_by_type = $db->query("
    SELECT 
        treatment_type,
        COUNT(*) as count,
        SUM(cost) as total_cost,
        AVG(cost) as avg_cost
    FROM treatments
    WHERE treatment_date BETWEEN ? AND ?
    GROUP BY treatment_type
    ORDER BY count DESC
", [$start_date, $end_date])->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reports - <?php echo APP_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #2c3e50;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .nav-brand {
            font-size: 24px;
            font-weight: 700;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }

        .logout-btn:hover {
            background: white;
            color: #667eea;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
        }

        .filter-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #7f8c8d;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #ecf0f1;
            border-radius: 6px;
            font-size: 14px;
        }

        .filter-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .filter-btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            border-left: 5px solid #667eea;
        }

        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
            font-weight: 600;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
        }

        .content-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 700;
            color: #2c3e50;
            border-bottom: 2px solid #ecf0f1;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">System Reports & Analytics</div>
        <div class="nav-user">
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">System Reports & Analytics</h1>
        </div>

        <div class="filter-section">
            <form method="GET" style="display: flex; gap: 20px; align-items: flex-end; width: 100%;">
                <div class="filter-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="filter-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <button type="submit" class="filter-btn">Apply Filter</button>
            </form>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">$<?php echo number_format($revenue['total_revenue'] ?? 0, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Treatments</div>
                <div class="stat-value"><?php echo $revenue['total_treatments'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Average Treatment Cost</div>
                <div class="stat-value">$<?php echo number_format($revenue['avg_cost'] ?? 0, 2); ?></div>
            </div>
        </div>

        <div class="content-section">
            <h2 class="section-title">Top Performing Veterinarians</h2>
            <?php if ($top_vets->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Veterinarian</th>
                            <th>Appointments</th>
                            <th>Treatments</th>
                            <th>Total Patients</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($vet = $top_vets->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($vet['first_name'] . ' ' . $vet['last_name']); ?></td>
                                <td><?php echo $vet['appointment_count']; ?></td>
                                <td><?php echo $vet['treatment_count']; ?></td>
                                <td><?php echo ($vet['appointment_count'] + $vet['treatment_count']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No data available for the selected period.</div>
            <?php endif; ?>
        </div>

        <div class="content-section">
            <h2 class="section-title">Treatment Types & Revenue</h2>
            <?php if ($treatments_by_type->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Treatment Type</th>
                            <th>Count</th>
                            <th>Total Cost</th>
                            <th>Average Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($treatment = $treatments_by_type->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($treatment['treatment_type']); ?></td>
                                <td><?php echo $treatment['count']; ?></td>
                                <td><?php echo '$' . number_format($treatment['total_cost'], 2); ?></td>
                                <td><?php echo '$' . number_format($treatment['avg_cost'], 2); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No treatment data available for the selected period.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
