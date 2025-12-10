# Veterinary Clinic Management System - Troubleshooting Guide

## Common Issues & Solutions

### 1. MySQL Error #1030 - Storage Engine Error

**Error Message:**
\`\`\`
Got error 176 "Read page with wrong checksum" from storage engine Aria
\`\`\`

**Cause:** Database corruption or incompatible MySQL version with role syntax

**Solution:**
1. Go to phpMyAdmin → Databases
2. Drop the `vet_clinic` database
3. Create new database named `vet_clinic`
4. Import `config/database_simplified.sql` instead
5. Import `config/seed_data_simplified.sql`
6. Restart MySQL service

---

### 2. Import File Too Large Error

**Error Message:**
\`\`\`
You probably tried to upload a file that is too large. Please refer to documentation.
\`\`\`

**Cause:** phpMyAdmin has upload size limit (usually 2-4 MB)

**Solution A - Increase Upload Limit:**
1. Find `php.ini` file on your computer
2. Edit these lines:
   \`\`\`
   upload_max_filesize = 128M
   post_max_size = 128M
   \`\`\`
3. Save file and restart Apache/MySQL
4. Try import again

**Solution B - Import Step by Step:**
1. Open `config/database_simplified.sql` in text editor
2. Copy the CREATE TABLE statements one at a time
3. Paste in phpMyAdmin SQL tab
4. Click "Go"
5. Repeat until all tables created
6. Then import seed data

---

### 3. Connection Error - "Cannot Connect to MySQL"

**Error Message:**
\`\`\`
Error: Could not connect to MySQL server
Connection refused (111)
\`\`\`

**Cause:** MySQL service not running or wrong connection details

**Solution:**
1. Check if MySQL is running:
   - **Windows:** Services → MySQL → Status should be "Running"
   - **Mac:** Terminal → `brew services list` → Find MySQL status
   - **Linux:** Terminal → `sudo service mysql status`

2. If not running, start it:
   - **Windows:** Services → MySQL → Right-click → Start
   - **Mac:** Terminal → `brew services start mysql`
   - **Linux:** Terminal → `sudo service mysql start`

3. Check connection details in `config/config.php`:
   \`\`\`php
   $host = 'localhost';      // Should be localhost
   $user = 'root';           // MySQL username
   $password = '';           // MySQL password (usually empty for local)
   $database = 'vet_clinic'; // Database name
   \`\`\`

4. If password is wrong:
   - Open phpMyAdmin
   - Try logging in with your credentials
   - If that fails, reset MySQL root password

---

### 4. "Access Denied" Error on Login

**Error Message:**
\`\`\`
Access denied for user 'root'@'localhost' (using password: NO)
\`\`\`

**Cause:** Password mismatch in `config/config.php`

**Solution:**
1. Open `config/config.php`
2. Update password to match your MySQL root password:
   \`\`\`php
   $password = 'your_mysql_password_here';
   \`\`\`
3. Save file
4. Try again

**If you forgot your MySQL password:**
1. Open terminal/command prompt
2. Run: `mysql -u root`
3. If it connects without password, run:
   \`\`\`sql
   ALTER USER 'root'@'localhost' IDENTIFIED BY 'newpassword';
   FLUSH PRIVILEGES;
   \`\`\`
4. Update `config.php` with new password

---

### 5. Table 'vet_clinic.table_name' Doesn't Exist

**Error Message:**
\`\`\`
Table 'vet_clinic.owners' doesn't exist
\`\`\`

**Cause:** Database or tables not imported correctly

**Solution:**
1. phpMyAdmin → Databases → Check if `vet_clinic` exists
2. Click on `vet_clinic` database
3. Check left sidebar - should show: owners, animals, appointments, treatments, prescriptions, etc.
4. If tables missing:
   - Drop database
   - Create fresh database
   - Re-import `database_simplified.sql`
5. Verify all tables appear in left sidebar

---

### 6. Login Page Shows "Invalid Credentials"

**Error Messages:**
- "Invalid email or password"
- "User not found"

**Cause:** Seed data not imported or incorrect credentials

**Solution:**
1. Check if `config/seed_data_simplified.sql` was imported
2. phpMyAdmin → `vet_clinic` → `system_users` table
3. Should see users:
   - admin@clinic.com
   - vet1@clinic.com
   - owner1@clinic.com
4. If no users, import seed data
5. Try login with these credentials:
   \`\`\`
   Admin:
   Email: admin@clinic.com
   Password: admin123
   
   Veterinarian:
   Email: vet1@clinic.com
   Password: vet123
   
   Pet Owner:
   Email: owner1@clinic.com
   Password: owner123
   \`\`\`

---

### 7. PHP Error - "Undefined Variable"

**Error Message:**
\`\`\`
Notice: Undefined variable: _SESSION
\`\`\`

**Cause:** Session not properly initialized

**Solution:**
1. Ensure `session_start()` is at top of PHP file
2. Check `includes/access_control_middleware.php` is loaded
3. Verify PHP sessions directory exists:
   - Windows: `C:\tmp` or `C:\xampp\tmp`
   - Mac: `/tmp`
   - Linux: `/tmp`

---

### 8. 500 Internal Server Error

**Error Message:**
\`\`\`
500 - Internal Server Error
\`\`\`

**Cause:** PHP error or missing file

**Solution:**
1. Check PHP error logs:
   - XAMPP: `xampp/apache/logs/error.log`
   - Local server: Check browser console for details
2. Verify file structure matches expected folders:
   \`\`\`
   project/
   ├── public/
   ├── config/
   ├── classes/
   ├── includes/
   ├── api/
   └── vendor/
   \`\`\`
3. Check file permissions are readable
4. Enable error reporting temporarily in `config/config.php`:
   \`\`\`php
   error_reporting(E_ALL);
   ini_set('display_errors', 1);
   \`\`\`

---

### 9. Cannot Access Admin/Owner Dashboard

**Error Message:**
\`\`\`
Access Denied - Insufficient Permissions
\`\`\`

**Cause:** Role-based access control blocking access

**Solution:**
1. Verify you're logged in with correct role:
   - Admin: admin@clinic.com
   - Veterinarian: vet1@clinic.com
   - Pet Owner: owner1@clinic.com
2. Check `config/database_simplified.sql` - verify user role is set:
   \`\`\`sql
   role (enum): 'admin', 'veterinarian', 'pet_owner'
   \`\`\`
3. Clear browser cookies and login again
4. Check session timeout - you might be logged out

---

### 10. CORS or Cross-Origin Errors (API)

**Error Message:**
\`\`\`
Access to XMLHttpRequest blocked by CORS policy
\`\`\`

**Cause:** API requests from different domain/port

**Solution:**
1. Add CORS headers in `api/response.php`:
   \`\`\`php
   header('Access-Control-Allow-Origin: *');
   header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
   \`\`\`
2. Or specify your domain:
   \`\`\`php
   header('Access-Control-Allow-Origin: http://localhost:8000');
   \`\`\`

---

## Quick Diagnostic Checklist

Before contacting support, verify:

- [ ] MySQL service is running
- [ ] Database `vet_clinic` exists
- [ ] All tables appear in phpMyAdmin left sidebar
- [ ] Seed data imported (users visible in system_users table)
- [ ] `config/config.php` has correct credentials
- [ ] Can login with provided test accounts
- [ ] Browser cookies are not blocking sessions
- [ ] All PHP files have correct file structure
- [ ] File permissions allow reading/writing

---

## Getting Help

If issues persist:

1. **Check MySQL Error Log:**
   - phpMyAdmin → Home → Variables → Check error_log path
   - Open that file in text editor

2. **Export Database Structure:**
   - phpMyAdmin → `vet_clinic` → Export
   - Share structure with support

3. **Test Connection:**
   \`\`\`php
   <?php
   $conn = new mysqli('localhost', 'root', '', 'vet_clinic');
   if ($conn->connect_error) {
       echo "Connection failed: " . $conn->connect_error;
   } else {
       echo "Connected successfully!";
   }
   ?>
   \`\`\`
   - Create temp test.php file
   - Run in browser to verify connection

4. **Check Browser Console:**
   - Press F12 in browser
   - Go to Console tab
   - Look for JavaScript errors
