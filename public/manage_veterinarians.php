<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isSessionValid() || !$auth->hasRole(['admin'])) {
    header('Location: login.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$user = $auth->getCurrentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';

    if ($action === 'create') {
        // handle create veterinarian
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $license_num = trim($_POST['license_num'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$first_name || !$last_name || !$license_num || !$username || !$password) {
            $error = 'Please fill required fields';
        } else {
            try {
                // Use transaction so both inserts succeed or none
                $db->begin_transaction();

                // Insert veterinarian
                $stmt = $db->prepare("INSERT INTO veterinarians (first_name, last_name, license_num, specialization, phone, email, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                if (!$stmt) throw new Exception('Prepare failed (veterinarians): ' . $db->error);
                $stmt->bind_param('ssssss', $first_name, $last_name, $license_num, $specialization, $phone, $email);
                if (!$stmt->execute()) throw new Exception('Execute failed (veterinarians): ' . $stmt->error);
                $vet_id = $db->insert_id;

                // Create system user for vet
                $hash = password_hash($password, PASSWORD_BCRYPT, HASH_OPTIONS);
                $role = 'veterinarian';
                $stmt2 = $db->prepare("INSERT INTO system_users (username, email, password_hash, role, first_name, last_name, is_active) VALUES (?, ?, ?, ?, ?, ?, TRUE)");
                if (!$stmt2) throw new Exception('Prepare failed (system_users): ' . $db->error);
                $stmt2->bind_param('ssssss', $username, $email, $hash, $role, $first_name, $last_name);
                if (!$stmt2->execute()) throw new Exception('Execute failed (system_users): ' . $stmt2->error);

                $db->commit();
                $success = 'Veterinarian created successfully';
            } catch (Exception $e) {
                $db->rollback();
                error_log('manage_veterinarians error: ' . $e->getMessage());
                $error = 'Error creating veterinarian: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'update') {
        // Update veterinarian and associated system_user (by vet_id)
        $vet_id = intval($_POST['vet_id'] ?? 0);
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $license_num = trim($_POST['license_num'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $is_active = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;

        if (!$vet_id || !$first_name || !$last_name) {
            $error = 'Missing required fields for update';
        } else {
            try {
                $db->begin_transaction();

                // Update veterinarians
                $stmt = $db->prepare("UPDATE veterinarians SET first_name = ?, last_name = ?, license_num = ?, specialization = ?, phone = ?, email = ? WHERE vet_id = ?");
                if (!$stmt) throw new Exception('Prepare failed (veterinarians update): ' . $db->error);
                $stmt->bind_param('ssssssi', $first_name, $last_name, $license_num, $specialization, $phone, $email, $vet_id);
                if (!$stmt->execute()) throw new Exception('Execute failed (veterinarians update): ' . $stmt->error);

                // Update or create system user linked by previous email or vet email
                $stmtCheck = $db->prepare("SELECT user_id FROM system_users WHERE email = ? LIMIT 1");
                $stmtCheck->bind_param('s', $email);
                $stmtCheck->execute();
                $resCheck = $stmtCheck->get_result();

                if ($resCheck && $resCheck->num_rows > 0) {
                    $su = $resCheck->fetch_assoc();
                    $user_id = $su['user_id'];

                    // Update user fields
                    if ($password) {
                        $hash = password_hash($password, PASSWORD_BCRYPT, HASH_OPTIONS);
                        $stmtU = $db->prepare("UPDATE system_users SET username = ?, email = ?, password_hash = ?, first_name = ?, last_name = ?, is_active = ? WHERE user_id = ?");
                        if (!$stmtU) throw new Exception('Prepare failed (system_users update pw): ' . $db->error);
                        $stmtU->bind_param('sssssii', $username, $email, $hash, $first_name, $last_name, $is_active, $user_id);
                    } else {
                        $stmtU = $db->prepare("UPDATE system_users SET username = ?, email = ?, first_name = ?, last_name = ?, is_active = ? WHERE user_id = ?");
                        if (!$stmtU) throw new Exception('Prepare failed (system_users update): ' . $db->error);
                        $stmtU->bind_param('ssssii', $username, $email, $first_name, $last_name, $is_active, $user_id);
                    }
                    if (!$stmtU->execute()) throw new Exception('Execute failed (system_users update): ' . $stmtU->error);
                } else {
                    // Create a new system user for this vet
                    $hash = $password ? password_hash($password, PASSWORD_BCRYPT, HASH_OPTIONS) : password_hash(bin2hex(random_bytes(4)), PASSWORD_BCRYPT, HASH_OPTIONS);
                    $role = 'veterinarian';
                    $stmt2 = $db->prepare("INSERT INTO system_users (username, email, password_hash, role, first_name, last_name, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    if (!$stmt2) throw new Exception('Prepare failed (system_users insert): ' . $db->error);
                    $stmt2->bind_param('ssssssi', $username, $email, $hash, $role, $first_name, $last_name, $is_active);
                    if (!$stmt2->execute()) throw new Exception('Execute failed (system_users insert): ' . $stmt2->error);
                }

                $db->commit();
                $success = 'Veterinarian updated successfully';
            } catch (Exception $e) {
                $db->rollback();
                error_log('manage_veterinarians update error: ' . $e->getMessage());
                $error = 'Error updating veterinarian: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $vet_id = intval($_POST['vet_id'] ?? 0);
        if (!$vet_id) {
            $error = 'Missing vet id for delete';
        } else {
            try {
                $db->begin_transaction();

                // Fetch vet email
                $s = $db->prepare("SELECT email FROM veterinarians WHERE vet_id = ? LIMIT 1");
                $s->bind_param('i', $vet_id);
                $s->execute();
                $res = $s->get_result();
                $row = $res->fetch_assoc();
                $email = $row['email'] ?? '';

                // Delete veterinarian
                $stmt = $db->prepare("DELETE FROM veterinarians WHERE vet_id = ?");
                $stmt->bind_param('i', $vet_id);
                if (!$stmt->execute()) throw new Exception('Execute failed (veterinarians delete): ' . $stmt->error);

                // Deactivate system user if exists
                if ($email) {
                    $stmtU = $db->prepare("UPDATE system_users SET is_active = FALSE WHERE email = ?");
                    $stmtU->bind_param('s', $email);
                    $stmtU->execute();
                }

                $db->commit();
                $success = 'Veterinarian deleted';
            } catch (Exception $e) {
                $db->rollback();
                error_log('manage_veterinarians delete error: ' . $e->getMessage());
                $error = 'Error deleting veterinarian: ' . $e->getMessage();
            }
        }
    }
}

$vets = $db->query(
    "SELECT v.vet_id, v.first_name, v.last_name, v.license_num, v.specialization, v.phone, v.email, su.user_id, su.username, su.is_active
     FROM veterinarians v
     LEFT JOIN system_users su ON su.email = v.email
     ORDER BY v.first_name"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="assets/css/app.css">
    <title>Manage Veterinarians - <?php echo APP_NAME; ?></title>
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
                <a href="manage_veterinarians.php" class="nav-link">Veterinarians</a>
            </div>
            <div style="text-align:right;"><?php echo htmlspecialchars($user['first_name']); ?></div>
            <form method="POST" action="logout.php" style="margin:0"><button class="logout-btn">Logout</button></form>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Veterinarians</h1>
            <button class="btn-primary" onclick="document.getElementById('createForm').scrollIntoView({behavior:'smooth'})">+ Add Veterinarian</button>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (isset($success) && $success): ?>
            <div class="alert alert-success" role="status"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="card" style="margin-bottom:18px">
            <form id="createForm" method="POST">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label>First name</label>
                    <input type="text" name="first_name" required>
                </div>
                <div class="form-group">
                    <label>Last name</label>
                    <input type="text" name="last_name" required>
                </div>
                <div class="form-group">
                    <label>License number</label>
                    <input type="text" name="license_num" required>
                </div>
                <div class="form-group">
                    <label>Specialization</label>
                    <input type="text" name="specialization">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="text" name="email">
                </div>
                <div class="form-group">
                    <label>Username (for login)</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end">
                    <button type="submit" class="btn-primary">Create</button>
                </div>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr><th>Name</th><th>License</th><th>Specialization</th><th>Phone</th><th>Email</th><th>Username</th><th>Active</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php while($row = $vets->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['first_name'].' '.$row['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['license_num']); ?></td>
                        <td><?php echo htmlspecialchars($row['specialization']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['username'] ?? ''); ?></td>
                        <td><?php echo $row['is_active'] ? 'Yes' : 'No'; ?></td>
                        <td>
                            <button class="btn-secondary" onclick="openEditModal(<?php echo (int)$row['vet_id']; ?>, <?php echo (int)($row['user_id'] ?? 0); ?>)">Edit</button>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete veterinarian?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="vet_id" value="<?php echo (int)$row['vet_id']; ?>">
                                <button type="submit" class="btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Edit Modal -->
        <div id="editModal" class="modal" style="display:none;">
            <div class="modal-content">
                <h3>Edit Veterinarian</h3>
                <form id="editForm" method="POST">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="vet_id" id="edit_vet_id">
                    <div class="form-group">
                        <label>First name</label>
                        <input type="text" name="first_name" id="edit_first_name" required>
                    </div>
                    <div class="form-group">
                        <label>Last name</label>
                        <input type="text" name="last_name" id="edit_last_name" required>
                    </div>
                    <div class="form-group">
                        <label>License number</label>
                        <input type="text" name="license_num" id="edit_license_num">
                    </div>
                    <div class="form-group">
                        <label>Specialization</label>
                        <input type="text" name="specialization" id="edit_specialization">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" id="edit_phone">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="text" name="email" id="edit_email">
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" id="edit_username" required>
                    </div>
                    <div class="form-group">
                        <label>New password (leave blank to keep)</label>
                        <input type="password" name="password" id="edit_password">
                    </div>
                    <div class="form-group">
                        <label>Active</label>
                        <select name="is_active" id="edit_is_active"><option value="1">Yes</option><option value="0">No</option></select>
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" class="btn-secondary" onclick="closeEditModal()">Cancel</button>
                        <button type="submit" class="btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            function openEditModal(vetId, userId) {
                // fetch vet details via AJAX to populate
                fetch('manage_veterinarians.php?vet_id=' + vetId)
                    .then(r => r.text())
                    .then(html => {
                        // the page will return a small JSON payload if requested via XHR, but fallback: parse from DOM
                        // Simpler: make a request to a helper endpoint? For now parse server-rendered hidden attributes.
                        // We'll just open modal and populate by reading row cells.
                        const row = Array.from(document.querySelectorAll('tr')).find(tr => {
                            return tr.querySelector('input[name="vet_id_hidden_'+vetId+'"]');
                        });
                    }).catch(()=>{});

                // Locate the table row and populate fields
                const tr = document.querySelector('input[name="vet_row_marker_'+vetId+'"]');
                if (tr) {
                    const data = JSON.parse(tr.value);
                    document.getElementById('edit_vet_id').value = data.vet_id;
                    document.getElementById('edit_first_name').value = data.first_name;
                    document.getElementById('edit_last_name').value = data.last_name;
                    document.getElementById('edit_license_num').value = data.license_num;
                    document.getElementById('edit_specialization').value = data.specialization;
                    document.getElementById('edit_phone').value = data.phone;
                    document.getElementById('edit_email').value = data.email;
                    document.getElementById('edit_username').value = data.username || '';
                    document.getElementById('edit_is_active').value = data.is_active ? '1' : '0';
                }

                document.getElementById('editModal').style.display = 'block';
            }

            function closeEditModal() {
                document.getElementById('editModal').style.display = 'none';
            }

            // populate hidden JSON data into each row for client-side editing
            document.querySelectorAll('tbody tr').forEach(function(row){
                const vetId = row.querySelector('button[onclick^="openEditModal"]').getAttribute('onclick').match(/openEditModal\((\d+),/)[1];
                const data = {
                    vet_id: vetId,
                    first_name: row.children[0].innerText.split(' ')[0] || '',
                    last_name: row.children[0].innerText.split(' ').slice(1).join(' ') || '',
                    license_num: row.children[1].innerText || '',
                    specialization: row.children[2].innerText || '',
                    phone: row.children[3].innerText || '',
                    email: row.children[4].innerText || '',
                    username: row.children[5].innerText || '',
                    is_active: row.children[6].innerText.trim().toLowerCase() === 'yes'
                };
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'vet_row_marker_'+vetId;
                inp.value = JSON.stringify(data);
                row.appendChild(inp);
            });
        </script>
    </div>
</body>
</html>
