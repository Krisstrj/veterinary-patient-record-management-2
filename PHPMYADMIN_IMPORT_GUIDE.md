# How to Import SQL File into phpMyAdmin

## Prerequisites
- phpMyAdmin installed and running
- MySQL server is running
- The SQL files from the project downloaded

---

## Step 1: Access phpMyAdmin

1. Open your web browser
2. Go to `http://localhost/phpmyadmin`
   - If running on different port/server, adjust the URL accordingly
3. You should see the phpMyAdmin interface
4. Login with your MySQL credentials (default is usually root/no password or root/root)

---

## Step 2: Create a New Database

1. On the left sidebar, look for **"New"** button at the bottom
   - OR click on the **"Databases"** tab at the top
2. Enter a database name: `veterinary_clinic`
3. Select collation: **utf8mb4_unicode_ci**
4. Click **"Create"**
5. You should see a success message

---

## Step 3: Import the Database Schema

### Method 1: Using the Import Tab (Recommended)

1. Click on your newly created database: **veterinary_clinic**
2. Click on the **"Import"** tab at the top
3. Under **"File to import"**, click **"Choose File"**
4. Navigate to and select: `config/database.sql`
5. Make sure these settings are correct:
   - **File charset:** utf8
   - **Format:** SQL
   - Leave other options as default
6. Click **"Import"** button at the bottom
7. Wait for the import to complete (you should see a green success message)

### Method 2: Manual Upload

If the file is too large:

1. Click on the **"SQL"** tab
2. Open `config/database.sql` in a text editor
3. Copy all the SQL code
4. Paste it into the SQL editor in phpMyAdmin
5. Click **"Go"** to execute

---

## Step 4: Verify the Database Structure

1. In the left sidebar, you should see your database **veterinary_clinic**
2. Expand it by clicking the **"+"** icon
3. You should see these tables:
   - `owners`
   - `animals`
   - `appointments`
   - `treatments`
   - `prescriptions`
   - `veterinarians`
   - `system_users`
   - `audit_log`
   - `login_history`

4. Click on any table to view its structure and verify it imported correctly

---

## Step 5: Import Sample Data

1. Go back to the **"Import"** tab
2. Select: `config/seed_data.sql`
3. Click **"Import"**
4. Wait for completion

---

## Step 6: Verify Sample Data

1. In the left sidebar, expand the database
2. Click on a table like **"system_users"**
3. Click the **"Browse"** tab to see sample data
4. You should see rows of data:
   - Admin user
   - Veterinarian user
   - Pet owner user
   - etc.

---

## Step 7: Update Password Hashes (IMPORTANT!)

The sample data includes plain text passwords for testing. Before production:

1. Click on the **"system_users"** table
2. Click **"Browse"** tab
3. For each user, click the edit (pencil) icon
4. Generate a bcrypt hash using an online tool or PHP:
   \`\`\`php
   <?php
   echo password_hash('your_password', PASSWORD_BCRYPT);
   ?>
   \`\`\`
5. Replace the password field with the hash
6. Click "Go" to save

---

## Troubleshooting

### Error: "Access denied for user 'root'@'localhost'"
- Make sure MySQL is running
- Verify your username and password in phpMyAdmin login
- Check if you're using the correct localhost/port

### Error: "The file is not allowed to be uploaded"
- Your phpMyAdmin upload size limit is too small
- Use Method 2 (SQL tab) to paste the code instead
- Or increase the upload limit in `php.ini`: `upload_max_filesize = 50M`

### Error: "Database already exists"
- You already created the database
- Drop the existing database and try again, OR
- Use a different database name

### Import appears to hang
- Very large files may take time
- Try Method 2 (manual copy-paste)
- Check your MySQL error log

### Tables exist but no data shows
- You forgot to run `seed_data.sql`
- Run it using the Import tab
- Browse the tables to verify

---

## Test Credentials After Setup

Once imported, you can login with:

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@clinic.com | admin123 |
| Veterinarian | vet1@clinic.com | vet123 |
| Pet Owner 1 | owner1@clinic.com | owner123 |
| Pet Owner 2 | owner2@clinic.com | owner123 |

---

## Next Steps

1. Start your PHP development server (if not already running)
2. Navigate to `http://localhost:8000/public/login.php`
3. Test login with the credentials above
4. Verify role-based access works correctly

---

## Database Backup

To backup your database in phpMyAdmin:

1. Click on your database: **veterinary_clinic**
2. Click **"Export"** tab
3. Select **"SQL"** format
4. Click **"Go"**
5. Save the file to your computer

---

## Additional Resources

- phpMyAdmin Manual: https://docs.phpmyadmin.net/
- MySQL Documentation: https://dev.mysql.com/doc/
- Bcrypt Generator: https://www.php.net/manual/en/function.password-hash.php
