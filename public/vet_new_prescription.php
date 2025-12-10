<?php
/**
 * Veterinarian - Add New Prescription
 * Create and manage animal prescriptions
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

// Handle prescription submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $animal_id = intval($_POST['animal_id'] ?? 0);
    $vet_id = intval($_POST['vet_id'] ?? 0);
    $treatment_id = intval($_POST['treatment_id'] ?? 0);
    $medication_name = $_POST['medication_name'] ?? '';
    $dosage = $_POST['dosage'] ?? '';
    $frequency = $_POST['frequency'] ?? '';
    $duration_days = intval($_POST['duration_days'] ?? 0);
    $refills_remaining = intval($_POST['refills_remaining'] ?? 0);
    $instructions = $_POST['instructions'] ?? '';

    // Validate inputs
    if (empty($medication_name) || empty($dosage) || empty($frequency) || $duration_days <= 0) {
        $error = 'Please fill in all required fields with valid values.';
    } else {
        $stmt = $db->prepare("
            INSERT INTO prescriptions (animal_id, vet_id, treatment_id, medication_name, dosage, frequency, duration_days, refills_remaining, instructions, prescription_date, status, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'active', TRUE)
        ");

        if ($stmt) {
            $stmt->bind_param("iiissssss", $animal_id, $vet_id, $treatment_id, $medication_name, $dosage, $frequency, $duration_days, $refills_remaining, $instructions);
            
            if ($stmt->execute()) {
                $message = 'Prescription created successfully!';
                // Redirect after success
                header('Location: vet_dashboard.php?success=prescription');
                exit;
            } else {
                $error = 'Error creating prescription: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Get list of animals for dropdown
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Prescription - <?php echo APP_NAME; ?></title>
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
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .message {
            background: #e8f5e9;
            color: #388e3c;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #388e3c;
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
        <div class="nav-brand">Add Prescription</div>
        <form method="POST" action="logout.php" style="margin: 0;">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </nav>

    <div class="container">
        <a href="vet_dashboard.php" class="back-link">← Back to Dashboard</a>

        <div class="form-card">
            <?php if ($message): ?>
                <div class="message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <h2 class="form-title">Create New Prescription</h2>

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
                        <label for="vet_id">Prescribing Veterinarian <span class="required">*</span></label>
                        <select name="vet_id" id="vet_id" required>
                            <option value="">Choose a veterinarian...</option>
                            <?php while ($vet = $vets->fetch_assoc()): ?>
                                <option value="<?php echo $vet['vet_id']; ?>" <?php echo $vet['vet_id'] == $user['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($vet['first_name'] . ' ' . $vet['last_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="medication_name">Medication Name <span class="required">*</span></label>
                    <input type="text" name="medication_name" id="medication_name" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="dosage">Dosage <span class="required">*</span></label>
                        <input type="text" name="dosage" id="dosage" placeholder="e.g., 500mg" required>
                    </div>

                    <div class="form-group">
                        <label for="frequency">Frequency <span class="required">*</span></label>
                        <input type="text" name="frequency" id="frequency" placeholder="e.g., Twice daily" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="duration_days">Duration (Days) <span class="required">*</span></label>
                        <input type="number" name="duration_days" id="duration_days" min="1" required>
                    </div>

                    <div class="form-group">
                        <label for="refills_remaining">Refills Remaining</label>
                        <input type="number" name="refills_remaining" id="refills_remaining" min="0" value="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="instructions">Additional Instructions</label>
                    <textarea name="instructions" id="instructions" placeholder="Any special instructions for the owner..."></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create Prescription</button>
                    <a href="vet_dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
