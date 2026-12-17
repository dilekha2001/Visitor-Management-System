# Avenford Engineering Visitor Management System

A PHP and MySQL portfolio demo for a fictional engineering company. Staff can register visitors, notify their hosts, issue printable barcode passes, and record checkouts.

## Local setup (XAMPP)

1. Place this project folder under `C:\xampp\htdocs\` and start Apache and MySQL.
2. Copy `guestway_demo.sql` to `guestway_demo.local.sql`, replace `REPLACE_WITH_LOCAL_DB_PASSWORD` with a password of your choice, and import the local copy in phpMyAdmin as a database administrator. It creates the local `guestway_demo` database with fictional records.
3. Copy `db.example.php` to `db.php` and set the same database password.
4. Open `http://localhost/KCL_VMS%20-%20Copy/` if you kept the current folder name. Sign in with a demo username and password from the SQL file comments.

## Demo workflow

1. As an administrator or security officer, register a visitor and select an active staff host.
2. Open **Issue visitor pass** to print the pass. Its barcode contains the visitor code.
3. In **Visitor Records**, scan or type the code into **Find by pass barcode**, then select **Check out**.
4. Open **Reports** to review visits by date, or **Audit log** as an administrator to review recorded actions.

## Portfolio media

- [Dashboard screenshot](Docs/Avenford-dashboard.png)




https://github.com/user-attachments/assets/77d80868-c35f-4d43-940f-4345f416ef81

