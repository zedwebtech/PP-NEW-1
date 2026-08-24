# U Code — Admin Panel Package

Central admin: view leads & chats, device/location details, company & Gmail SMTP
settings, and manage Connected Sites. All main-website packages report here.

## Requirements
- PHP 8.1+ with `pdo_sqlite` enabled.

## Setup
1. Upload the whole folder to your admin domain's web root.
2. Open `.env` and set:
   - `ADMIN_EMAIL` / `ADMIN_PASSWORD` — your admin login (change these!).
   - `UNIVERSAL_CODE` — a shared secret. Use the SAME value in every main-website package.
   - Leave `ADMIN_URL` empty.
3. Visit `/admin/login.php` and log in.
4. Go to **Connected Sites**, note the universal code, and add each website's domain.

## Connecting a website
- Put the same `UNIVERSAL_CODE` in the main-website package's `.env` and set its `ADMIN_URL`
  to this admin's URL.
- Upload that main-website package to its domain.
- Add the domain here → it auto-verifies. Green = connected, Red = code not found.

A local SQLite database is created automatically on first run under `data/`.

## Database management (`schema.sql`)
This project ships with `schema.sql` for full/partial resets:

- **Fresh database (drop + recreate all tables):**
  ```
  rm -f data/app.db && sqlite3 data/app.db < schema.sql
  ```
- **Erase chats + leads only (keep settings & admins):**
  ```
  sqlite3 data/app.db "DELETE FROM messages; DELETE FROM conversations;"
  ```
- **Delete a single chat from the UI:** click the red **trash-can** icon in
  front of any row in *Admin → Chat*. A confirm dialog is shown before delete.

More ready-to-use snippets (erase leads only / chats only / a single id /
nuke everything) live at the bottom of `schema.sql`.
