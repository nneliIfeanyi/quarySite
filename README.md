# Event Registration Portal

This is a simple online event registration portal built with PHP (procedural style), MySQL (PDO), and Bootstrap 5+.

## Features

- Responsive registration experience with event details, step progress, and client/server validation.
- Photo upload functionality.
- Stores registration data in a MySQL database.
- Generates unique registration tags as downloadable TCPDF PDFs.
- Admin-managed event CRUD with one admin-selected current registration event.
- Per-day attendance tracking for multi-day events only.
- Admin dashboard for viewing, searching, and filtering registrants by event.
- Refreshed responsive visual design across the registration flow and admin event tools.
- Database-backed admin accounts with password hashes and three-day idle sessions.

## Setup Instructions

### 1. Project Structure

Ensure your project has the following directory structure:

```
event_registration/
├── index.php                 # Registration form
├── process_registration.php  # Handles form submission and PDF generation
├── admin/
│   ├── index.php             # Admin login page
│   ├── view_registrations.php  # Admin dashboard
│   └── logout.php            # Admin logout
├── includes/
│   ├── db_connect.php        # PDO MySQL connection
│   └── config.php            # Application settings
├── tcpdf/                    # TCPDF library (manual installation required)
├── uploads/                  # Uploaded photos
└── tags/                     # Generated registration PDFs
```

### 2. Database Setup

1.  **Create a database and import the schema:**
    Create `event_registration_db`, then import the `event_registration.sql` file into it using phpMyAdmin or the MySQL command line:

    ```bash
    mysql -u your_username -p -e "CREATE DATABASE event_registration_db"
    mysql -u your_username -p event_registration_db < event_registration.sql
    ```
    Replace `your_username` with your MySQL username. You will be prompted for your password. For an existing database, use its name in the import command and set `DB_NAME` to the same value.

### 3. Configure database environment variables

Copy `.env.example` to `.env` in the project root and set your MySQL credentials there. The local `.env` file is ignored by Git and must not be committed.

On Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in `.env`. For a standard local XAMPP installation, the MySQL user is often `root` with an empty password; use that only if it matches your local MySQL configuration. Leave `ADMIN_SETUP_KEY` blank until you are ready to create the first admin.

For an existing database, set `DB_NAME` to that database's name and run the supplied SQL against it. It adds the `event` and `year` columns if needed; existing rows receive blank values for those fields, so backfill them with the correct historical values if you need them included in event/year filters.

### 4. Manage events

After signing in, use **Events** in the admin area to create or edit events and select the one current event that accepts public registrations. Event IDs are assigned automatically; names, themes, dates, venues, and registration windows are stored in MySQL. Existing registration records keep their original tags and details.

The **Attendance** page records attendance by event day only for events lasting more than one day. Downloading a registration tag does not record attendance.

### Existing database migration

Back up the production database before applying `event_registration.sql`. The schema is designed to add the event tables and `event_id`, create a current event from the existing event settings, and associate existing registrants by their stored legacy event abbreviation and year. Event IDs are the event identity for new records; abbreviations are retained only for migration compatibility with historical registrations. The migration keeps existing registrant and legacy attendance rows; legacy attendance is not converted into per-day records because its source data does not identify a day. Verify table counts and event associations before deploying application files.

### 5. Install TCPDF (Manual)

1.  Download the latest TCPDF library from the official website: [https://tcpdf.org/download/](https://tcpdf.org/download/)
2.  Extract the contents of the downloaded ZIP file directly into the `event_registration/tcpdf/` directory.
    Ensure that `tcpdf.php` is located directly under `event_registration/tcpdf/`.

### 6. Run the Application (XAMPP)

1.  Place the entire `event_registration` folder inside your XAMPP's `htdocs` directory.
2.  Start Apache and MySQL services from the XAMPP control panel.
3.  Open your web browser and navigate to `http://localhost/event_registration/` to access the registration form.

### 7. Create the first admin account

1. Apply `event_registration.sql` to install the `admin_users` table.
2. Generate a one-time setup key, for example with `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`, and put it in `.env` as `ADMIN_SETUP_KEY=<generated-value>`.
3. Open `/admin/setup.php`, enter that setup key, then choose an admin username and a password of 12–72 characters. The password is stored as a `PASSWORD_DEFAULT` hash.
4. After the first account is created, remove `ADMIN_SETUP_KEY` from `.env`. First-admin setup is disabled once an admin row exists.

Admin sessions use secure, HTTP-only, SameSite=Lax cookies and expire after three days of inactivity. Sign in again after that period.

### 8. Admin Access

To access the admin dashboard, navigate to `http://localhost/event_registration/admin/`.
Sign in with the admin account created above. There are no built-in default admin credentials.
To test the MySQL connection and verify the required tables, open `admin/health.php` directly while signed in as an admin. It is intentionally not linked in the admin navigation.
