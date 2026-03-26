#  LearnHub LMS — Setup Guide

A complete Udemy-inspired Learning Management System built with PHP, MySQL & Bootstrap 5.

---

##  Quick Start (XAMPP / WAMP)

### Step 1 — Install XAMPP
Download XAMPP from https://www.apachefriends.org/ (PHP 8.0+ recommended).
Start **Apache** and **MySQL** from the XAMPP Control Panel.

### Step 2 — Copy project files
```
Copy the /lms folder to:
  Windows: C:\xampp\htdocs\lms
  macOS:   /Applications/XAMPP/htdocs/lms
  Linux:   /opt/lampp/htdocs/lms
```

### Step 3 — Create the database
1. Open your browser → http://localhost/phpmyadmin
2. Click **"New"** → create database named `lms_db`
3. Select `lms_db` → click **"Import"** tab
4. Choose the file `lms/database.sql` → click **"Go"**

### Step 4 — Configure database connection
Open `/lms/includes/db.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // your MySQL username
define('DB_PASS', '');        // your MySQL password (blank for XAMPP default)
define('DB_NAME', 'lms_db');
```

### Step 5 — Set upload permissions
Make sure these folders are writable:
```
/lms/uploads/thumbnails/
/lms/uploads/videos/
```
On Linux/macOS: `chmod 775 lms/uploads/thumbnails lms/uploads/videos`
On Windows XAMPP: Usually writable by default.

### Step 6 — Visit the site!
Open: **http://localhost/lms**

---

##  Demo Login Credentials

| Role       | Email                | Password    |
|------------|----------------------|-------------|
| Admin      | admin@lms.com        | password    |
| Instructor | instructor@lms.com   | Pass@1234   |
| Student    | student@lms.com      | Pass@1234   |

> **Note:** The admin password hash in the SQL uses `password` (Laravel's default test hash).
> For production, update admin password immediately via phpMyAdmin.

---

##  Project Structure

```
/lms
├── index.php               ← Homepage
├── courses.php             ← Course listing with filters
├── course.php              ← Single course detail page
├── login.php               ← Login page
├── register.php            ← Registration (student/instructor)
├── logout.php              ← Session logout
├── profile.php             ← User profile editor
├── database.sql            ← Full database schema + seed data
│
├── /includes
│   ├── db.php              ← Database connection & helpers
│   ├── auth.php            ← Session auth, roles, flash messages
│   ├── functions.php       ← Helpers: slugify, pagination, CSRF, etc.
│   ├── header.php          ← Navbar HTML template
│   └── footer.php          ← Footer HTML template
│
├── /student
│   ├── dashboard.php       ← Student dashboard
│   ├── courses.php         ← My enrolled courses
│   ├── learn.php           ← Video player + lesson sidebar
│   ├── enroll.php          ← Enrollment handler (POST)
│   └── wishlist.php        ← Wishlist page
│
├── /instructor
│   ├── dashboard.php       ← Instructor overview
│   ├── courses.php         ← My courses table
│   ├── create-course.php   ← Create new course form
│   ├── edit-course.php     ← Edit existing course
│   ├── students.php        ← View enrolled students
│   └── earnings.php        ← Revenue overview
│
├── /admin
│   ├── login.php           ← Admin-only login
│   ├── dashboard.php       ← Platform statistics
│   ├── courses.php         ← Approve/reject/delete courses
│   ├── users.php           ← Block/delete users
│   ├── categories.php      ← Manage course categories
│   └── coupons.php         ← Manage discount coupons
│
├── /api
│   ├── wishlist.php        ← AJAX: toggle wishlist
│   ├── progress.php        ← AJAX: mark lesson complete
│   └── coupon.php          ← AJAX: validate coupon code
│
├── /assets
│   ├── /css/main.css       ← All custom styles
│   ├── /js/main.js         ← All custom JavaScript
│   └── /images/            ← Static images
│
└── /uploads
    ├── /thumbnails/        ← Course thumbnail images
    └── /videos/            ← Locally uploaded videos
```

---

##  Features Implemented

###  Authentication
- [x] Registration (student & instructor)
- [x] Login/logout with session
- [x] bcrypt password hashing
- [x] Role-based access (Admin / Instructor / Student)
- [x] CSRF protection on all forms
- [x] Account blocking

###  Student Features
- [x] Browse & search courses
- [x] Filter by category, price, level, sort
- [x] View course details
- [x] Enroll in free & paid courses
- [x] Video lessons with embedded player
- [x] Mark lessons as complete
- [x] Course progress tracking
- [x] Dashboard with enrolled courses
- [x] Leave star ratings & reviews
- [x] Wishlist (AJAX toggle)
- [x] Coupon/discount at checkout

###  Instructor Features
- [x] Instructor dashboard
- [x] Create/edit/delete courses
- [x] Upload course thumbnails
- [x] Add sections & lessons
- [x] Set pricing
- [x] View enrolled students
- [x] Earnings overview (70% cut)
- [x] Monthly revenue chart

###  Admin Panel
- [x] Platform statistics dashboard
- [x] Approve / reject / unpublish courses
- [x] Feature/unfeature courses
- [x] Block / delete users
- [x] Manage categories (CRUD)
- [x] Manage coupon codes (CRUD)

###  Technical
- [x] Prepared statements (SQL injection safe)
- [x] XSS protection (htmlspecialchars everywhere)
- [x] CSRF tokens on all POST forms
- [x] Pagination on all lists
- [x] AJAX for wishlist, progress, coupons
- [x] File upload validation (type + size)
- [x] Responsive design (mobile + desktop)
- [x] Flash messages

---

##  UI Highlights
- Udemy-inspired course cards
- Purple accent colour scheme
- Sticky enrollment card on course pages
- Full-screen learning page (video + lesson sidebar)
- Dark sidebar dashboards
- Bootstrap 5.3 + Bootstrap Icons
- Google Fonts: Sora (display) + Plus Jakarta Sans (body)

---

##  Customization Tips

### Change platform name
Search and replace `LearnHub` across all PHP files.

### Change accent colour
In `/assets/css/main.css`, update:
```css
--accent: #a435f0;  /* change to any hex */
```

### Enable real payments
Replace the instant enrollment in `/student/enroll.php` with a
payment gateway (Razorpay, PayPal, Stripe) before redirecting.

### Change instructor revenue split
In `/instructor/earnings.php`, update the `0.70` multiplier.

---

##  Production Checklist
- [ ] Change default admin password
- [ ] Set `display_errors = Off` in php.ini
- [ ] Use HTTPS (SSL certificate)
- [ ] Set strong MySQL password
- [ ] Configure proper `BASE_URL` in functions.php
- [ ] Integrate real payment gateway
- [ ] Set up email notifications (PHPMailer)
- [ ] Configure regular database backups

---

##  Dependencies (all CDN, no npm needed)
- Bootstrap 5.3.3
- Bootstrap Icons 1.11.3
- Google Fonts (Plus Jakarta Sans + Sora)

No Composer, no npm, no build step required! 
