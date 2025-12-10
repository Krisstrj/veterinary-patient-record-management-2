# Veterinary Patient Record Management System - Complete Setup Guide

## Table of Contents
1. [Prerequisites](#prerequisites)
2. [MySQL Database Setup](#mysql-database-setup)
3. [PHP Setup](#php-setup)
4. [VSCode Project Setup](#vscode-project-setup)
5. [Running the Application](#running-the-application)
6. [Testing the System](#testing-the-system)
7. [Troubleshooting](#troubleshooting)

---

## Prerequisites

Before starting, ensure you have installed:

### Required Software:
- **MySQL Server 5.7+** - Download from https://dev.mysql.com/downloads/mysql/
- **PHP 7.4+** - Download from https://www.php.net/downloads
- **Visual Studio Code** - Download from https://code.visualstudio.com/
- **Git** (optional but recommended) - Download from https://git-scm.com/

### Recommended PHP Extensions:
- mysqli (for MySQL database connection)
- json (for API responses)
- openssl (for password hashing)

---

## MySQL Database Setup

### Step 1: Install MySQL

**On Windows:**
1. Download MySQL Community Server from https://dev.mysql.com/downloads/mysql/
2. Run the installer (.msi file)
3. Follow the setup wizard:
   - Choose "Developer Default" installation type
   - Configure MySQL Server as a Windows Service
   - Choose port 3306 (default)
   - Configure MySQL Server as a Windows Service (enable "Start MySQL Server at Startup")
   - Create MySQL user account (use "root" with a strong password)
4. Complete the installation

**On macOS:**
1. Use Homebrew: 
   \`\`\`bash
   brew install mysql
   \`\`\`
2. Start MySQL:
   \`\`\`bash
   brew services start mysql
   \`\`\`

**On Linux (Ubuntu/Debian):**
1. Run:
   \`\`\`bash
   sudo apt-get install mysql-server
   \`\`\`
2. Run security script:
   \`\`\`bash
   sudo mysql_secure_installation
   \`\`\`

### Step 2: Connect to MySQL

Open a terminal/command prompt and connect to MySQL:

\`\`\`bash
# Windows & macOS
mysql -u root -p

# Enter your root password when prompted
\`\`\`

If successful, you'll see:
\`\`\`
Welcome to the MySQL monitor. Commands end with ; or \g.
mysql>
\`\`\`

### Step 3: Create the Veterinary Database

Copy and paste the entire SQL schema from `config/database.sql` into the MySQL prompt:

\`\`\`sql
-- First, paste all content from config/database.sql here
\`\`\`

Or use the command line:

\`\`\`bash
mysql -u root -p < config/database.sql
\`\`\`

### Step 4: Verify Database Creation

In MySQL prompt, verify the database was created:

\`\`\`bash
SHOW DATABASES;
\`\`\`

You should see:
\`\`\`
+--------------------+
| Database           |
+--------------------+
| information_schema |
| mysql              |
| performance_schema |
| vet_clinic         |  <-- This is our new database
| sys                |
+--------------------+
\`\`\`

### Step 5: Seed Sample Data (Optional)

To add test data to your database, run the seed script:

\`\`\`bash
mysql -u root -p vet_clinic < config/seed_data.sql
\`\`\`

This will create test users and sample data for testing.

---

## PHP Setup

### Step 1: Install PHP

**Windows:**
1. Download PHP from https://www.php.net/downloads
2. Extract to a folder (e.g., `C:\php`)
3. Add PHP to System PATH:
   - Open "Environment Variables" in Windows Settings
   - Add `C:\php` to the PATH variable
4. Verify installation:
   \`\`\`bash
   php -v
   \`\`\`

**macOS (using Homebrew):**
\`\`\`bash
brew install php
\`\`\`

**Linux (Ubuntu/Debian):**
\`\`\`bash
sudo apt-get install php php-mysqli php-json php-openssl
\`\`\`

### Step 2: Configure php.ini

1. Find your php.ini file:
   - Windows: Usually in your PHP installation folder
   - macOS/Linux: Check with `php --ini`

2. Ensure these extensions are enabled:
   \`\`\`
   extension=mysqli
   extension=json
   extension=openssl
   \`\`\`
   (Remove the `;` at the beginning if present)

### Step 3: Test PHP Installation

Create a test file `test.php`:
\`\`\`php
<?php
phpinfo();
?>
\`\`\`

Run it:
\`\`\`bash
php -S localhost:8000 test.php
\`\`\`

Visit `http://localhost:8000` - you should see PHP information page.

---

## VSCode Project Setup

### Step 1: Download/Clone the Project

**Option A: Direct Download**
1. Download the project files from v0
2. Extract to your desired location (e.g., `C:\projects\vet-clinic`)

**Option B: Git Clone**
\`\`\`bash
git clone <repository-url> vet-clinic
cd vet-clinic
\`\`\`

### Step 2: Open Project in VSCode

1. Open Visual Studio Code
2. Click `File` → `Open Folder`
3. Navigate to your project folder and select it
4. Click `Select Folder`

### Step 3: Install Recommended VSCode Extensions

For better PHP development experience, install these extensions:

1. **PHP Intelephense** (by Ben Mewburn)
   - Provides code intelligence and error checking for PHP
   - Search in Extensions tab: `php intelephense`

2. **PHP Debug** (by Felix Becker)
   - Allows debugging PHP code with XDebug
   - Search: `php debug`

3. **MySQL** (by Jun Han)
   - Database management and query running
   - Search: `mysql`

4. **Prettier** (by Prettier)
   - Code formatter
   - Search: `prettier`

To install:
1. Click Extensions icon (left sidebar) or press `Ctrl+Shift+X`
2. Search for extension name
3. Click Install

### Step 4: Review Project Structure

Your project should have this structure:

\`\`\`
vet-clinic/
├── config/
│   ├── config.php          (Database credentials)
│   ├── database.sql        (Database schema)
│   └── seed_data.sql       (Sample data)
├── classes/
│   ├── Database.php        (DB connection class)
│   ├── Auth.php            (Authentication class)
│   └── Permission.php      (Access control class)
├── includes/
│   └── access_control_middleware.php
├── api/
│   ├── response.php
│   ├── animals.php
│   ├── appointments.php
│   ├── prescriptions.php
│   └── auth.php
├── public/
│   ├── login.php
│   ├── register.php
│   ├── admin_dashboard.php
│   ├── owner_dashboard.php
│   ├── manage_owners.php
│   ├── manage_animals.php
│   ├── manage_appointments.php
│   ├── audit_logs.php
│   └── logout.php
├── SETUP_GUIDE.md
└── API_DOCUMENTATION.md
\`\`\`

---

## Running the Application

### Step 1: Update Database Configuration

Open `config/config.php` and update credentials if needed:

\`\`\`php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // Your MySQL username
define('DB_PASS', 'your_password'); // Your MySQL password
define('DB_NAME', 'vet_clinic');
?>
\`\`\`

### Step 2: Start PHP Development Server

Open terminal in VSCode or command prompt and navigate to your project:

\`\`\`bash
cd /path/to/vet-clinic
\`\`\`

Start the PHP built-in server:

\`\`\`bash
php -S localhost:8000
\`\`\`

You should see:
\`\`\`
Development Server is running on http://localhost:8000
\`\`\`

### Step 3: Access the Application

Open your web browser and navigate to:

\`\`\`
http://localhost:8000/public/login.php
\`\`\`

You should see the login page.

---

## Testing the System

### Test Login Credentials

The system comes with three pre-configured test accounts:

#### Admin Account
- **Email:** admin@clinic.com
- **Password:** admin123
- **Role:** Admin (full access to all features)

#### Veterinarian Account
- **Email:** vet1@clinic.com
- **Password:** vet123
- **Role:** Veterinarian (can manage treatments and prescriptions)

#### Pet Owner Account
- **Email:** owner1@clinic.com
- **Password:** owner123
- **Role:** Pet Owner (can only view their own animals and records)

### Test Workflow

1. **Login as Admin:**
   - Go to http://localhost:8000/public/login.php
   - Enter: admin@clinic.com / admin123
   - Click Login
   - You'll see Admin Dashboard with all management options

2. **Test Owner Management:**
   - Click "Manage Pet Owners" in admin dashboard
   - Try adding a new pet owner
   - Edit and delete existing owners

3. **Test Animal Management:**
   - Click "Manage Animals"
   - Add animals to existing owners
   - View animal medical history

4. **Test Pet Owner Access:**
   - Logout (click Logout button)
   - Login as owner1@clinic.com / owner123
   - You'll only see YOUR animals and records
   - Try to manually access other owner's data in the URL - you'll be denied

5. **Test Audit Logging:**
   - As admin, click "Audit Logs"
   - View all system activities (logins, data changes, etc.)
   - See IP addresses and timestamps of all actions

### Expected Behaviors

✓ Admin can view/edit/delete all data
✓ Pet owners can only view their own data
✓ Veterinarians can manage treatments
✓ All activities are logged
✓ Session expires after inactivity
✓ SQL injection attempts are prevented
✓ Passwords are encrypted with bcrypt

---

## Troubleshooting

### Issue: "Can't connect to database"

**Solution:**
1. Verify MySQL is running:
   - Windows: Check Services (mysql80 or similar)
   - macOS: `brew services list`
   - Linux: `sudo systemctl status mysql`
2. Check database credentials in `config/config.php`
3. Verify database `vet_clinic` exists:
   \`\`\`bash
   mysql -u root -p -e "SHOW DATABASES;"
   \`\`\`

### Issue: "Port 8000 already in use"

**Solution:**
Use a different port:
\`\`\`bash
php -S localhost:8001
\`\`\`
Then access at `http://localhost:8001/public/login.php`

### Issue: "Parse error in PHP file"

**Solution:**
1. Check for syntax errors in VSCode (red squiggly lines)
2. Verify all `<?php` tags are properly closed with `?>`
3. Check for missing semicolons at end of statements

### Issue: "Session not working / Always redirected to login"

**Solution:**
1. Clear browser cookies:
   - Right-click → Inspect → Application → Cookies → Delete
2. Clear browser cache
3. Restart PHP server
4. Login again

### Issue: "PHP: command not found"

**Solution:**
PHP is not in your system PATH:
1. Install PHP properly (follow PHP Setup section)
2. Add PHP folder to system PATH environment variable
3. Restart terminal/command prompt
4. Test: `php -v`

### Issue: "Access denied for user 'root'@'localhost'"

**Solution:**
1. Verify MySQL root password is correct in `config/config.php`
2. Reset MySQL root password:
   - Windows: Use MySQL Installer
   - macOS/Linux: Run `mysql_secure_installation`

### Issue: "mysqli extension not found"

**Solution:**
1. Check if mysqli is enabled in `php.ini`
2. Uncomment: `;extension=mysqli` → `extension=mysqli`
3. Restart PHP server

---

## Security Notes

Before deploying to production:

1. **Change default passwords:**
   - All test accounts should be deleted
   - Create new admin accounts with strong passwords

2. **Update config.php:**
   - Use environment variables for sensitive data
   - Never commit credentials to version control

3. **Enable HTTPS:**
   - Get SSL certificate
   - Configure web server for HTTPS only

4. **Database Backups:**
   - Set up regular automated backups
   - Test backup restoration

5. **Access Logs:**
   - Monitor audit_log table regularly
   - Set up alerts for suspicious activities

---

## Next Steps

1. Explore the API endpoints in `API_DOCUMENTATION.md`
2. Customize the system for your veterinary clinic
3. Add your clinic's branding and styling
4. Set up automated backups
5. Deploy to production environment

For additional support, refer to:
- PHP Documentation: https://www.php.net/manual/
- MySQL Documentation: https://dev.mysql.com/doc/
- VSCode Documentation: https://code.visualstudio.com/docs
