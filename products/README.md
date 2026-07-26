# Croulex — The Crown of Time

Premium luxury watch e-commerce platform inspired by the elegance of Rolex.

**Completely original design** · Black & Gold theme · Glassmorphism · Fully functional

---

## Features

- **User Authentication**: Registration, Login, Logout, Forgot/Reset Password, Remember Me, Secure Sessions, Password Hashing (bcrypt), CSRF Protection
- **User Dashboard**: Profile, Orders, Wishlist, Cart overview
- **Product Catalog**: Collections, Filters (category, collection, price, sort), Search, Product detail with specs & reviews
- **Shopping Cart**: Add / Remove / Update quantity, Live totals, Session + Database carts
- **Checkout Flow** (structure ready): Shipping, Methods, Payment demo, Order review
- **Wishlist**, **Reviews**, **Contact Form**, **Newsletter**
- **Admin Panel** structure (extendable)
- **Security**: PDO Prepared Statements, XSS escaping, CSRF tokens, Input validation, Session timeout
- **UI**: Bootstrap 5.3, AOS animations, SweetAlert2, Font Awesome, Google Fonts (Cormorant Garamond + Montserrat)

---

## Requirements

- PHP 8.0+
- MySQL 8.0+ / MariaDB
- Apache (XAMPP, Laragon, or similar)
- Extensions: PDO, PDO_MySQL, mbstring, json, fileinfo

---

## Installation

1. **Download & Extract**
   Place the `croulex` folder inside your web root (e.g. `htdocs/croulex` or `www/croulex`).

2. **Create Database**
   ```bash
   # Via phpMyAdmin or command line:
   mysql -u root -p < database/croulex.sql
   ```
   Or import `database/croulex.sql` in phpMyAdmin.

3. **Configure**
   Edit `config/database.php` if needed (default XAMPP: root / empty password).
   Edit `config/app.php` and set:
   ```php
   define('APP_URL', 'http://localhost/croulex'); // your actual URL
   ```

4. **Permissions**
   Ensure `uploads/` is writable:
   ```bash
   chmod -R 755 uploads/
   ```

5. **Open in Browser**
   ```
   http://localhost/croulex
   ```

---

## Demo Accounts

| Role     | Email                 | Password        |
|----------|-----------------------|-----------------|
| Admin    | admin@croulex.com     | password        |
| Customer | customer@example.com  | password        |

*(Password hash in seed is the common Laravel demo hash for "password". Change in production.)*

---

## Project Structure

```
croulex/
├── index.php
├── contact.php
├── config/
│   ├── app.php
│   └── database.php
├── database/
│   └── croulex.sql
├── includes/
│   ├── init.php
│   ├── header.php
│   ├── footer.php
│   ├── helpers.php
│   ├── security.php
│   └── auth.php
├── auth/
│   ├── login.php
│   ├── register.php
│   ├── logout.php
│   ├── forgot-password.php
│   └── reset-password.php
├── products/
│   ├── index.php
│   └── view.php
├── cart/
│   ├── index.php
│   ├── add.php
│   ├── update.php
│   └── remove.php
├── user/
│   └── dashboard.php
├── api/
│   └── newsletter.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── uploads/
└── README.md
```

---

## Extending the Project

The following modules are scaffolded and ready for expansion:

- Full multi-step **Checkout** (`checkout/`)
- **Order management** & invoice generation (`orders/`, `user/orders.php`)
- **Wishlist** add/remove (`user/wishlist.php`)
- **Admin panel** (`admin/`) – products, users, orders, reviews, messages
- Profile edit, avatar upload, change password
- Review submission (verified buyers)

All core security patterns (CSRF, prepared statements, password hashing) are already implemented and should be reused.

---

## Technology Stack

| Layer      | Technology                          |
|------------|-------------------------------------|
| Frontend   | HTML5, CSS3, Bootstrap 5.3, JS ES6  |
| Libraries  | SweetAlert2, AOS, Font Awesome      |
| Backend    | PHP 8+, PDO                         |
| Database   | MySQL                               |
| Server     | Apache (XAMPP / Laragon)            |

---

## License & Notes

This is an original educational / portfolio project.  
Product names and descriptions are fictional and inspired by the luxury watch category.  
Use placeholder images or replace with authorized assets.

**Croulex — The Crown of Time**
