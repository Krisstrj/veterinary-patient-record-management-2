# Alternative SQL Import Methods

If phpMyAdmin import fails, use one of these alternative methods:

---

## Method 1: MySQL Command Line (Recommended)

### Step 1: Open Command Prompt/Terminal

**Windows:**
1. Search for "Command Prompt" or "Terminal"
2. Run as Administrator

**Mac:**
1. Applications → Utilities → Terminal

**Linux:**
1. Press Ctrl + Alt + T
2. Terminal window opens

### Step 2: Navigate to Your Project Directory

\`\`\`bash
cd C:\Users\YourName\Desktop\vet-clinic-system
\`\`\`

(Replace with your actual project path)

### Step 3: Import the Database

**First, create the database:**
\`\`\`bash
mysql -u root -p -e "CREATE DATABASE vet_clinic;"
\`\`\`

Enter your MySQL password when prompted.

**Then import the schema:**
\`\`\`bash
mysql -u root -p vet_clinic < config/database_simplified.sql
\`\`\`

**Then import the seed data:**
\`\`\`bash
mysql -u root -p vet_clinic < config/seed_data_simplified.sql
\`\`\`

### Step 4: Verify Import

\`\`\`bash
mysql -u root -p vet_clinic -e "SHOW TABLES;"
\`\`\`

Should display all tables: owners, animals, appointments, treatments, prescriptions, system_users, etc.

---

## Method 2: MySQL Workbench (Visual GUI)

### Step 1: Download MySQL Workbench

- If not installed: https://dev.mysql.com/downloads/workbench/
- Free and works on Windows, Mac, Linux

### Step 2: Connect to MySQL

1. Open MySQL Workbench
2. Double-click on "Local instance MySQL80" (or your version)
3. Enter password if prompted

### Step 3: Create Database

1. File → New Query Tab
2. Paste this command:
   \`\`\`sql
   CREATE DATABASE vet_clinic;
   \`\`\`
3. Click Execute (⚡ button)

### Step 4: Open SQL File

1. File → Open SQL Script
2. Select `config/database_simplified.sql`
3. Click Execute (⚡ button)
4. Wait for completion

### Step 5: Import Seed Data

1. File → Open SQL Script
2. Select `config/seed_data_simplified.sql`
3. Click Execute

### Step 6: Verify Tables

1. Click on `vet_clinic` database in left panel
2. Click refresh icon
3. Expand "Tables" folder
4. Should see all tables listed

---

## Method 3: DBeaver (Free Database Tool)

### Step 1: Install DBeaver

- Download: https://dbeaver.io/download/
- Free and open-source
- Works on Windows, Mac, Linux

### Step 2: Create Connection

1. File → New Database Connection
2. Select MySQL
3. Fill in:
   - Server Name: localhost
   - Username: root
   - Password: (your MySQL password)
4. Test Connection → Finish

### Step 3: Create Database

1. Right-click on connection → SQL Editor → New SQL Script
2. Enter:
   \`\`\`sql
   CREATE DATABASE vet_clinic;
   \`\`\`
3. Execute (Ctrl + Enter)

### Step 4: Import SQL Files

1. Right-click `vet_clinic` database
2. Select "Execute Script"
3. Choose `config/database_simplified.sql`
4. Wait for completion
5. Repeat for `config/seed_data_simplified.sql`

### Step 5: Refresh and Verify

1. Right-click `vet_clinic` → Refresh
2. Expand "Tables"
3. All tables should appear

---

## Method 4: Navicat (Premium Tool - Optional)

### Step 1: Download Navicat

- 14-day free trial: https://www.navicat.com/en/products/navicat-for-mysql
- Paid after trial (~$49/year)

### Step 2: Connect to MySQL

1. Open Navicat
2. Click "Connection" → "MySQL"
3. Fill in:
   - Connection Name: Local
   - Host: localhost
   - User: root
   - Password: (your MySQL password)
4. Click OK

### Step 3: Import Database

1. Double-click connection to connect
2. Right-click in left panel → New Database
3. Name: vet_clinic → OK
4. Right-click database → Run SQL File
5. Select `config/database_simplified.sql` → Open
6. Repeat for seed data

---

## Method 5: PHP Command Line Script (Automatic Import)

### Step 1: Create Auto-Import Script

Create file: `scripts/import_database.php`

\`\`\`php
<?php
// Auto Database Import Script

require_once '../config/config.php';

// Connect to MySQL
$conn = new mysqli($host, $user, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "[1/4] Connected to MySQL server\\n";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS vet_clinic;";
if ($conn->query($sql) === TRUE) {
    echo "[2/4] Database created or already exists\\n";
} else {
    die("Error creating database: " . $conn->error);
}

// Select database
$conn->select_db("vet_clinic");

// Read and execute schema file
$schema = file_get_contents('../config/database_simplified.sql');
$statements = array_filter(array_map('trim', explode(';', $schema)));

foreach ($statements as $statement) {
    if (!empty($statement)) {
        if ($conn->query($statement) === FALSE) {
            echo "Error: " . $conn->error . "\\n";
        }
    }
}
echo "[3/4] Database schema created\\n";

// Read and execute seed data
$seedData = file_get_contents('../config/seed_data_simplified.sql');
$seedStatements = array_filter(array_map('trim', explode(';', $seedData)));

foreach ($seedStatements as $statement) {
    if (!empty($statement)) {
        if ($conn->query($statement) === FALSE) {
            echo "Error: " . $conn->error . "\\n";
        }
    }
}
echo "[4/4] Seed data imported\\n";

// Verify
$result = $conn->query("SELECT COUNT(*) as count FROM system_users");
$row = $result->fetch_assoc();
echo "\\nSuccess! Found " . $row['count'] . " users in database\\n";

$conn->close();
?>
\`\`\`

### Step 2: Run from Command Line

\`\`\`bash
php scripts/import_database.php
\`\`\`

Wait for completion - should show all 4 steps completed.

---

## Method 6: Windows Batch Script (.bat)

### Step 1: Create Batch File

Create file: `import_database.bat`

\`\`\`batch
@echo off
echo Creating Veterinary Clinic Database...

REM Navigate to MySQL installation
cd C:\\xampp\\mysql\\bin

REM Create database
mysql -u root -p -e "CREATE DATABASE vet_clinic;"
echo Database created.

REM Import schema
mysql -u root -p vet_clinic < ..\\..\\..\\config\\database_simplified.sql
echo Schema imported.

REM Import seed data
mysql -u root -p vet_clinic < ..\\..\\..\\config\\seed_data_simplified.sql
echo Seed data imported.

REM Verify
mysql -u root -p -e "USE vet_clinic; SHOW TABLES;"

echo.
echo Import complete! Press any key to exit.
pause
\`\`\`

### Step 2: Run Batch File

1. Double-click `import_database.bat`
2. Enter MySQL password when prompted
3. Wait for completion

---

## Method 7: Docker Container (Advanced)

If you have Docker installed, create `docker-compose.yml`:

\`\`\`yaml
version: '3.8'
services:
  mysql:
    image: mysql:8.0
    container_name: vet_clinic_db
    environment:
      MYSQL_ROOT_PASSWORD: root123
      MYSQL_DATABASE: vet_clinic
    volumes:
      - ./config/database_simplified.sql:/docker-entrypoint-initdb.d/1-schema.sql
      - ./config/seed_data_simplified.sql:/docker-entrypoint-initdb.d/2-seed.sql
    ports:
      - "3306:3306"

  phpmyadmin:
    image: phpmyadmin
    container_name: vet_clinic_pma
    environment:
      PMA_HOST: mysql
      PMA_USER: root
      PMA_PASSWORD: root123
    ports:
      - "8081:80"
    depends_on:
      - mysql
\`\`\`

Run with:
\`\`\`bash
docker-compose up -d
\`\`\`

Access phpMyAdmin at: http://localhost:8081

---

## Comparison Table

| Method | Ease | Speed | Requirements | Best For |
|--------|------|-------|--------------|----------|
| MySQL CLI | Medium | Fast | Terminal | Developers, scripts |
| Workbench | Easy | Medium | Download | Beginners, debugging |
| DBeaver | Easy | Medium | Download | Cross-platform users |
| Navicat | Easy | Medium | $$ | Premium features |
| PHP Script | Medium | Fast | PHP installed | Automation |
| Batch File | Easy | Fast | Windows only | Windows users |
| Docker | Hard | Very fast | Docker installed | Production ready |
| phpMyAdmin | Very Easy | Slow | Web browser | Quick setups |

---

## Recommended Path

1. **First try:** MySQL Command Line (Method 1) - fastest, most reliable
2. **If that fails:** MySQL Workbench (Method 2) - visual alternative
3. **If still failing:** DBeaver (Method 3) - cross-platform GUI
4. **Last resort:** PHP auto-import script (Method 5) - diagnostic

---

## Quick Troubleshooting by Method

**"mysql is not recognized"** (Method 1)
- MySQL not in PATH
- Try: `C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysql.exe`

**"Access denied for user"** (Method 1)
- Wrong password
- Try without -p flag if no password set

**"Can't connect to server"** (Method 2, 3, 4)
- MySQL service not running
- Verify in Services or Activity Monitor

**"Script errors"** (Method 5)
- Check PHP is installed
- Verify config.php has correct credentials
