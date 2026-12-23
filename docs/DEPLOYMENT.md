# Deployment guide

Requirements: **PHP 8.0+** with `pdo_mysql` (and `curl` for the optional online AI assistant), **MySQL 5.7+ / MariaDB 10.3+**, and Apache or Nginx.

## 1. Local development (XAMPP / WAMP / MAMP)

1. Copy the project folder into `htdocs` (XAMPP) or `www` (WAMP) as `library-management-system`.
2. Start **Apache** and **MySQL** from the control panel.
3. Import the database, either with phpMyAdmin (**Import**, choose `database/schema.sql`, then optionally `database/seed.sql`) or from the terminal:
   ```bash
   mysql -u root < database/schema.sql
   mysql -u root < database/seed.sql
   ```
4. Open <http://localhost/library-management-system>. If you used a different folder name or port, copy `config/local.example.php` to `config/local.php` and set `LMS_BASE_URL`.

If you see *"Database connection failed"*, check `DB_USER`, `DB_PASS` and `DB_NAME` in `config/local.php`.

## 2. PHP built-in server (quickest test)

```bash
export LMS_BASE_URL=http://localhost:8000
export DB_USER=root DB_PASS=
php -S localhost:8000
```

## 3. Docker

```bash
docker compose up --build        # first run creates the database from database/schema.sql + seed.sql
docker compose down              # stop (data is kept in a volume)
docker compose down -v           # stop and delete all data
```

The app is served on <http://localhost:8080>. Set `OPENROUTER_API_KEY` in `docker-compose.yml` (or an `.env` file next to it) to enable the online AI assistant.

## 4. Shared hosting (cPanel and similar)

1. In cPanel create a MySQL database and user, and grant the user all privileges on it.
2. Import `database/schema.sql` with phpMyAdmin. **Remove the first two lines** that `CREATE DATABASE` / `USE library_v2` if your host forces a prefixed database name, then select your database before importing. Skip `seed.sql`.
3. Upload the project files (FTP or File Manager) to `public_html` or a sub-folder.
4. Create `config/local.php` from `config/local.example.php` with your host's database name, user, password and your site URL (`https://...`).
5. Make `uploads/resources/` writable (permission 755, or 775 if uploads fail).

## 5. Production checklist

- [ ] Serve over **HTTPS** (session cookies are then marked `Secure` automatically) and set `LMS_BASE_URL` to the `https://` address.
- [ ] **Do not import `seed.sql`.** Create your own admin account instead:
  ```sql
  INSERT INTO users (role_id, full_name, username, email, password_hash)
  VALUES ((SELECT id FROM roles WHERE name='admin'), 'Your Name', 'youradmin', 'you@example.com', '<hash>');
  ```
  Generate `<hash>` with `php -r "echo password_hash('your-strong-password', PASSWORD_DEFAULT);"`.
- [ ] If you did import the demo data, change or delete the `admin`, `librarian`, `riya` and `aman` accounts.
- [ ] Use a dedicated database user with privileges on this database only (not `root`).
- [ ] Set `display_errors = Off` and `log_errors = On` in `php.ini`.
- [ ] Keep `config/local.php` out of version control (already in `.gitignore`) and never commit API keys.
- [ ] Confirm uploaded files cannot be fetched directly: `uploads/.htaccess` denies access on Apache (needs `AllowOverride All`); on Nginx add `location /uploads/ { deny all; }`. Study material is delivered through `download.php`, which requires a login.
- [ ] Back up the database regularly: `mysqldump -u USER -p library_v2 > backup.sql`.
- [ ] Run **Admin, Notifications, Generate** daily (or call it from a scheduled task) to create due-soon and overdue reminders.

## Troubleshooting

| Symptom | Likely cause |
|---|---|
| Blank page or HTTP 500 | PHP error: check the Apache/PHP error log |
| Redirects to a wrong URL after login | `LMS_BASE_URL` does not match how you open the site |
| `could not find driver` | Enable the `pdo_mysql` extension in `php.ini` |
| CSS missing | `LMS_BASE_URL` wrong or has a different folder name |
| Upload fails | `uploads/resources/` is not writable by the web server user |
