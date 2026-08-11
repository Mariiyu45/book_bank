# Book Bank Management System — Module 5: System Implementation

PHP + MySQL (XAMPP) prototype implementing the design from Modules 1–4:
SRS, database schema, class diagram, and UI wireframes (Login, Member
Dashboard, Search & Reservation, Librarian Dashboard, Mobile view).

## What this delivers (per the course outline, Module 5)

- Full XAMPP stack: PHP 7.4+, MySQL (via phpMyAdmin), Apache
- Working login/registration with session-based access control for two
  roles (Member, Librarian)
- Live database connection (mysqli, prepared statements throughout)
- Core business logic: search, borrow, reserve, renew, return, fine
  calculation, reservation fulfilment queue, member management

## Setup (Windows/Mac/Linux with XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) if you don't have it.
2. Copy the whole `bookbank/` folder into your XAMPP `htdocs` directory,
   e.g. `C:\xampp\htdocs\bookbank` or `/Applications/XAMPP/htdocs/bookbank`.
3. Start **Apache** and **MySQL** from the XAMPP Control Panel.
4. Open `http://localhost/phpmyadmin`, click **Import**, and import
   `sql/schema.sql`. This creates the `bookbank_db` database, all seven
   tables from the Module 2/3 design, and a handful of sample books.
5. In your browser, visit `http://localhost/bookbank/seed.php` **once**.
   This creates two demo logins using PHP's `password_hash()`:
   - Librarian: `admin@bookbank.local` / `admin123`
   - Member: `jane@student.tuk.ac.ke` / `student123`
6. Delete `seed.php` after running it (it's a one-time setup script, not
   part of the live app).
7. Go to `http://localhost/bookbank/index.php` and sign in.

## Project structure

```
bookbank/
├── config/db.php          mysqli connection (edit if your MySQL creds differ)
├── sql/schema.sql          database schema + sample data
├── includes/               functions.php (fines, session guards), header/footer
├── css/style.css           shared styling
├── index.php                login (member/librarian toggle)
├── register.php             member self-registration
├── logout.php
├── seed.php                 one-time demo account creator (delete after use)
├── member/
│   ├── dashboard.php         summary strip + search + current loans
│   ├── search.php             search & filter books, Borrow/Reserve
│   ├── borrow.php, reserve.php, renew.php, cancel_reservation.php
│   └── my_loans.php           full loan history + reservations
└── librarian/
    ├── dashboard.php          KPI strip + inventory + overdue panel
    ├── books.php, book_save.php, book_delete.php
    ├── loans.php, return_book.php, send_reminder.php
    ├── reservations.php, fulfill_reservation.php, cancel_reservation_admin.php
    ├── members.php, toggle_member.php
    └── fines.php
```

## Business rules implemented

- **Loan period:** 14 days from issue (`LOAN_PERIOD_DAYS` in `functions.php`)
- **Fine:** KES 10/day overdue (`FINE_PER_DAY`), calculated live for active
  loans and locked in when a book is returned
- **Reservation queue:** when a book is returned, the oldest pending
  reservation is automatically notified and the copy is held rather than
  released back into general availability
- **Concurrency safety:** borrow/return/fulfil actions use `SELECT ... FOR
  UPDATE` inside a transaction so two members can't grab the same last copy

## Next steps toward Module 6 (Testing, Deployment & Final Demo)

- Write unit tests for `calculate_fine()` and the borrow/return flow
- Black-box test the reservation queue with 2+ members reserving the same title
- Deploy the static assets; for the PHP/MySQL backend itself, document the
  XAMPP setup steps above as the "deployment" since this stack needs a
  PHP+MySQL host (shared hosting, a VPS, or InfinityFree/000webhost for a
  free option) rather than a static host like GitHub Pages/Vercel.
