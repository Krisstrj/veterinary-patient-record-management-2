<?php
/**
 * Veterinarian Patient Record View
 * Complete animal medical history and clinical details
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Permission.php';

$auth = new Auth();

if (!$auth->isSessionValid()) {
    header('Location: login.php');
    exit;
}

if (!$auth->hasRole(['veterinarian', 'admin'])) {
    http_response_code(403);
    die('Access Denied');
}

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();

if (!isset($_GET['animal_id']) || !is_numeric($_GET['animal_id'])) {
    die('Invalid animal ID');
}

$animal_id = intval($_GET['animal_id']);

// Get animal details with owner information
$animal = $db->query("
    SELECT a.*, o.first_name as owner_first, o.last_name as owner_last, o.email as owner_email, o.phone as owner_phone, o.address
    FROM animals a
    JOIN owners o ON a.owner_id = o.owner_id
    WHERE a.animal_id = ?
", [$animal_id])->fetch_assoc();

if (!$animal) {
    die('Animal not found');
}

// Get complete medical history
$appointments = $db->query("
    SELECT a.*, v.first_name as vet_first, v.last_name as vet_last
    FROM appointments a
    JOIN veterinarians v ON a.vet_id = v.vet_id
    WHERE a.animal_id = ?
    ORDER BY a.appointment_date DESC
", [$animal_id])->get_result();

$treatments = $db->query("
    SELECT t.*, v.first_name as vet_first, v.last_name as vet_last
    FROM treatments t
    LEFT JOIN veterinarians v ON t.vet_id = v.vet_id
    WHERE t.animal_id = ?
    ORDER BY t.treatment_date DESC
", [$animal_id])->get_result();

$prescriptions = $db->query("
    SELECT p.*, v.first_name as vet_first, v.last_name as vet_last
    FROM prescriptions p
    LEFT JOIN veterinarians v ON p.vet_id = v.vet_id
    WHERE p.animal_id = ?
    ORDER BY p.prescription_date DESC
", [$animal_id])->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Record - <?php echo APP_NAME; ?></title>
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
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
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
            color: #3498db;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .back-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
            display: inline-block;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .patient-header {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .patient-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .info-group h3 {
            font-size: 14px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .info-value {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .info-detail {
            font-size: 14px;
            color: #7f8c8d;
        }

        .record-section {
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

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .badge.ongoing {
            background: #fff3e0;
            color: #f57c00;
        }

        .badge.completed {
            background: #e8f5e9;
            color: #388e3c;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }

        .action-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            margin-right: 10px;
            transition: all 0.3s;
        }

        .action-btn:hover {
            background: #2980b9;
        }

        .action-btn.secondary {
            background: #95a5a6;
        }

        .action-btn.secondary:hover {
            background: #7f8c8d;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">🏥 Patient Record</div>
        <div class="nav-user">
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container">
        <a href="vet_dashboard.php" class="back-link">← Back to Dashboard</a>

        <div class="patient-header">
            <div class="patient-info">
                <div class="info-group">
                    <h3>Patient</h3>
                    <div class="info-value"><?php echo htmlspecialchars($animal['name']); ?></div>
                    <div class="info-detail"><?php echo htmlspecialchars($animal['species']) . ' - ' . htmlspecialchars($animal['breed']); ?></div>
                </div>
                <div class="info-group">
                    <h3>Owner</h3>
                    <div class="info-value"><?php echo htmlspecialchars($animal['owner_first'] . ' ' . $animal['owner_last']); ?></div>
                    <div class="info-detail"><?php echo htmlspecialchars($animal['owner_email']); ?></div>
                    <div class="info-detail"><?php echo htmlspecialchars($animal['owner_phone']); ?></div>
                </div>
                <div class="info-group">
                    <h3>Date of Birth</h3>
                    <div class="info-value"><?php echo date('M d, Y', strtotime($animal['date_of_birth'])); ?></div>
                    <div class="info-detail">Age: <?php echo floor((time() - strtotime($animal['date_of_birth'])) / (365.25 * 24 * 60 * 60)); ?> years</div>
                </div>
                <div class="info-group">
                    <h3>Microchip ID</h3>
                    <div class="info-value"><?php echo htmlspecialchars($animal['microchip_id'] ?? 'N/A'); ?></div>
                </div>
            </div>
            <div style="margin-top: 20px;">
                <button class="action-btn">Add Treatment</button>
                <button class="action-btn">Add Prescription</button>
                <button class="action-btn secondary">Edit Record</button>
            </div>
        </div>

        <div class="record-section">
            <h2 class="section-title">Appointment History</h2>
            <?php if ($appointments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Veterinarian</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($appt = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y - H:i', strtotime($appt['appointment_date'])); ?></td>
                                <td><?php echo htmlspecialchars($appt['vet_first'] . ' ' . $appt['vet_last']); ?></td>
                                <td><?php echo htmlspecialchars($appt['reason_for_visit']); ?></td>
                                <td><span class="badge <?php echo $appt['status']; ?>"><?php echo ucfirst($appt['status']); ?></span></td>
                                <td><?php echo htmlspecialchars(substr($appt['notes'] ?? '', 0, 50)) . (strlen($appt['notes'] ?? '') > 50 ? '...' : ''); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No appointment history found.</div>
            <?php endif; ?>
        </div>

        <div class="record-section">
            <h2 class="section-title">Treatment History</h2>
            <?php if ($treatments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Veterinarian</th>
                            <th>Status</th>
                            <th>Cost</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($treatment = $treatments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($treatment['treatment_date'])); ?></td>
                                <td><?php echo htmlspecialchars($treatment['treatment_type']); ?></td>
                                <td><?php echo htmlspecialchars($treatment['vet_first'] . ' ' . $treatment['vet_last']); ?></td>
                                <td><span class="badge <?php echo $treatment['status']; ?>"><?php echo ucfirst($treatment['status']); ?></span></td>
                                <td><?php echo '$' . number_format($treatment['cost'], 2); ?></td>
                                <td><?php echo htmlspecialchars(substr($treatment['notes'] ?? '', 0, 50)) . (strlen($treatment['notes'] ?? '') > 50 ? '...' : ''); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No treatment history found.</div>
            <?php endif; ?>
        </div>

        <div class="record-section">
            <h2 class="section-title">Prescriptions</h2>
            <?php if ($prescriptions->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Medication</th>
                            <th>Dosage</th>
                            <th>Frequency</th>
                            <th>Duration</th>
                            <th>Status</th>
                            <th>Veterinarian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($prescription = $prescriptions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($prescription['prescription_date'])); ?></td>
                                <td><?php echo htmlspecialchars($prescription['medication_name']); ?></td>
                                <td><?php echo htmlspecialchars($prescription['dosage']); ?></td>
                                <td><?php echo htmlspecialchars($prescription['frequency']); ?></td>
                                <td><?php echo $prescription['duration_days']; ?> days</td>
                                <td><span class="badge <?php echo $prescription['status']; ?>"><?php echo ucfirst($prescription['status']); ?></span></td>
                                <td><?php echo htmlspecialchars($prescription['vet_first'] . ' ' . $prescription['vet_last']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No prescriptions found.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
