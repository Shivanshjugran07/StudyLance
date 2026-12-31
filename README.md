# StudyLance

A web-based freelancing and collaboration platform designed for students, built with PHP, SQL, HTML, CSS, JavaScript, and PHPMailer.

## Overview

StudyLance enables clients, freelancers, and administrators to manage academic and project-based work through structured dashboards, proposal workflows, real-time messaging, virtual meeting rooms, and transactional email verification.

## Key Features

- **Role-Based Dashboards:** Dedicated interfaces for clients (`client_dashboard_new.php`), freelancers (`freelancer_dashboard_new.php`), and administrators (`admin_dashboard_new.php`).
- **Project & Proposal Lifecycle:** End-to-end workflows for job creation, proposal submission, acceptance, and completion (`post_job_new.php`, `send_proposal_new.php`, `accept_proposal.php`, `complete_project.php`).
- **Messaging & Notifications:** Conversation threads, real-time chat endpoints, typing indicators, read receipts, and API-driven notifications (`messages_new.php`, `freelancer_messages.php`, `realtime_chat.php`, `notifications_api.php`).
- **Meeting Management:** Built-in meeting rooms and scheduling views (`meeting_room.php`, `meetings_dashboard.php`).
- **Email & Verification:** SMTP and cURL-based mail transport utilities with verification and template support (`PHPMailer/`, `src/`, `verify_email.php`, `email_templates.php`).

## Repository Structure

- `PHPMailer/` & `src/` — Mailer classes and SMTP/cURL transport implementations
- `database_setup.sql` & `database_infinityfree.sql` — Schema definitions and environment-specific SQL scripts
- `config.php`, `database.php`, `email_config.php` — Application and mail configuration files
- `*.php`, `index.html`, `script.js`, `style.css` — Application views, AJAX/API handlers, scripts, and stylesheets

## Local Setup (XAMPP)

1. Place the project directory under your web root (for example, `C:\xampp\htdocs\studylance`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Import `database_setup.sql` (or `database_infinityfree.sql` for hosted MySQL deployments) via phpMyAdmin.
4. Configure database and SMTP parameters using environment variables or non-production placeholders.
5. Access the application at `http://localhost/studylance/`.

## Security & Configuration

- Do not commit live API keys, SMTP app passwords, or production database credentials to public repositories.
- Use `.env` files or local-only overrides (excluded via `.gitignore`) for secrets, and rotate any credentials that are ever exposed.
