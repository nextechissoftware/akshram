# Akshram Educare — website

School affiliation & education consultancy website (PHP 8 + MySQL) with an admin panel:
enquiries, services, board updates, FAQs, team, testimonials, newsletter, chatbot and homepage/branding settings.

## Go live on Hostinger

1. hPanel > Databases > MySQL Databases: create a database and user, note the name, user and password.
2. hPanel > Advanced > Git: deploy this repository (branch `main`) into `public_html`.
3. In File Manager copy `config/config.local.example.php` to `config/config.local.php` and enter the database details.
4. Open `https://your-domain/setup.php` once. It creates all tables, demo content and the admin account.
5. Log in at `https://your-domain/admin/` and **change the default admin password immediately** (Profile page).
6. Admin > Settings / Homepage & Branding: set the real phone, address, email, stats, team and photos.
7. Admin > Email settings: add SMTP details so enquiry alerts and newsletters are sent.

`config/config.local.php`, `config/installed.lock` and uploaded files are not tracked, so later deploys do not overwrite them.

## Run locally

Any PHP 8 + MySQL stack (XAMPP, Docker). Put the folder in the web root, check `config/config.php`, open `setup.php`.
