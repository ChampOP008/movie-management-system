<div align="center">

# 🎬 Movie Management & Ticket Booking System

**Full-Stack Cinema Reservation Platform with Admin Dashboard, Seat Selection & PostgreSQL**

[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-PDO-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker&logoColor=white)](./Dockerfile)

[Features](#-key-features) • [Database Setup](#-database-setup) • [Project Structure](#-project-structure) • [Cloud Deployment](#-cloud-deployment)

</div>

---

## 🎯 Overview

A complete full-stack **Movie Ticket Booking & Cinema Management System** built with **PHP (PDO)**, **PostgreSQL**, **HTML/CSS**, and **JavaScript**. Users can browse active movies, inspect theaters and showtimes, select interactive seats, and manage bookings, while administrators have a dedicated dashboard to manage movies, theaters, screens, showtimes, users, and reservations.

## ✨ Key Features

| Area | Capabilities |
| :--- | :--- |
| 🎟️ **Customer Booking Flow** | Browse movies & details (`movies.php`, `movie_details.php`), inspect theaters (`theaters.php`), interactive seat map (`booking.php`, `js/seats.js`), booking confirmation & history (`bookings.php`). |
| 🔐 **User Authentication** | Session-based signup, login, and logout (`signup.php`, `login.php`, `logout.php`) with HttpOnly cookies. |
| 🛠️ **Admin Control Panel** | Dedicated `/admin` dashboard to add/edit movies, upload posters, configure theaters & screens, schedule showtimes, and inspect user bookings. |
| 🐘 **PostgreSQL + PDO Layer** | Parameterized prepared statements (`db.php`) with `DATABASE_URL` and environment variable support (`config.php`). |

## 🗄️ Database Setup

1. Create a PostgreSQL database named `movies`.
2. Run the SQL scripts in order:
   ```bash
   psql -U postgres -d movies -f create_tables.sql
   psql -U postgres -d movies -f create_showtimes.sql
   psql -U postgres -d movies -f insert_sample_data.sql
   ```
3. Configure `.env` or environment variables based on [`.env.example`](./.env.example).

## 💻 Run Locally

```bash
php -S localhost:8000
```
Then open `http://localhost:8000`.

## ☁️ Cloud Deployment (Render / Railway)

Because this application runs **PHP + PostgreSQL**, deploy it using the included [`Dockerfile`](./Dockerfile):
1. Connect `ChampOP008/movie-management-system` on **Render** (Web Service → Docker) or **Railway**.
2. Attach a managed **PostgreSQL** database and set `DATABASE_URL` (plus run the `.sql` schema scripts).

## 📂 Project Structure

```text
movie-management-system/
├── admin/                  # Admin dashboard (movies, theaters, screens, showtimes, bookings)
├── css/ & styles.css       # Layout & interactive seat map styles
├── js/seats.js             # Client-side seat selection logic
├── images/posters/         # Movie poster assets
├── uploads/posters/        # Admin-uploaded movie posters
├── config.php & db.php     # Env-aware PostgreSQL PDO configuration
├── create_tables.sql       # Core relational schema
├── create_showtimes.sql    # Showtimes schema
├── insert_sample_data.sql  # Sample dataset
└── Dockerfile              # PHP 8.2 Apache + pdo_pgsql container
```

## 👤 Author

**Abhay Dinesh Naik** — 🐙 [github.com/ChampOP008](https://github.com/ChampOP008) · 📧 `nabhay858@gmail.com`
