# CirculAPU

CirculAPU is a sustainability and circular-economy web application developed for the Asia Pacific University (APU) community. It helps users list reusable items, borrow available assets, participate in sustainability missions, earn EcoPoints, unlock badges, and redeem rewards.

## Technology

- PHP 8.1 or later
- MySQL or MariaDB
- Apache HTTP Server
- HTML, CSS, and JavaScript
- PHPMailer for email-related features

CirculAPU runs on EDEN for production. XAMPP is supported for local development.

## EDEN deployment

The production site runs at [circulapu.zolstice.me](https://circulapu.zolstice.me/). Cloudflare Tunnel sends requests to Caddy on EDEN. Caddy routes this hostname to the CirculAPU directory served by the `eden-apache` Docker container. PHP connects to the `circulapu_db` database on `eden-mariadb` over the Docker network.

| Component | Location |
| --- | --- |
| GitHub repository | [solis016100/CirculAPU](https://github.com/solis016100/CirculAPU) |
| EDEN source checkout | `~/eden-src/CirculAPU` under the deployment user's home directory |
| Live application on EDEN | `/srv/eden/projects/www/CirculAPU` |
| Live application in Apache | `/var/www/html/CirculAPU` |
| Deployment script | `/opt/eden/scripts/deploy-circulapu.sh` |
| Deployment log | `/var/log/circulapu-deploy.log` |

Push code to GitHub to deploy it. EDEN checks for updates every minute, pulls changes into the source checkout, and copies them to the live directory. The script preserves the live database configuration, uploads, and installed dependencies. Import database changes and update PHP dependencies separately. Files removed in Git need to be removed from the live directory separately.

## User roles

- **Member** — lists and borrows assets, joins missions, submits evidence, earns EcoPoints and badges, redeems rewards, and submits reports.
- **Manager** — reviews asset submissions, manages categories and transactions, handles borrowed assets, and reviews reports.
- **Auditor** — manages missions, rewards, achievement badges, verification records, and redemption history.
- **Admin** — manages users and tiers, views analytics and system logs, handles queued reports, and can preview other roles in read-only simulation mode.

After login, `dashboard.php` sends each user to the dashboard for their assigned role.

## Local installation

1. Install XAMPP with PHP 8.1 or later.
2. Place the project in `C:\xampp\htdocs\CirculAPU`.
3. Start **Apache** and **MySQL** from the XAMPP Control Panel.
4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Import `circulapu_db.sql`. The script creates and populates the `circulapu_db` database.
6. In `db.php`, set the database host to `localhost` and the database name to `circulapu_db`. Use your local MySQL account.
7. Open `http://localhost/CirculAPU/`.

The root URL redirects to `login.php`. New member accounts can be created through `signup.php`.

## Project structure

```text
CirculAPU/
├── Admin/                 Admin dashboard and administration features
├── Auditor/               Missions, rewards, badges, and verification
├── Manager/               Asset, category, transaction, and report handling
├── Members/               Marketplace and member-facing features
├── PHPMailer/             Email delivery library
├── assets/                Shared images and front-end assets
├── uploads/               User-uploaded asset, report, and submission files
├── circulapu_db.sql       Database schema and seed data
├── db.php                 Shared database connection
├── dashboard.php          Role-based dashboard router
├── index.php              Entry-point redirect
├── login.php              Authentication page
├── signup.php             Member registration page
└── style.css              Shared application styles
```

## Main features

- Account registration, login, password reset, and profile management
- Role-based authentication and dashboards
- Reusable-item marketplace and asset listing workflow
- Borrowing requests, approvals, returns, and transaction tracking
- Sustainability missions and evidence submission
- EcoPoints, membership tiers, achievement badges, and rewards
- Notifications and activity records
- User reports and management review workflows
- Administrative analytics, user management, and system logging
- Read-only role simulation for administrators
- Responsive layouts for desktop and mobile use

## Email configuration

Signup and password reset use PHPMailer. EDEN provides the `eden-mail` SMTP relay on port `587` on the internal Docker network. Configure PHPMailer for the deployment in server-side configuration. For local development, use your own SMTP configuration. Keep mail credentials outside the repository.

## Upload permissions

The web server must have write access to `uploads/` and its subdirectories. Back up uploaded files separately from the source code.

## Troubleshooting

- **Database connection failed** — On EDEN, check that `eden-mariadb` is running and the live `db.php` points to `circulapu_db`. For XAMPP, check your local MySQL service and account settings.
- **Page or static asset fails to load** — Check the requested URL and capitalization. On EDEN, confirm Apache can read the files and traverse their directories. After reproducing the error, inspect `sudo docker logs --tail 30 eden-apache`.
- **Uploads fail** — Check PHP upload limits and Apache's write access to `uploads/`.
- **Email is missing** — Check CirculAPU's mail configuration and the EDEN mail relay logs.
- **A GitHub push is missing from the live site** — Check `/var/log/circulapu-deploy.log` on EDEN.

## License

No license file is currently included. Unless the project owners specify otherwise, all rights are reserved.