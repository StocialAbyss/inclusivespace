# InclusiveSpace

**An accessibility-first room booking web app.** InclusiveSpace lets people find and book rooms and workspaces built for different needs, such as wheelchair-accessible halls, sensory quiet pods and braille study rooms. The site itself adapts to the user through saved accessibility profiles.

> Group project for INF1005 Web Systems & Technologies, Singapore Institute of Technology (Team P7-10).

![Landing page](docs/screenshots/landing.png)

---

## Contents
- [How it works](#how-it-works)
  - [1. Sign up and log in securely](#1-sign-up-and-log-in-securely)
  - [2. Find a room](#2-find-a-room)
  - [3. Book a time slot](#3-book-a-time-slot)
  - [4. Pay with Stripe](#4-pay-with-stripe)
  - [5. Manage bookings](#5-manage-bookings)
  - [6. Make the site work for you](#6-make-the-site-work-for-you)
  - [7. Ask the AI assistant](#7-ask-the-ai-assistant)
  - [8. Admin control centre](#8-admin-control-centre)
- [Tech stack](#tech-stack)
- [Database design](#database-design)
- [Security](#security)
- [Running locally](#running-locally)

---

## How it works

### 1. Sign up and log in securely
Users register with a real-time password strength check. Login has two steps: after a correct email and password, a **one-time password (OTP)** is emailed and must be entered to finish signing in. The same OTP flow handles password resets, and new users get a welcome email.

| Sign in | Verify OTP |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Verify OTP](docs/screenshots/verify-otp.png) |

### 2. Find a room
The Room Booking page lists every available room. Users can filter by **minimum capacity**, **accessibility equipment** (e.g. hearing loop, guide dog allowed, wheelchair accessible) and **availability**. Filtering runs on the server with parameterised queries. The equipment tags are loaded from the database, so new equipment appears automatically.

![Room search and filters](docs/screenshots/room-search.png)

### 3. Book a time slot
After picking a room and a date, the page fetches that day's booked slots in the background and **disables them**, so users can't pick a slot that's already taken. The total price updates live as slots are selected. On submit, the server checks availability again and creates a **pending booking** that holds the slots for 10 minutes, which prevents double-booking during checkout.

![Book a room](docs/screenshots/book-room.png)

### 4. Pay with Stripe
Checkout shows a booking summary, then redirects to a **Stripe Checkout** session created on the server. Once payment succeeds, the booking moves from *pending* to *confirmed*, a transaction record is saved, and a confirmation email is sent.

![Checkout](docs/screenshots/checkout.png)

### 5. Manage bookings
The user dashboard has a **calendar** that highlights booked dates. Bookings are grouped into upcoming, past, pending and cancelled. Each booking has a details page, and upcoming bookings can be cancelled before they start.

![My bookings](docs/screenshots/my-bookings.png)

### 6. Make the site work for you
Accessibility is built into every page in two ways:

- **Profile settings:** save a profile (low vision, blind, ADHD, motor impaired, colour blind, dyslexic) along with contrast, font scale, cursor size, language, screen-reader pace and widget placement. These are stored as JSON on the user record, so they follow the user across sessions and devices.
- **Floating accessibility widget:** change the same settings from any page without leaving it.

Other features include dark mode, read-aloud through the Web Speech API, and translation through Google Translate.

| Profile settings | Accessibility widget |
|---|---|
| ![Profile accessibility settings](docs/screenshots/profile-accessibility.png) | ![Accessibility widget](docs/screenshots/accessibility-widget.png) |

### 7. Ask the AI assistant
Every page has an **AI chatbot** that answers questions about the platform and recommends rooms. Ask *"find an available room for 4 people with a projector tomorrow at 10am"* and it will:

1. pull out the capacity, equipment, date and time from the message,
2. query the database for matching rooms and **check the slot against existing bookings**,
3. reply with only rooms that are actually free, each linking to its booking page.

Logged-in users can also ask about their own bookings. Replies are generated with the OpenAI API, but always from live room and FAQ data, which keeps answers accurate. If no API key is configured, the bot falls back to rule-based replies.

<p align="center"><img src="docs/screenshots/chatbot.png" alt="AI chatbot" width="380"></p>

### 8. Admin control centre
Admin pages are protected by role-based access control.

- **Overview:** revenue, user, room and booking metrics, plus monthly booking trends, room status and most popular rooms (built with Chart.js).
- **Users:** create accounts, switch between user and admin roles, and suspend accounts. Suspension keeps the user's records intact; only users with no booking history can be fully deleted.
- **Rooms:** create and edit rooms with images and equipment, set them to online, maintenance or offline, and make bulk changes. "Deleting" a room takes it offline, so past bookings stay linked to it.
- **Bookings and messages:** see every booking on the platform and every contact-form message.

| Admin overview | Room management |
|---|---|
| ![Admin overview](docs/screenshots/admin-overview.png) | ![Admin rooms](docs/screenshots/admin-rooms.png) |

---

## Tech stack

| Layer | Technology |
|---|---|
| Frontend | HTML5, CSS3, Bootstrap 5, vanilla JavaScript |
| Charts & accessibility | Chart.js, Web Speech API, Google Translate |
| Backend | PHP 8 (no framework), Composer |
| Database | MySQL |
| Payments & email | Stripe PHP SDK, PHPMailer (SMTP) |
| AI | OpenAI Responses API |
| Hosting | LAMP stack on a cloud VM with HTTPS |

## Database design

The database has five tables: `Users`, `Rooms`, `Bookings`, `Transactions` and `ContactMessages`.

![ERD](docs/screenshots/erd.png)

## Security

- Passwords are hashed, and login requires an emailed OTP.
- All database access uses prepared, parameterised queries.
- Slot availability is checked again on the server, not just in the browser.
- Admin routes use role-based access control.
- API keys and database credentials live in a config file **outside** the web root and are never committed.
- Records are soft-deleted (suspended users, offline rooms) so historical data stays intact.

## Running locally

1. Install PHP 8+, MySQL and Composer, then run:
   ```bash
   composer install
   ```
2. Create a MySQL database with the five tables shown in the ERD above.
3. Create `/var/www/private/db-config.ini`, outside the project:
   ```ini
   servername    = "localhost"
   username      = "your_db_user"
   password      = "your_db_password"
   dbname        = "your_db_name"
   mail_host     = "smtp.gmail.com"
   mail_port     = 587
   mail_username = "you@example.com"
   mail_password = "your_app_password"
   stripe_secret = "sk_test_..."
   ```
4. Optional, for the AI chatbot: set these environment variables.
   - `OPENAI_API_KEY`
   - `OPENAI_CHAT_MODEL` (defaults to `gpt-5-mini`)
5. Serve the project with Apache, or run `php -S localhost:8080`.
