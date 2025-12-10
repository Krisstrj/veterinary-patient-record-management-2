<?php
/**
 * Enhanced Admin Dashboard
 * Complete system management with full data access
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

if (!$auth->hasRole(['admin'])) {
    http_response_code(403);
    die('Access Denied');
}

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();
$permission = new Permission($user['user_id'], $user['role']);

// Get comprehensive dashboard statistics
$stats = [
    'owners' => $db->query("SELECT COUNT(*) as count FROM owners")->fetch_assoc()['count'],
    'animals' => $db->query("SELECT COUNT(*) as count FROM animals WHERE is_active = TRUE")->fetch_assoc()['count'],
    'appointments_pending' => $db->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'scheduled' AND appointment_date >= NOW()")->fetch_assoc()['count'],
    'appointments_completed' => $db->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'")->fetch_assoc()['count'],
    'treatments_ongoing' => $db->query("SELECT COUNT(*) as count FROM treatments WHERE status = 'ongoing'")->fetch_assoc()['count'],
    'veterinarians' => $db->query("SELECT COUNT(*) as count FROM veterinarians")->fetch_assoc()['count'],
    'users_active' => $db->query("SELECT COUNT(*) as count FROM system_users WHERE is_active = TRUE")->fetch_assoc()['count'],
];

    // Small list of veterinarian accounts for quick admin view
    $vets_list = $db->query(
        "SELECT v.vet_id, v.first_name, v.last_name, v.email, su.username, su.is_active
         FROM veterinarians v
         LEFT JOIN system_users su ON su.email = v.email
         ORDER BY v.first_name
         LIMIT 6"
    );

// Get recent appointments with full details
$recent_appointments = $db->query("
    SELECT a.*, o.first_name as owner_first, o.last_name as owner_last, 
           an.name as animal_name, an.species, v.first_name as vet_first, v.last_name as vet_last
    FROM appointments a
    JOIN animals an ON a.animal_id = an.animal_id
    JOIN owners o ON an.owner_id = o.owner_id
    JOIN veterinarians v ON a.vet_id = v.vet_id
    ORDER BY a.appointment_date DESC
    LIMIT 8
");

// Get recent system activity
$audit_logs = $db->query("
    SELECT al.*, su.first_name, su.last_name
    FROM audit_log al
    JOIN system_users su ON al.user_id = su.user_id
    ORDER BY al.timestamp DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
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
            border-left: 5px solid #667eea;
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
            color: #667eea;
        }

        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.success .stat-value { color: #27ae60; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.warning .stat-value { color: #f39c12; }
        .stat-card.info { border-left-color: #3498db; }
        .stat-card.info .stat-value { color: #3498db; }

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

        .view-all-btn {
            color: #667eea;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: color 0.3s;
        }

        .view-all-btn:hover {
            color: #5568d3;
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

        .badge.cancelled {
            background: #ffebee;
            color: #c62828;
        }

        .action-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            margin-right: 5px;
            transition: all 0.3s;
        }

        .action-btn:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }

        .action-btn.danger {
            background: #e74c3c;
        }

        .action-btn.danger:hover {
            background: #c0392b;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #7f8c8d;
        }

        .activity-item {
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-text {
            flex: 1;
        }

        .activity-user {
            font-weight: 600;
            color: #2c3e50;
        }

        .activity-action {
            color: #7f8c8d;
            font-size: 13px;
        }

        .activity-time {
            color: #bdc3c7;
            font-size: 12px;
            white-space: nowrap;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <span>🏥</span> <?php echo APP_NAME; ?>
        </div>
        <div class="nav-user">
            <div class="nav-links">
                <a href="admin_dashboard.php" class="nav-link">Dashboard</a>
                <a href="manage_owners.php" class="nav-link">Pet Owners</a>
                <a href="manage_animals.php" class="nav-link">Animals</a>
                <a href="manage_appointments.php" class="nav-link">Appointments</a>
                <a href="manage_veterinarians.php" class="nav-link">Veterinarians</a>
                <a href="audit_logs.php" class="nav-link">Audit Logs</a>
            </div>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                <div class="user-role">Administrator</div>
            </div>
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Admin Dashboard</h1>
            <p class="page-subtitle">System Overview & Management Control</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Pet Owners</div>
                <div class="stat-value"><?php echo $stats['owners']; ?></div>
            </div>
            <div class="stat-card success">
                <div class="stat-label">Active Animals</div>
                <div class="stat-value"><?php echo $stats['animals']; ?></div>
            </div>
            <div class="stat-card warning">
                <div class="stat-label">Pending Appointments</div>
                <div class="stat-value"><?php echo $stats['appointments_pending']; ?></div>
            </div>
            <div class="stat-card info">
                <div class="stat-label">Active Treatments</div>
                <div class="stat-value"><?php echo $stats['treatments_ongoing']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Veterinarians</div>
                <div class="stat-value"><?php echo $stats['veterinarians']; ?></div>
            </div>
            <div class="stat-card success">
                <div class="stat-label">Active Users</div>
                <div class="stat-value"><?php echo $stats['users_active']; ?></div>
            </div>
        </div>

        <div class="content-grid">
            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">Recent Appointments</h2>
                    <a href="manage_appointments.php" class="view-all-btn">View All →</a>
                </div>
                <?php if ($recent_appointments->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Owner</th>
                                <th>Animal</th>
                                <th>Vet</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($appt = $recent_appointments->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y - H:i', strtotime($appt['appointment_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($appt['owner_first'] . ' ' . $appt['owner_last']); ?></td>
                                    <td><?php echo htmlspecialchars($appt['animal_name']) . ' (' . htmlspecialchars($appt['species']) . ')'; ?></td>
                                    <td><?php echo htmlspecialchars($appt['vet_first'] . ' ' . $appt['vet_last']); ?></td>
                                    <td><span class="badge <?php echo $appt['status']; ?>"><?php echo ucfirst($appt['status']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">No recent appointments found.</div>
                <?php endif; ?>
            </div>

            <div class="content-section">
                <div class="section-header">
                    <h2 class="section-title">Recent System Activity</h2>
                </div>
                <?php if ($audit_logs->num_rows > 0): ?>
                    <?php while ($log = $audit_logs->fetch_assoc()): ?>
                        <div class="activity-item">
                            <div class="activity-text">
                                <div class="activity-user"><?php echo htmlspecialchars($log['first_name'] . ' ' . $log['last_name']); ?></div>
                                <div class="activity-action"><?php echo htmlspecialchars($log['operation']); ?> on <?php echo htmlspecialchars($log['table_name']); ?></div>
                            </div>
                            <div class="activity-time"><?php echo date('M d, H:i', strtotime($log['timestamp'])); ?></div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-data">No activity logged yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="content-section" style="margin-top:20px;">
            <div class="section-header">
                <h2 class="section-title">Veterinarian Accounts</h2>
                <a href="manage_veterinarians.php" class="view-all-btn">Manage All →</a>
            </div>
            <?php if ($vets_list->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr><th>Name</th><th>Email</th><th>Username</th><th>Active</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($v = $vets_list->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($v['first_name'] . ' ' . $v['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($v['email']); ?></td>
                                <td><?php echo htmlspecialchars($v['username'] ?? ''); ?></td>
                                <td><?php echo $v['is_active'] ? 'Yes' : 'No'; ?></td>
                                <td><a class="action-btn" href="manage_veterinarians.php">Open</a></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No veterinarians found.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
