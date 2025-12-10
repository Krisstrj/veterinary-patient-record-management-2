<?php
/**
 * Pet Owner Dashboard
 * Pet owners can only view their own data
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();

// Check authentication
if (!$auth->isSessionValid()) {
    header('Location: login.php');
    exit;
}

// Pet owners only
if (!$auth->hasRole('pet_owner')) {
    header('Location: admin_dashboard.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();
$owner_id = $user['owner_id'];

// Get owner's animals
$stmt = $db->prepare("
    SELECT * FROM animals
    WHERE owner_id = ? AND is_active = TRUE
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$animals = $stmt->get_result();

// Prepare statement for getting owner's appointments
$stmt = $db->prepare("
    SELECT a.*, an.name as animal_name, v.first_name as vet_name, v.last_name as vet_last_name
    FROM appointments a
    JOIN animals an ON a.animal_id = an.animal_id
    JOIN veterinarians v ON a.vet_id = v.vet_id
    WHERE an.owner_id = ?
    ORDER BY a.appointment_date DESC
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$appointments = $stmt->get_result();

// Get owner's prescriptions
$stmt = $db->prepare("
    SELECT p.*, an.name as animal_name, t.treatment_type
    FROM prescriptions p
    JOIN animals an ON p.animal_id = an.animal_id
    JOIN treatments t ON p.treatment_id = t.treatment_id
    WHERE an.owner_id = ? AND p.is_active = TRUE
    ORDER BY p.created_at DESC
");
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$prescriptions = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - <?php echo APP_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .navbar {
            background: #2d3748;
            color: white;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .nav-brand {
            font-size: 24px;
            font-weight: 600;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
        }

        .logout-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .logout-btn:hover {
            background: #5568d3;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .welcome-title {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .welcome-subtitle {
            opacity: 0.9;
            font-size: 14px;
        }

        .section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }

        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
        }

        .animal-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .animal-icon {
            font-size: 32px;
        }

        .animal-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .animal-info {
            font-size: 13px;
            color: #666;
            line-height: 1.6;
        }

        .info-row {
            display: flex;
            margin-bottom: 8px;
        }

        .info-label {
            font-weight: 600;
            width: 80px;
        }

        .info-value {
            color: #666;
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
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        tr:hover {
            background: #f9fafb;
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

        .status-active {
            background: #fff3e0;
            color: #f57c00;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: #999;
            background: white;
            border-radius: 8px;
        }

        .profile-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .profile-field {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 20px;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .profile-field:last-child {
            border-bottom: none;
        }

        .profile-label {
            font-weight: 600;
            color: #666;
        }

        .profile-value {
            color: #333;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">🐾 <?php echo APP_NAME; ?></div>
        <div class="nav-user">
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
            </div>
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container">
        <div class="welcome-section">
            <h1 class="welcome-title">Welcome, <?php echo htmlspecialchars($user['first_name']); ?>!</h1>
            <p class="welcome-subtitle">View your pets' medical records and appointments</p>
        </div>

        <!-- Your Profile Section -->
        <div class="section">
            <h2 class="section-title">Your Profile</h2>
            <div class="profile-section">
                <div class="profile-field">
                    <div class="profile-label">Name</div>
                    <div class="profile-value"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                </div>
                <div class="profile-field">
                    <div class="profile-label">Email</div>
                    <div class="profile-value"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                <div class="profile-field">
                    <div class="profile-label">Phone</div>
                    <div class="profile-value"><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></div>
                </div>
                <div class="profile-field">
                    <div class="profile-label">Address</div>
                    <div class="profile-value"><?php echo htmlspecialchars(($user['address'] ?? 'Not provided') . ', ' . ($user['city'] ?? '')); ?></div>
                </div>
            </div>
        </div>

        <!-- Your Animals Section -->
        <div class="section">
            <h2 class="section-title">Your Pets</h2>
            <div class="card-grid">
                <?php if ($animals->num_rows > 0): ?>
                    <?php while ($animal = $animals->fetch_assoc()): ?>
                        <div class="card">
                            <div class="animal-card-header">
                                <div>
                                    <div class="animal-name"><?php echo htmlspecialchars($animal['name']); ?></div>
                                    <div class="animal-info">
                                        <div class="info-row">
                                            <span class="info-label">Species:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($animal['species']); ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label">Breed:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($animal['breed'] ?? 'Not specified'); ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label">DOB:</span>
                                            <span class="info-value"><?php echo $animal['date_of_birth'] ? date('M d, Y', strtotime($animal['date_of_birth'])) : 'Not provided'; ?></span>
                                        </div>
                                        <div class="info-row">
                                            <span class="info-label">Weight:</span>
                                            <span class="info-value"><?php echo htmlspecialchars($animal['weight_kg'] ?? 'Not recorded'); ?> kg</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="animal-icon">🐾</div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-data" style="grid-column: 1/-1;">
                        No pets registered. Please contact your veterinarian to add your pets.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Appointments Section -->
        <div class="section">
            <h2 class="section-title">Appointments</h2>
            <?php if ($appointments->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Pet</th>
                                <th>Veterinarian</th>
                                <th>Reason</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($appt = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y - H:i', strtotime($appt['appointment_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($appt['animal_name']); ?></td>
                                    <td><?php echo htmlspecialchars($appt['vet_name'] . ' ' . ($appt['vet_last_name'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars($appt['reason_for_visit'] ?? 'N/A'); ?></td>
                                    <td><span class="status-badge status-<?php echo $appt['status']; ?>"><?php echo ucfirst($appt['status']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">No appointments scheduled.</div>
            <?php endif; ?>
        </div>

        <!-- Prescriptions Section -->
        <div class="section">
            <h2 class="section-title">Prescriptions</h2>
            <?php if ($prescriptions->num_rows > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Pet</th>
                                <th>Medication</th>
                                <th>Treatment</th>
                                <th>Dosage</th>
                                <th>Frequency</th>
                                <th>Duration</th>
                                <th>Refills</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($rx = $prescriptions->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rx['animal_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rx['medication_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rx['treatment_type']); ?></td>
                                    <td><?php echo htmlspecialchars($rx['dosage'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($rx['frequency'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($rx['duration_days'] ?? 'N/A') . ' days'; ?></td>
                                    <td><?php echo htmlspecialchars($rx['refills_remaining'] ?? '0'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">No active prescriptions.</div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
