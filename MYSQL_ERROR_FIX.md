# MySQL Error #1030 - Fix Guide

## Error Description
\`\`\`
Got error 176 "Read page with wrong checksum" from storage engine Aria
\`\`\`

This error occurs when:
1. MySQL/MariaDB detects corrupted database files
2. Role-based permissions syntax incompatible with your MySQL version
3. Storage engine (Aria/MyISAM) has issues
4. Database was not properly shut down

## Solutions (Try in Order)

### Solution 1: Clear and Restart MySQL (QUICK FIX)

**Step 1:** Open phpMyAdmin → Go to "SQL" tab

**Step 2:** Run this command:
\`\`\`sql
CHECK TABLE mysql.user;
REPAIR TABLE mysql.user;
\`\`\`

**Step 3:** Restart MySQL service:
- **Windows:** Open Services → Find MySQL → Restart
- **Mac:** Terminal → `brew services restart mysql`
- **Linux:** Terminal → `sudo service mysql restart`

### Solution 2: Drop Database and Recreate (RECOMMENDED)

**Step 1:** Open phpMyAdmin

**Step 2:** Go to "Databases" tab

**Step 3:** Find `vet_clinic` database → Click "Drop" → Confirm deletion

**Step 4:** Create new database:
- Click "New" in left sidebar
- Name: `vet_clinic`
- Collation: `utf8mb4_unicode_ci`
- Click "Create"

**Step 5:** Now import the **FIXED** SQL file (see below)

### Solution 3: Use Simplified SQL File

We've created a **simplified version** that doesn't use MySQL 8.0+ role features. Use this file instead.

### Solution 4: Manual Database Creation

If imports keep failing, create tables manually:

**Step 1:** Open phpMyAdmin → SQL tab

**Step 2:** Copy and paste tables one at a time from the simplified schema

**Step 3:** Start with OWNERS table, then ANIMALS, etc.

## How to Use the Fixed SQL Files

1. Use `config/database_simplified.sql` instead of `config/database.sql`
2. Remove any existing `vet_clinic` database first
3. Create fresh database `vet_clinic`
4. Import the simplified SQL file
5. Then import `config/seed_data_simplified.sql`

## Prevention Tips

- Always "Stop" MySQL properly before shutting down computer
- Use phpMyAdmin regularly to backup your database
- Don't force close phpMyAdmin or MySQL during queries
- Check MySQL error logs for warnings

## If Still Having Issues

1. Check MySQL version: phpMyAdmin → Home → MySQL version
2. If version < 8.0, definitely use simplified files
3. Contact support with your MySQL version number
4. Provide error log contents from MySQL
