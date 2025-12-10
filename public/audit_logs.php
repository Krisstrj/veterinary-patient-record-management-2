<?php
/**
 * Audit Logs
 * View system audit trail for security and compliance
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();

if (!$auth->isSessionValid()) {
    header('Location: login.php');
    exit;
}

if (!$auth->hasRole('admin')) {
    header('Location: owner_dashboard.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();

// Get audit logs with user info
$logs = $db->query("
    SELECT al.*, u.username
    FROM audit_log al
    LEFT JOIN system_users u ON al.user_id = u.user_id
    ORDER BY al.timestamp DESC
    LIMIT 500
");

// Get login history
$login_history = $db->query("
    SELECT * FROM login_history
    ORDER BY login_timestamp DESC
    LIMIT 100
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Logs - <?php echo APP_NAME; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f7fa;
        }

        .navbar {
            background: #2d3748;
            color: white;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 30px;
        }

        .section {
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 10px;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        th {
            background: #f5f7fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #e0e0e0;
            white-space: nowrap;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
        }

        tr:hover {
            background: #f9fafb;
        }

        .operation {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-weight: 600;
            font-size: 11px;
        }

        .operation-insert {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .operation-update {
            background: #e3f2fd;
            color: #1565c0;
        }

        .operation-delete {
            background: #ffebee;
            color: #c62828;
        }

        .success {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .failure {
            background: #ffebee;
            color: #c62828;
        }

        .nav-links {
            display: flex;
            gap: 20px;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logout-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">🐾 <?php echo APP_NAME; ?></div>
        <div class="nav-user">
            <div class="nav-links">
                <a href="admin_dashboard.php" class="nav-link">Dashboard</a>
                <a href="manage_owners.php" class="nav-link">Pet Owners</a>
                <a href="manage_animals.php" class="nav-link">Animals</a>
                <a href="manage_appointments.php" class="nav-link">Appointments</a>
                <a href="audit_logs.php" class="nav-link">Audit Logs</a>
            </div>
            <div style="text-align: right;">
                <div><?php echo htmlspecialchars($user['first_name']); ?></div>
            </div>
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container">
        <h1 class="page-title">System Audit Logs</h1>

        <!-- Data Change Audit Log -->
        <div class="section">
            <h2 class="section-title">Data Changes</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Table</th>
                            <th>Operation</th>
                            <th>Record ID</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = $logs->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i:s', strtotime($log['timestamp'])); ?></td>
                                <td><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></td>
                                <td><?php echo htmlspecialchars($log['table_name']); ?></td>
                                <td><span class="operation operation-<?php echo strtolower($log['operation']); ?>"><?php echo $log['operation']; ?></span></td>
                                <td><?php echo $log['record_id']; ?></td>
                                <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Login History -->
        <div class="section">
            <h2 class="section-title">Login History</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Username</th>
                            <th>IP Address</th>
                            <th>Status</th>
                            <th>Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($login = $login_history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i:s', strtotime($login['login_timestamp'])); ?></td>
                                <td><?php echo htmlspecialchars($login['username']); ?></td>
                                <td><?php echo htmlspecialchars($login['ip_address']); ?></td>
                                <td><span class="<?php echo $login['success'] ? 'success' : 'failure'; ?>"><?php echo $login['success'] ? '✓ Success' : '✗ Failed'; ?></span></td>
                                <td><?php echo htmlspecialchars($login['failure_reason'] ?? '-'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
