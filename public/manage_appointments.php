<?php
/**
 * Manage Appointments
 * Admin can view, create, and manage appointments
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();

if (!$auth->isSessionValid()) {
    header('Location: login.php');
    exit;
}

if (!$auth->hasRole(['admin', 'veterinarian'])) {
    header('Location: owner_dashboard.php');
    exit;
}

$database = Database::getInstance();
$db = $database->getConnection();
$user = $auth->getCurrentUser();

// Admins see all appointments; vets see only their own
if ($user['role'] === 'veterinarian') {
    // Get vet_id from veterinarians table using email
    $vet_lookup = $database->query("SELECT vet_id FROM veterinarians WHERE email = ?", "s", [$user['email']])->get_result();
    $vet_row = $vet_lookup->fetch_assoc();
    $vet_id = $vet_row ? $vet_row['vet_id'] : 0;
    
    $appointments = $database->query(
        "SELECT a.*, 
               an.name as animal_name, 
               o.first_name as owner_first, 
               o.last_name as owner_last,
               v.first_name as vet_first, 
               v.last_name as vet_last
        FROM appointments a
        JOIN animals an ON a.animal_id = an.animal_id
        JOIN owners o ON an.owner_id = o.owner_id
        JOIN veterinarians v ON a.vet_id = v.vet_id
        WHERE a.vet_id = ?
        ORDER BY a.appointment_date DESC",
        "i", [$vet_id]
    )->get_result();
} else {
    // Admin sees all
    $appointments = $database->query(
        "SELECT a.*, 
               an.name as animal_name, 
               o.first_name as owner_first, 
               o.last_name as owner_last,
               v.first_name as vet_first, 
               v.last_name as vet_last
        FROM appointments a
        JOIN animals an ON a.animal_id = an.animal_id
        JOIN owners o ON an.owner_id = o.owner_id
        JOIN veterinarians v ON a.vet_id = v.vet_id
        ORDER BY a.appointment_date DESC"
    )->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - <?php echo APP_NAME; ?></title>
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .btn-primary {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th {
            background: #f5f7fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #e0e0e0;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        tr:hover {
            background: #f9fafb;
        }

        .action-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-right: 5px;
        }

        .action-btn:hover {
            background: #5568d3;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-scheduled {
            background: #e3f2fd;
            color: #1976d2;
        }

        .status-completed {
            background: #e8f5e9;
            color: #388e3c;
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

        .page-title {
            font-size: 28px;
            font-weight: 600;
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
        <div class="page-header">
            <h1 class="page-title">Appointments</h1>
            <button class="btn-primary" type="button" onclick="openScheduleModal()">+ Schedule Appointment</button>
        </div>

        <!-- Schedule Appointment Modal -->
        <div id="scheduleModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">Schedule Appointment</div>
                <form id="scheduleForm">
                    <div class="form-group">
                        <label>Animal</label>
                        <select name="animal_id" required>
                            <option value="">Select Animal</option>
                            <?php
                            $animals_list = $db->query("SELECT animal_id, name FROM animals ORDER BY name");
                            while ($a = $animals_list->fetch_assoc()):
                            ?>
                                <option value="<?php echo $a['animal_id']; ?>"><?php echo htmlspecialchars($a['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:12px;">
                        <label>Veterinarian</label>
                        <select name="vet_id" required>
                            <option value="">Select Veterinarian</option>
                            <?php
                            $vets = $db->query("SELECT vet_id, first_name, last_name FROM veterinarians ORDER BY first_name");
                            while ($v = $vets->fetch_assoc()):
                            ?>
                                <option value="<?php echo $v['vet_id']; ?>"><?php echo htmlspecialchars($v['first_name'] . ' ' . $v['last_name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:12px;">
                        <label>Date & Time</label>
                        <input type="datetime-local" name="appointment_date" required>
                    </div>

                    <div class="form-group" style="margin-bottom:12px;">
                        <label>Reason</label>
                        <input type="text" name="reason_for_visit">
                    </div>

                    <div class="form-group" style="margin-bottom:12px;">
                        <label>Notes</label>
                        <textarea name="notes" rows="3"></textarea>
                    </div>

                    <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px;">
                        <button type="button" class="action-btn btn-cancel" onclick="closeScheduleModal()">Cancel</button>
                        <button type="submit" class="btn-primary">Schedule</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Owner</th>
                        <th>Animal</th>
                        <th>Veterinarian</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($appt = $appointments->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, Y - H:i', strtotime($appt['appointment_date'])); ?></td>
                            <td><?php echo htmlspecialchars($appt['owner_first'] . ' ' . $appt['owner_last']); ?></td>
                            <td><?php echo htmlspecialchars($appt['animal_name']); ?></td>
                            <td><?php echo htmlspecialchars($appt['vet_first'] . ' ' . $appt['vet_last']); ?></td>
                            <td><?php echo htmlspecialchars($appt['reason_for_visit']); ?></td>
                            <td><span class="status-badge status-<?php echo $appt['status']; ?>"><?php echo ucfirst($appt['status']); ?></span></td>
                            <td>
                                <button class="action-btn">Edit</button>
                                <button class="action-btn">Details</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <script>
        function openScheduleModal() {
            document.getElementById('scheduleModal').style.display = 'block';
        }

        function closeScheduleModal() {
            document.getElementById('scheduleModal').style.display = 'none';
        }

        document.getElementById('scheduleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = Object.fromEntries(formData.entries());

            // Convert datetime-local (YYYY-MM-DDTHH:MM) to MySQL DATETIME (YYYY-MM-DD HH:MM:SS)
            let appt = data.appointment_date || '';
            if (appt) {
                if (appt.indexOf('T') !== -1) {
                    appt = appt.replace('T', ' ') + ':00';
                }
            }

            fetch('../api/appointments.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    animal_id: parseInt(data.animal_id),
                    vet_id: parseInt(data.vet_id),
                    appointment_date: appt,
                    reason_for_visit: data.reason_for_visit || '',
                    notes: data.notes || ''
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    alert('Appointment scheduled');
                    closeScheduleModal();
                    location.reload();
                } else {
                    alert('Error: ' + (res.message || 'Unable to schedule'));
                }
            })
            .catch(err => {
                console.error(err);
                alert('Error scheduling appointment');
            });
        });

        // Close modal on outside click
        window.addEventListener('click', function(e) {
            const modal = document.getElementById('scheduleModal');
            if (e.target === modal) closeScheduleModal();
        });
    </script>
</body>
</html>
