<?php
/**
 * Manage Animals
 * Admin can view, edit, add animals and their medical records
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

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();
$error = '';
$success = '';

// Get all animals with owner info
$animals_result = $db->query("
    SELECT a.*, o.first_name as owner_first, o.last_name as owner_last
    FROM animals a
    JOIN owners o ON a.owner_id = o.owner_id
    ORDER BY a.created_at DESC
");

// Get all owners for dropdown
$owners_result = $db->query("SELECT owner_id, first_name, last_name FROM owners ORDER BY first_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Animals - <?php echo APP_NAME; ?></title>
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

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal.active {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        .modal-header {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 14px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-cancel {
            background: #e0e0e0;
            color: #333;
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
            <h1 class="page-title">Animals</h1>
            <button class="btn-primary" onclick="openAddModal()">+ Add Animal</button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Owner</th>
                        <th>Species</th>
                        <th>Breed</th>
                        <th>DOB</th>
                        <th>Weight</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($animal = $animals_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($animal['name']); ?></td>
                            <td><?php echo htmlspecialchars($animal['owner_first'] . ' ' . $animal['owner_last']); ?></td>
                            <td><?php echo htmlspecialchars($animal['species']); ?></td>
                            <td><?php echo htmlspecialchars($animal['breed'] ?? '-'); ?></td>
                            <td><?php echo $animal['date_of_birth'] ? date('M d, Y', strtotime($animal['date_of_birth'])) : '-'; ?></td>
                            <td><?php echo htmlspecialchars($animal['weight_kg'] ?? '-'); ?> kg</td>
                            <td><?php echo $animal['is_active'] ? '✓ Active' : 'Inactive'; ?></td>
                            <td>
                                <button class="action-btn" onclick="editAnimal(<?php echo $animal['animal_id']; ?>)">Edit</button>
                                <button class="action-btn">Records</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="animalModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">Add New Animal</div>
            <form method="POST" id="animalForm">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="animal_id" id="animal_id" value="">

                <div class="form-group">
                    <label>Owner</label>
                    <select name="owner_id" required>
                        <option value="">Select Owner</option>
                        <?php 
                        $owners_result = $db->query("SELECT owner_id, first_name, last_name FROM owners ORDER BY first_name");
                        while ($owner = $owners_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $owner['owner_id']; ?>">
                                <?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Animal Name</label>
                    <input type="text" name="name" required>
                </div>

                <div class="form-group">
                    <label>Species</label>
                    <input type="text" name="species" required>
                </div>

                <div class="form-group">
                    <label>Breed</label>
                    <input type="text" name="breed">
                </div>

                <div class="form-group">
                    <label>Date of Birth</label>
                    <input type="date" name="date_of_birth">
                </div>

                <div class="form-group">
                    <label>Weight (kg)</label>
                    <input type="number" name="weight_kg" step="0.1">
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('animalForm').reset();
            document.getElementById('animalModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('animalModal').classList.remove('active');
        }

        function editAnimal(animalId) {
            // Load animal data and open modal for editing
            fetch('../api/animals.php?id=' + encodeURIComponent(animalId))
                .then(r => r.json())
                .then(res => {
                    if (!res.success) {
                        alert('Error fetching animal');
                        return;
                    }

                    const a = res.data;
                    document.getElementById('animal_id').value = a.animal_id;
                    document.querySelector('#animalForm input[name="name"]').value = a.name || '';
                    document.querySelector('#animalForm input[name="species"]').value = a.species || '';
                    document.querySelector('#animalForm input[name="breed"]').value = a.breed || '';
                    document.querySelector('#animalForm input[name="date_of_birth"]').value = a.date_of_birth ? a.date_of_birth.split(' ')[0] : '';
                    document.querySelector('#animalForm input[name="weight_kg"]').value = a.weight_kg || '';
                    // Set owner selection if present
                    if (a.owner_id) {
                        const sel = document.querySelector('#animalForm select[name="owner_id"]');
                        sel.value = a.owner_id;
                    }

                    // change modal header
                    document.querySelector('#animalModal .modal-header').textContent = 'Edit Animal';
                    document.querySelector('#animalForm input[name="action"]').value = 'edit';
                    document.getElementById('animalModal').classList.add('active');
                })
                .catch(err => {
                    console.error(err);
                    alert('Failed to load animal');
                });
        }

        // Handle form submission (create or update)
        document.getElementById('animalForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const action = formData.get('action');
            const payload = {
                owner_id: parseInt(formData.get('owner_id')),
                name: formData.get('name'),
                species: formData.get('species'),
                breed: formData.get('breed') || null,
                date_of_birth: formData.get('date_of_birth') || null,
                weight_kg: formData.get('weight_kg') ? parseFloat(formData.get('weight_kg')) : null
            };

            if (action === 'edit') {
                const animalId = document.getElementById('animal_id').value;
                fetch('../api/animals.php?id=' + encodeURIComponent(animalId), {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        alert('Animal updated');
                        closeModal();
                        location.reload();
                    } else {
                        alert('Error: ' + (res.message || 'Unable to update'));
                    }
                })
                .catch(err => { console.error(err); alert('Error updating animal'); });
            } else {
                // create
                fetch('../api/animals.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                })
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        alert('Animal created successfully!');
                        closeModal();
                        location.reload();
                    } else {
                        alert('Error: ' + (res.message || 'Unable to create'));
                    }
                })
                .catch(err => { console.error(err); alert('Error saving animal'); });
            }
        });

        window.onclick = function(event) {
            const modal = document.getElementById('animalModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
