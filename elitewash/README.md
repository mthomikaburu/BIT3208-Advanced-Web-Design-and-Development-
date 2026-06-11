# Elitewash

A PHP/MySQL car wash booking system with client-facing booking and admin dashboard with analytics.

## Features

- Client booking form with service selection
- Admin dashboard with bookings management
- Analytics charts (service popularity, daily activity, peak hours)
- Invoice generation with print support
- Company settings (name, slogan, logo)

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- PDO extension enabled
- Web server (Apache/Nginx)

## Setup

1. Clone the repository
2. Copy `.env.example` to `.env` and update database credentials
3. Import the database schema:
   ```
   mysql -u root -p < carwash.sql
   ```
4. Configure your web server to point to the project directory
5. Ensure the `admin/uploads/` directory is writable for logo uploads

## Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| DB_HOST | Database host | localhost |
| DB_NAME | Database name | carwash |
| DB_USER | Database user | root |
| DB_PASS | Database password | |
| ADMIN_USERNAME | Admin login username | admin |
| ADMIN_PASSWORD | Admin login password | 1234 |

## Default Admin Credentials

- Username: `admin`
- Password: `1234`

Change these in `.env` after first login.

## Project Structure

```
elitewash/
├── index.php              # Client homepage
├── booking.php            # Booking API endpoint
├── script.js              # Frontend JavaScript
├── style.css              # Main stylesheet
├── carwash.sql            # Database schema
├── .env.example           # Environment template
├── .env                   # Actual config (not in git)
├── .gitignore
└── admin/
    ├── admin_dashboard.php
    ├── admin_login.php
    ├── auth.php
    ├── db_connect.php
    ├── db.php
    ├── settings.php
    ├── edit_booking.php
    ├── delete_booking.php
    ├── invoice.php
    ├── logout.php
    ├── style.css
    └── uploads/           # Logo uploads (not in git)
```

## Security Notes

- The `.env` file contains sensitive credentials and is excluded from version control
- Never commit `.env` to the repository
- Change default admin credentials immediately after deployment
- Error messages are sanitized to avoid leaking internal details
- SQL injection is prevented via PDO prepared statements
