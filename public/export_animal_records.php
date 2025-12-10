<?php
/**
 * Export Animal Medical Records
 * Generate PDF or CSV reports of animal medical history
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
    http_response_code(403);
    die('Access Denied');
}

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();

if (!isset($_GET['animal_id']) || !is_numeric($_GET['animal_id'])) {
    die('Invalid animal ID');
}

$animal_id = intval($_GET['animal_id']);
$format = $_GET['format'] ?? 'csv'; // csv or pdf

// Get animal details
$animal = $db->query("
    SELECT a.*, o.first_name as owner_first, o.last_name as owner_last, o.email, o.phone
    FROM animals a
    JOIN owners o ON a.owner_id = o.owner_id
    WHERE a.animal_id = ?
", [$animal_id])->fetch_assoc();

if (!$animal) {
    die('Animal not found');
}

// Get complete medical record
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

if ($format === 'csv') {
    // Generate CSV export
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . htmlspecialchars($animal['name']) . '_medical_record_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header information
    fputcsv($output, ['ANIMAL MEDICAL RECORD REPORT']);
    fputcsv($output, ['Generated on ' . date('F d, Y H:i')]);
    fputcsv($output, []);
    
    fputcsv($output, ['ANIMAL INFORMATION']);
    fputcsv($output, ['Name', $animal['name']]);
    fputcsv($output, ['Species', $animal['species']]);
    fputcsv($output, ['Breed', $animal['breed']]);
    fputcsv($output, ['Date of Birth', date('F d, Y', strtotime($animal['date_of_birth']))]);
    fputcsv($output, ['Weight', $animal['weight_kg'] . ' kg']);
    fputcsv($output, ['Microchip ID', $animal['microchip_id'] ?? 'N/A']);
    fputcsv($output, []);
    
    fputcsv($output, ['OWNER INFORMATION']);
    fputcsv($output, ['Name', $animal['owner_first'] . ' ' . $animal['owner_last']]);
    fputcsv($output, ['Email', $animal['email']]);
    fputcsv($output, ['Phone', $animal['phone']]);
    fputcsv($output, []);
    
    // Appointments
    fputcsv($output, ['APPOINTMENT HISTORY']);
    fputcsv($output, ['Date', 'Veterinarian', 'Reason', 'Status', 'Notes']);
    $appointments->data_seek(0);
    while ($appt = $appointments->fetch_assoc()) {
        fputcsv($output, [
            date('F d, Y H:i', strtotime($appt['appointment_date'])),
            $appt['vet_first'] . ' ' . $appt['vet_last'],
            $appt['reason_for_visit'],
            ucfirst($appt['status']),
            $appt['notes'] ?? ''
        ]);
    }
    fputcsv($output, []);
    
    // Treatments
    fputcsv($output, ['TREATMENT HISTORY']);
    fputcsv($output, ['Date', 'Type', 'Veterinarian', 'Cost', 'Status', 'Notes']);
    $treatments->data_seek(0);
    while ($treatment = $treatments->fetch_assoc()) {
        fputcsv($output, [
            date('F d, Y', strtotime($treatment['treatment_date'])),
            $treatment['treatment_type'],
            $treatment['vet_first'] . ' ' . $treatment['vet_last'],
            '$' . number_format($treatment['cost'], 2),
            ucfirst($treatment['status']),
            $treatment['notes'] ?? ''
        ]);
    }
    fputcsv($output, []);
    
    // Prescriptions
    fputcsv($output, ['PRESCRIPTION HISTORY']);
    fputcsv($output, ['Date', 'Medication', 'Dosage', 'Frequency', 'Duration', 'Status']);
    $prescriptions->data_seek(0);
    while ($prescription = $prescriptions->fetch_assoc()) {
        fputcsv($output, [
            date('F d, Y', strtotime($prescription['prescription_date'])),
            $prescription['medication_name'],
            $prescription['dosage'],
            $prescription['frequency'],
            $prescription['duration_days'] . ' days',
            ucfirst($prescription['status'])
        ]);
    }
    
    fclose($output);
    exit;

} else {
    // Display PDF export interface
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <link rel="stylesheet" href="assets/css/app.css">
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Export Medical Record - <?php echo APP_NAME; ?></title>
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
                color: #667eea;
            }

            .container {
                max-width: 900px;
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

            .export-card {
                background: white;
                border-radius: 12px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                padding: 30px;
                margin-bottom: 20px;
            }

            .record-preview {
                background: white;
                border-radius: 12px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
                padding: 30px;
                margin-bottom: 20px;
                border: 2px solid #ecf0f1;
            }

            .print-btn {
                background: #667eea;
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 6px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                margin-right: 10px;
            }

            .print-btn:hover {
                background: #5568d3;
            }

            .csv-btn {
                background: #27ae60;
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 6px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                margin-right: 10px;
                text-decoration: none;
                display: inline-block;
            }

            .csv-btn:hover {
                background: #229954;
            }

            h2 {
                font-size: 20px;
                font-weight: 700;
                margin-bottom: 15px;
                color: #2c3e50;
            }

            .info-row {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
                margin-bottom: 15px;
            }

            .info-item {
                padding: 15px;
                background: #f8f9fa;
                border-radius: 6px;
            }

            .info-label {
                font-size: 12px;
                color: #7f8c8d;
                text-transform: uppercase;
                font-weight: 600;
                margin-bottom: 5px;
            }

            .info-value {
                font-size: 16px;
                font-weight: 700;
                color: #2c3e50;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin: 20px 0;
                font-size: 13px;
            }

            th {
                background: #f8f9fa;
                padding: 10px;
                text-align: left;
                font-weight: 700;
                border-bottom: 2px solid #ecf0f1;
            }

            td {
                padding: 10px;
                border-bottom: 1px solid #ecf0f1;
            }

            @media print {
                .navbar, .export-card, .button-group {
                    display: none;
                }
                .record-preview {
                    box-shadow: none;
                    border: none;
                }
            }
        </style>
    </head>
    <body>
        <nav class="navbar">
            <div class="nav-brand">Export Medical Record</div>
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </nav>

        <div class="container">
            <a href="javascript:history.back()" class="back-link">← Back</a>

            <div class="export-card">
                <h2>Export Options</h2>
                <div>
                    <a href="?animal_id=<?php echo $animal_id; ?>&format=csv" class="csv-btn">Download CSV Report</a>
                    <button onclick="window.print()" class="print-btn">Print Record</button>
                </div>
            </div>

            <div class="record-preview">
                <h2><?php echo htmlspecialchars($animal['name']); ?> - Medical Record</h2>
                <p style="color: #7f8c8d; margin-bottom: 20px;">Generated on <?php echo date('F d, Y H:i'); ?></p>

                <h3 style="margin-top: 25px; margin-bottom: 15px;">Animal Information</h3>
                <div class="info-row">
                    <div class="info-item">
                        <div class="info-label">Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($animal['name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Species</div>
                        <div class="info-value"><?php echo htmlspecialchars($animal['species']); ?></div>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-item">
                        <div class="info-label">Breed</div>
                        <div class="info-value"><?php echo htmlspecialchars($animal['breed']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?php echo date('F d, Y', strtotime($animal['date_of_birth'])); ?></div>
                    </div>
                </div>

                <h3 style="margin-top: 25px; margin-bottom: 15px;">Owner Information</h3>
                <div class="info-row">
                    <div class="info-item">
                        <div class="info-label">Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($animal['owner_first'] . ' ' . $animal['owner_last']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Contact</div>
                        <div class="info-value"><?php echo htmlspecialchars($animal['email']); ?></div>
                    </div>
                </div>

                <h3 style="margin-top: 25px; margin-bottom: 15px;">Recent Treatments</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Cost</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $treatments->data_seek(0);
                        $count = 0;
                        while ($treatment = $treatments->fetch_assoc() && $count < 5): 
                            $count++;
                        ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($treatment['treatment_date'])); ?></td>
                                <td><?php echo htmlspecialchars($treatment['treatment_type']); ?></td>
                                <td><?php echo '$' . number_format($treatment['cost'], 2); ?></td>
                                <td><?php echo ucfirst($treatment['status']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>
