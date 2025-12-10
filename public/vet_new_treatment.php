<?php
/**
 * Veterinarian - Add New Treatment
 * Record treatment and clinical notes
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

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
$message = '';
$error = '';

// Handle treatment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $animal_id = intval($_POST['animal_id'] ?? 0);
    $vet_id = intval($_POST['vet_id'] ?? 0);
    $appointment_id = intval($_POST['appointment_id'] ?? 0);
    $treatment_type = $_POST['treatment_type'] ?? '';
    $cost = floatval($_POST['cost'] ?? 0);
    $notes = $_POST['notes'] ?? '';

    // Validate inputs
    if (empty($treatment_type) || $cost < 0) {
        $error = 'Please fill in all required fields with valid values.';
    } else {
        $stmt = $db->prepare("
            INSERT INTO treatments (animal_id, vet_id, appointment_id, treatment_type, treatment_date, cost, notes, status, is_active)
            VALUES (?, ?, ?, ?, NOW(), ?, ?, 'ongoing', TRUE)
        ");

        if ($stmt) {
            $stmt->bind_param("iiidss", $animal_id, $vet_id, $appointment_id, $treatment_type, $cost, $notes);
            
            if ($stmt->execute()) {
                $message = 'Treatment record created successfully!';
                header('Location: vet_dashboard.php?success=treatment');
                exit;
            } else {
                $error = 'Error creating treatment: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Get list of animals
$animals = $db->query("
    SELECT a.animal_id, a.name, o.first_name, o.last_name
    FROM animals a
    JOIN owners o ON a.owner_id = o.owner_id
    WHERE a.is_active = TRUE
    ORDER BY a.name ASC
")->get_result();

// Get list of vets
$vets = $db->query("
    SELECT vet_id, first_name, last_name
    FROM veterinarians
    WHERE is_active = TRUE
    ORDER BY first_name ASC
")->get_result();

// Get treatment types from appointments
$treatment_types = $db->query("
    SELECT DISTINCT reason_for_visit FROM appointments
    WHERE reason_for_visit IS NOT NULL AND reason_for_visit != ''
")->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Treatment - <?php echo APP_NAME; ?></title>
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
            height: 70px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            font-size: 24px;
            font-weight: 700;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid white;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        .logout-btn:hover {
            background: white;
            color: #3498db;
        }

        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 30px;
        }

        .back-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
            display: inline-block;
        }

        .form-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            padding: 30px;
        }

        .form-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 30px;
            color: #2c3e50;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ecf0f1;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .error {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #c62828;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        .required {
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">Add Treatment</div>
        <form method="POST" action="logout.php" style="margin: 0;">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </nav>

    <div class="container">
        <a href="vet_dashboard.php" class="back-link">← Back to Dashboard</a>

        <div class="form-card">
            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <h2 class="form-title">Record New Treatment</h2>

            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="animal_id">Select Animal <span class="required">*</span></label>
                        <select name="animal_id" id="animal_id" required>
                            <option value="">Choose an animal...</option>
                            <?php while ($animal = $animals->fetch_assoc()): ?>
                                <option value="<?php echo $animal['animal_id']; ?>">
                                    <?php echo htmlspecialchars($animal['name'] . ' - ' . $animal['first_name'] . ' ' . $animal['last_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="vet_id">Treating Veterinarian <span class="required">*</span></label>
                        <select name="vet_id" id="vet_id" required>
                            <option value="">Choose a veterinarian...</option>
                            <?php 
                            $vets->data_seek(0);
                            while ($vet = $vets->fetch_assoc()): ?>
                                <option value="<?php echo $vet['vet_id']; ?>" <?php echo $vet['vet_id'] == $user['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vet['first_name'] . ' ' . $vet['last_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="treatment_type">Treatment Type <span class="required">*</span></label>
                    <select name="treatment_type" id="treatment_type" required>
                        <option value="">Select or enter treatment type...</option>
                        <option value="Vaccination">Vaccination</option>
                        <option value="Physical Examination">Physical Examination</option>
                        <option value="Surgery">Surgery</option>
                        <option value="Dental Cleaning">Dental Cleaning</option>
                        <option value="Lab Work">Lab Work</option>
                        <option value="X-Ray">X-Ray</option>
                        <option value="Ultrasound">Ultrasound</option>
                        <option value="Medication">Medication</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cost">Treatment Cost <span class="required">*</span></label>
                    <input type="number" name="cost" id="cost" step="0.01" min="0" placeholder="0.00" required>
                </div>

                <div class="form-group">
                    <label for="notes">Clinical Notes & Observations <span class="required">*</span></label>
                    <textarea name="notes" id="notes" placeholder="Document the treatment, findings, recommendations, and follow-up instructions..." required></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Treatment</button>
                    <a href="vet_dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
