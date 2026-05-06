# Kimiru Solutions

A simple PHP + MySQL web app for tracking work logs across multiple clients.

## Run it (XAMPP)

1. **Start XAMPP.** Open the XAMPP Control Panel and click **Start** next to **Apache** and **MySQL**. Both should turn green.
2. **Open the app.** Go to: <http://localhost/KimiruSolution/>
3. **First-run installer.** You'll be redirected to `install.php`. Fill in:
   - Admin email (e.g. `you@example.com`)
   - Your name
   - A password (8+ chars)
   - Check "Load demo clients & services" if you want sample data
4. Click **Install**.
5. **Sign in** with the email + password you just set.
6. **Delete `install.php`** from `C:\xampp\htdocs\KimiruSolution\` for security.

That's it.

## What's inside

```
KimiruSolution/
├── README.md
├── config.php           ← edit DB credentials here if you've changed XAMPP defaults
├── install.php          ← one-time installer (delete after running)
├── style.css
├── index.php            ← entry point
├── login.php
├── logout.php
├── dashboard.php        ← home after sign-in: KPIs + recent activity
├── log.php              ← the main "log work" form
├── logs.php             ← list of past logs (filterable)
├── clients.php          ← admin-only: manage clients
├── services.php         ← admin-only: manage services + dynamic fields
├── includes/
│   ├── db.php
│   ├── auth.php
│   ├── helpers.php
│   ├── layout_header.php
│   └── layout_footer.php
└── sql/
    ├── schema.sql       ← run automatically by install.php
    └── seed.sql         ← demo data, optional
```

## Defaults

`config.php` is preconfigured for XAMPP:

| Setting | Value |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_NAME` | `kimiru` (created automatically by the installer) |
| `DB_USER` | `root` |
| `DB_PASS` | (empty) |

If you've set a MySQL root password in XAMPP, edit `DB_PASS` in `config.php` to match.

## Roles

- **admin** — sees everything, manages clients and services
- **team** — sees their own logs, can log work for active clients

The installer creates one admin. Add more users later through phpMyAdmin (or build a "users" page in the next iteration).

## Common issues

**Can't reach localhost.** Apache isn't running. Open the XAMPP Control Panel and start it.

**Installer says "Connection refused".** MySQL isn't running. Start it from the XAMPP Control Panel.

**Installer says "Access denied for user 'root'".** You have a MySQL root password. Edit `config.php`'s `DB_PASS` line, save, refresh.

**Page is blank.** Open `config.php` and set `display_errors` to `1`. You'll see the actual PHP error in the browser.

**Forgot admin password.** Re-visit `install.php` (re-create the file from `sql/` if you deleted it) and use the same email — it'll update the password instead of erroring.

## Adding a team member (until we build the UI)

1. Generate a password hash: open <http://localhost/phpmyadmin/> → click **SQL** tab in any database → run:
   ```sql
   SELECT (SELECT '$2y$10$' AS x); -- placeholder; better to use this:
   ```
   Or simpler: open `install.php` in a text editor, find the line `password_hash($admin_password, PASSWORD_DEFAULT)`, and write a tiny script — or just run install.php with a different email to create another admin.
2. Easiest path: run `install.php` again with a new email — it creates another admin user.
3. To make that user a regular team member rather than admin: in phpMyAdmin, edit the row in the `users` table and change `role` from `admin` to `team`.

## What's next

Sensible features to add as you grow:
- "Manage users" page (so you stop using phpMyAdmin)
- "Change my password" page
- Per-client pricing models (fixed / commission / hybrid) — set on the client page
- Auto-generated monthly invoices
- A read-only client portal so your customers can see their own activity
