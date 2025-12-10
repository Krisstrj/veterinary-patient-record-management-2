<?php
/**
 * Veterinarian Dashboard
 * Clinical management and patient care interface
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

if (!$auth->hasRole(['veterinarian'])) {
    http_response_code(403);
    die('Access Denied');
}

$database = Database::getInstance();
$db = $database->getConnection();
$user = $auth->getCurrentUser();

// Get veterinarian's ID from system_users (vet_id will be looked up by email matching)
$vet_lookup = $database->query("SELECT vet_id FROM veterinarians WHERE email = ?", "s", [$user['email']])->get_result();
$vet_row = $vet_lookup->fetch_assoc();
$vet_id = $vet_row ? $vet_row['vet_id'] : 0;

// Get veterinarian's schedule and patient statistics
$today_appointments = $database->query("
    SELECT COUNT(*) as count FROM appointments 
    WHERE vet_id = ? AND DATE(appointment_date) = CURDATE() AND status != 'cancelled'
", "i", [$vet_id])->get_result()->fetch_assoc()['count'];

$upcoming_appointments = $database->query("
    SELECT COUNT(*) as count FROM appointments 
    WHERE vet_id = ? AND appointment_date > NOW() AND status != 'cancelled'
", "i", [$vet_id])->get_result()->fetch_assoc()['count'];

$active_treatments = $database->query("
    SELECT COUNT(*) as count FROM treatments WHERE status = 'ongoing'
")->get_result()->fetch_assoc()['count'];

$pending_prescriptions = $database->query("
    SELECT COUNT(*) as count FROM prescriptions WHERE status = 'pending'
")->get_result()->fetch_assoc()['count'];

// Get today's schedule - only this vet's appointments
$schedule = $database->query("
    SELECT a.*, o.first_name as owner_first, o.last_name as owner_last, o.phone as owner_phone,
           an.name as animal_name, an.species, an.breed
    FROM appointments a
    JOIN animals an ON a.animal_id = an.animal_id
    JOIN owners o ON an.owner_id = o.owner_id
    WHERE a.vet_id = ? AND DATE(a.appointment_date) = CURDATE()
    ORDER BY a.appointment_date ASC
", "i", [$vet_id])->get_result();

// Get recent patient notes
$patient_notes = $database->query(
    "SELECT t.*, a.name as animal_name, o.first_name as owner_first, o.last_name as owner_last
    FROM treatments t
    JOIN animals a ON t.animal_id = a.animal_id
    JOIN owners o ON a.owner_id = o.owner_id
    ORDER BY t.treatment_date DESC
    LIMIT 5"
)->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Veterinarian Dashboard - <?php echo APP_NAME; ?></title>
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
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-brand {
            font-size: 24px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-links {
            display: flex;
            gap: 25px;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: opacity 0.3s;
        }

        .nav-link:hover {
            opacity: 0.8;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            margin-bottom: 2px;
        }

        .user-role {
            font-size: 12px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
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
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: white;
            color: #3498db;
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
            margin-bottom: 5px;
        }

        .page-subtitle {
            color: #7f8c8d;
            font-size: 14px;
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
            border-left: 5px solid #3498db;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }

        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #3498db;
        }

        .stat-card.urgent { border-left-color: #e74c3c; }
        .stat-card.urgent .stat-value { color: #e74c3c; }
        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.success .stat-value { color: #27ae60; }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        @media (max-width: 1200px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        .content-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 15px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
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
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .action-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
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
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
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

        .badge.scheduled {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge.completed {
            background: #e8f5e9;
            color: #388e3c;
        }

        .badge.ongoing {
            background: #fff3e0;
            color: #f57c00;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }

        .quick-action {
            display: inline-block;
            margin-right: 10px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <span>🐕</span> <?php echo APP_NAME; ?>
        </div>
        <div class="nav-user">
            <div class="nav-links">
                <a href="vet_dashboard.php" class="nav-link">Dashboard</a>
                <a href="manage_appointments.php" class="nav-link">Appointments</a>
                <a href="manage_animals.php" class="nav-link">Animals</a>
                <a href="manage_owners.php" class="nav-link">Pet Owners</a>
            </div>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                <div class="user-role">Veterinarian</div>
            </div>
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Veterinarian Dashboard</h1>
            <p class="page-subtitle">Your clinical workspace & patient management</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Today's Appointments</div>
                <div class="stat-value"><?php echo $today_appointments; ?></div>
            </div>
            <div class="stat-card urgent">
                <div class="stat-label">Upcoming Appointments</div>
                <div class="stat-value"><?php echo $upcoming_appointments; ?></div>
            </div>
            <div class="stat-card success">
                <div class="stat-label">Active Treatments</div>
                <div class="stat-value"><?php echo $active_treatments; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending Prescriptions</div>
                <div class="stat-value"><?php echo $pending_prescriptions; ?></div>
            </div>
        </div>

        <div class="content-grid">
            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">Today's Schedule</h2>
                </div>
                <?php if ($schedule->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Patient</th>
                                <th>Owner</th>
                                <th>Species</th>
                                <th>Reason</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($appt = $schedule->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo date('H:i', strtotime($appt['appointment_date'])); ?></strong></td>
                                    <td><?php echo htmlspecialchars($appt['animal_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appt['owner_first'] . ' ' . $appt['owner_last']); ?></td>
                                    <td><?php echo htmlspecialchars($appt['species']); ?></td>
                                    <td><?php echo htmlspecialchars($appt['reason_for_visit']); ?></td>
                                    <td>
                                        <a href="vet_patient_record.php?animal_id=<?php echo $appt['animal_id']; ?>" class="action-btn">View Record</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">No appointments scheduled for today.</div>
                <?php endif; ?>
            </div>

            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">Recent Patient Notes</h2>
                </div>
                <?php if ($patient_notes->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Patient</th>
                                <th>Owner</th>
                                <th>Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($note = $patient_notes->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($note['treatment_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($note['animal_name']); ?></td>
                                    <td><?php echo htmlspecialchars($note['owner_first'] . ' ' . $note['owner_last']); ?></td>
                                    <td><?php echo htmlspecialchars($note['treatment_type']); ?></td>
                                    <td><span class="badge <?php echo $note['status']; ?>"><?php echo ucfirst($note['status']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">No patient notes found.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="content-section" style="margin-top: 30px;">
            <div class="section-header">
                <h2 class="section-title">Quick Actions</h2>
            </div>
            <div>
                <a href="vet_new_treatment.php" class="action-btn quick-action">New Treatment</a>
                <a href="vet_new_prescription.php" class="action-btn quick-action">New Prescription</a>
                <a href="vet_schedule.php" class="action-btn quick-action">View Full Schedule</a>
                <a href="vet_patients.php" class="action-btn quick-action">View All Patients</a>
            </div>
        </div>
    </div>
</body>
</html>
