PATCH README

This patch file contains CREATE TABLE IF NOT EXISTS and ALTER TABLE ADD COLUMN IF NOT EXISTS
statements to help align your database schema with the application's expectations.

Important steps before applying
1) BACKUP your database. Example (Windows cmd.exe):
   mysqldump -u root -p cwmsdb > C:\backup\cwmsdb_backup.sql

2) Review `patch_schema.sql` carefully. It is intended to be conservative, but you should verify types and defaults match your needs.

How to apply (Windows cmd.exe)
1) Open cmd.exe as a user that can run `mysql`.
2) Run (you will be prompted for the MySQL password):

   mysql -u root -p cwmsdb < "C:\laragon\www\Car-wash\SQL File\patch_schema.sql"

If the `cwmsdb` database does not exist, first create/import the canonical dump:

   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS cwmsdb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root -p cwmsdb < "C:\laragon\www\Car-wash\SQL File\cwmsdb.sql"

Windows: run-patch batch helper
1) I've added a small helper `run_patch.bat` to the project root that:
   - prompts for MySQL user and database name (defaults shown),
   - creates a local SQL backup file in the project folder, and
   - applies `SQL File\patch_schema.sql` to the chosen database.

2) To use it:
   - Open `cmd.exe` and change to the project directory:

     cd /d C:\laragon\www\Car-wash

   - Run the batch:

     run_patch.bat

   - The script will ask for the MySQL username and database name and will prompt for the password when running `mysqldump` and `mysql`.

Notes
- `ADD COLUMN IF NOT EXISTS` and `CREATE TABLE IF NOT EXISTS` are used to reduce risk of errors when re-running the file.
- Some MySQL/MariaDB versions may not support `IF NOT EXISTS` on indexes or some ALTER forms; if you see syntax errors, run the failing statement manually after adapting it (or tell me the error and I'll adjust).
- After applying, reload the app and check `logs/error.log` for remaining errors.

What I can do next
- If you want, I can update the patch to prefer changing code instead of DB (i.e., update queries).
- I can generate a second script to migrate existing data (for example copying values between differently named columns).
- I can recreate `scripts/check_db.php` to validate the schema after you run the patch and paste the output.

Please run `run_patch.bat` and paste any errors or `logs/error.log` here if you want me to continue troubleshooting.
