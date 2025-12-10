<?php
/**
 * Manage Pet Owners
 * Admin can view, edit, add, and delete pet owners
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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $first_name = trim($_POST['first_name'] ?? '');
            $last_name = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $city = trim($_POST['city'] ?? '');

            if (empty($first_name) || empty($last_name) || empty($email)) {
                $error = 'First name, last name, and email are required';
            } else {
                try {
                    $stmt = $db->prepare("
                        INSERT INTO owners (first_name, last_name, email, phone, address, city)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("ssssss", $first_name, $last_name, $email, $phone, $address, $city);
                    $stmt->execute();
                    $success = 'Owner added successfully';
                } catch (Exception $e) {
                    $error = 'Error adding owner: ' . $e->getMessage();
                }
            }
        } elseif ($_POST['action'] === 'edit') {
            $owner_id = intval($_POST['owner_id']);
            $first_name = trim($_POST['first_name'] ?? '');
            $last_name = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $city = trim($_POST['city'] ?? '');

            try {
                $stmt = $db->prepare("
                    UPDATE owners
                    SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, city = ?
                    WHERE owner_id = ?
                ");
                $stmt->bind_param("ssssssi", $first_name, $last_name, $email, $phone, $address, $city, $owner_id);
                $stmt->execute();
                $success = 'Owner updated successfully';
            } catch (Exception $e) {
                $error = 'Error updating owner: ' . $e->getMessage();
            }
        }
    }
}

// Get all owners
$owners_result = $db->query("
    SELECT o.*, COUNT(a.animal_id) as animal_count
    FROM owners o
    LEFT JOIN animals a ON o.owner_id = a.owner_id
    GROUP BY o.owner_id
    ORDER BY o.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Pet Owners - <?php echo APP_NAME; ?></title>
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
            font-size: 14px;
        }

        .btn-primary:hover {
            background: #5568d3;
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

        input, textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
        }

        input:focus, textarea:focus {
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

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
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

        .action-btn.danger {
            background: #e74c3c;
        }

        .action-btn.danger:hover {
            background: #c0392b;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            text-align: right;
        }

        .logout-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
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
            <div class="user-info">
                <div><?php echo htmlspecialchars($user['first_name']); ?></div>
            </div>
            <form method="POST" action="logout.php" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Pet Owners</h1>
            <button class="btn-primary" onclick="openAddModal()">+ Add Owner</button>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>City</th>
                        <th>Pets</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($owner = $owners_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($owner['email']); ?></td>
                            <td><?php echo htmlspecialchars($owner['phone'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($owner['city'] ?? '-'); ?></td>
                            <td><?php echo $owner['animal_count']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($owner['created_at'])); ?></td>
                            <td>
                                <button class="action-btn" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($owner)); ?>)">Edit</button>
                                <button class="action-btn danger">Delete</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="ownerModal" class="modal">
        <div class="modal-content">
            <div class="modal-header" id="modalTitle">Add New Owner</div>
            <form method="POST" id="ownerForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="owner_id" id="ownerId" value="">

                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" id="firstName" required>
                </div>

                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" id="lastName" required>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="email" required>
                </div>

                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" id="phone">
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="address" id="address">
                </div>

                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" id="city">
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
            document.getElementById('modalTitle').textContent = 'Add New Owner';
            document.getElementById('formAction').value = 'add';
            document.getElementById('ownerForm').reset();
            document.getElementById('ownerId').value = '';
            document.getElementById('ownerModal').classList.add('active');
        }

        function openEditModal(owner) {
            document.getElementById('modalTitle').textContent = 'Edit Owner';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('ownerId').value = owner.owner_id;
            document.getElementById('firstName').value = owner.first_name;
            document.getElementById('lastName').value = owner.last_name;
            document.getElementById('email').value = owner.email;
            document.getElementById('phone').value = owner.phone || '';
            document.getElementById('address').value = owner.address || '';
            document.getElementById('city').value = owner.city || '';
            document.getElementById('ownerModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('ownerModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('ownerModal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
