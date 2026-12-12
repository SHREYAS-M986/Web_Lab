# Online Event Registration Application

A complete online event registration system built with HTML5, CSS3, JavaScript, jQuery, PHP 8, and MySQL, optimised for deployment on **Vercel** using serverless PHP.

## 📋 Table of Contents

1. [Project Structure](#project-structure)
2. [Database Design](#database-design)
3. [Prerequisites](#prerequisites)
4. [Vercel Deployment](#vercel-deployment)
5. [Aiven Cloud MySQL SSL Setup](#aiven-cloud-mysql-ssl-setup)
6. [Local Testing](#local-testing)
7. [Usage](#usage)
8. [Testing Checklist](#testing-checklist)

---

## 📁 Project Structure

```
C:\Claude Code Projects\
├── .env.example          # Environment variables template (DO NOT commit)
├── .gitignore            # Git exclusions
├── schema.sql            # Database schema with seeds and views
├── vercel.json           # Vercel deployment configuration & routes
├── README.md             # This file
├── api/
│   ├── index.php         # Main registration form entry point
│   ├── submit.php        # Form processor (PDO, validation, cookie CSRF)
│   ├── confirmation.php  # Formatted ticket-style confirmation page
│   └── includes/
│       ├── config.php    # Database config, event list, fees
│       └── functions.php # Shared utility functions (cookie-based state)
└── assets/
    ├── css/
    │   ├── style.css     # Main responsive styles
    │   └── print.css     # Print stylesheet for confirmation tickets
    └── js/
        └── form.js       # jQuery: validation, live total, AJAX submit
```

---

## 🗄️ Database Design

### Tables

#### `events`
- `id` INT PK AUTO_INCREMENT
- `name` VARCHAR(100) NOT NULL
- `description` TEXT
- `date` DATE NOT NULL
- `venue` VARCHAR(200) NOT NULL
- `fee` DECIMAL(10, 2) NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP

**Seed data:** 5 events (Hackathon, UI/UX Design, Coding Contest, Paper Presentation, Gaming)

#### `registrations`
- `id` INT PK AUTO_INCREMENT
- `registration_id` VARCHAR(20) UNIQUE (format: EVT-2026-XXXXXX)
- `full_name` VARCHAR(150) NOT NULL
- `date_of_birth` DATE NOT NULL
- `gender` ENUM ('Male', 'Female', 'Other', 'Prefer not to say')
- `college_organisation` VARCHAR(200)
- `email` VARCHAR(150) NOT NULL
- `mobile_number` VARCHAR(15) NOT NULL (Indian format: 10 digits, starts with 6-9)
- `address` TEXT
- `city` VARCHAR(100) NOT NULL
- `state` VARCHAR(100) NOT NULL
- `pincode` VARCHAR(10) NOT NULL (6 digits)
- `selected_events` TEXT (JSON array of event IDs)
- `total_fee` DECIMAL(10, 2) NOT NULL (calculated server-side)
- `payment_mode` ENUM ('UPI', 'Card', 'Net Banking', 'Cash at Venue')
- `payment_status` ENUM ('Pending', 'Completed', 'Failed') DEFAULT 'Pending'
- `csrf_token` VARCHAR(64)
- `ip_address` VARCHAR(45)
- `user_agent` TEXT
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE

---

## 🚀 Vercel Deployment

This application is configured for **Vercel** using the `vercel-php@0.9.0` runtime.

1. **Push to GitHub:**
   Ensure your repository is pushed to GitHub.
2. **Import Project in Vercel:**
   - Go to [Vercel Dashboard](https://vercel.com/new)
   - Import your repository.
   - Vercel will automatically detect `vercel.json`.
3. **Configure Environment Variables:**
   Add the following environment variables in your Vercel Project Settings (`Settings > Environment Variables`):
   - `DB_HOST`: Your Aiven MySQL host (e.g., `mysql-xxx.aivencloud.com`)
   - `DB_NAME`: Your database name (e.g., `defaultdb`)
   - `DB_USER`: Your database username (e.g., `avnadmin`)
   - `DB_PASS`: Your database password
   - `DB_SSL`: `true`
   - `DB_SSL_CA`: Paste the full contents of your Aiven CA certificate (`ca.pem`)

4. **Deploy:**
   Click **Deploy**. Vercel will build and deploy the serverless PHP application.

---

## 🔐 Aiven Cloud MySQL SSL Setup

To connect securely to Aiven MySQL:
1. Download the CA certificate (`ca.pem`) from your Aiven service dashboard.
2. Set `DB_SSL=true`.
3. Set `DB_SSL_CA` to the certificate contents.

---

## 💻 Local Testing

To test locally using PHP's built-in development server:
```bash
cd "C:\Claude Code Projects"
php -S localhost:8000
```
Then open `http://localhost:8000` in your browser.

1. **Fill in all required fields:**
   - Full name (letters, spaces, min 2 chars)
   - Date of birth (must be between 16-100 years old)
   - Gender (optional)
   - College/Organisation
   - Email (valid format, unique per event)
   - 10-digit Indian mobile number (starts with 6-9)
   - Address
   - City
   - State
   - 6-digit PIN code

2. **Select at least one event:**
   - Click event cards to select/deselect
   - Live total updates below
   - Maximum 5 events can be selected

3. **Choose payment mode:**
   - UPI, Card, Net Banking, or Cash at Venue
   - **Note:** No card numbers, CVV, or UPI PIN are collected

4. **Agree to terms and conditions**

5. **Click "Register"**

### Confirmation Page (confirmation.php)

After successful registration:
- You'll be redirected to a ticket-style confirmation page
- The page shows all your submitted details grouped by section
- Selected events, total fee, and payment mode are displayed
- Status is "Pending" (no payment is processed)
- Click "Print" to print the confirmation ticket
- Only the person who just registered can view it (session-based check)

---

## 🧪 Testing Checklist

### Functional Testing

- [ ] **Valid input:** Complete form with all fields, select events, submit
- [ ] **Empty fields:** Submit with required fields empty → returns to form with errors
- [ ] **Bad email:** Invalid email format → error message
- [ ] **Bad phone:** Non-Indian format or wrong length → error message
- [ ] **Duplicate registration:** Try registering same email + event combination → error
- [ ] **XSS attempts:** Try script injection in name/email fields → sanitised safely
- [ ] **Mobile layout:** Test on phone width (< 600px), form should be single column
- [ ] **Event selection:** Live total updates, max 5 events enforced
- [ ] **Payment mode:** All four options work, choice recorded only

### Technical Testing

- [ ] **CSRF token:** Form submits only with valid token
- [ ] **PDO prepared statements:** All SQL queries use prepared statements
- [ ] **Post/Redirect/Get:** Refreshing confirmation page doesn't duplicate registration
- [ ] **Session check:** Confirmation page inaccessible without proper registration ID
- [ ] **Fee calculation:** Server calculates total, client total is ignored
- [ ] **Registration ID format:** EVT-2026-XXXXXX format

### Docker Testing

- [ ] `docker-compose up -d` starts successfully
- [ ] App accessible at `http://localhost:8080`
- [ ] Schema loads automatically on first run
- [ ] Registration works end-to-end
- [ ] Confirmation page displays correctly

### Render/Aiven Testing

- [ ] Deploy to Render succeeds
- [ ] Aiven SSL configuration works (if enabled)
- [ ] Cloud database receives registrations
- [ ] Confirmation page URL works from cloud deployment

---

## 🔒 Security Notes

- **Never** collect card numbers, CVV, or UPI PIN
- All form data is sanitised on the server
- PDO prepared statements prevent SQL injection
- HTML escaping prevents XSS
- CSRF token protects against cross-site request forgery
- Duplicate email + event rejection prevents spam
- Session-based confirmation page access control
- Environment variables for database credentials (never hardcode)

---

## 📝 Notes & Known Limitations

- Payment processing is NOT implemented — only the payment mode choice is recorded
- No actual email notifications are sent
- High score/mute persistence uses localStorage (client-side only)
- For production, add rate limiting, CAPTCHA, and proper payment gateway integration
- The application is designed for Indian event registration context (mobile format, PIN code)

---

## 🛠️ Development

### Adding New Events

1. Add event to `includes/config.php` `$cfg['events']` array
2. Add seed data to `schema.sql` events table
3. Rebuild Docker image if using Docker

### Modifying Validation

- Client-side: `assets/js/form.js` — validation patterns
- Server-side: `submit.php` — validation functions in `includes/functions.php`
- Both should mirror each other for consistency

### Styling Changes

- `assets/css/style.css` — main responsive styles
- `assets/css/print.css` — print ticket styles
- All variables use CSS custom properties (varies) for easy theming