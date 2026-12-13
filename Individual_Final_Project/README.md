# KilimoChills Solution

E-commerce website for KilimoChills Solution, a Kenyan business that runs solar-powered shared cold rooms inside informal urban markets. Market vendors book cold storage by the crate and pay online. Entrepreneurs apply for a KilimoChills franchise and pay the onboarding fee once approved.

**Live site:** http://169.239.251.102:442/~joanne.chepkoech/E-commerce_Class/FinalProject_KilimoChills/

Final project for the E-commerce class, Ashesi University, by Joanne Chepkoech.

## What the site does

- Franchise packages, comparison page and a returns calculator
- Franchise applications with ID number, KRA PIN, referees and document uploads; admin due diligence checklist; payment only after approval
- Cold storage requests by market, crates and dates; staff confirm with a unit or decline with a reason
- Payments through Paystack (M-Pesa and Visa/Mastercard), with receipts
- Customer dashboard with updates, and a My profile page
- Admin area for applications, bookings, units, markets, payments, customers, messages, packages and website text, with CSV export
- Roles: customer (franchisee or vendor), administrator, and a site manager with storage access only
- Automatic confirmation emails

## Built with

- PHP 8 (MVC structure, no framework) and MySQL
- HTML, CSS and a little JavaScript (browser helpers only; all checks are done again in PHP)
- Paystack API (test mode)
- Email over SMTP or PHP mail()

## Folders

```
index.php            home page
actions/             form handlers
classes/             models (all SQL)
controller/          business rules
core/                shared code, plus example settings files
view/                pages, admin pages and layout
css/ js/ images/     styles, scripts and pictures
database/            kilimochills_tables.sql
uploads/applications/   private application documents (kept off GitHub)
```

## Setting it up

1. Create a MySQL database and run `database/kilimochills_tables.sql` in phpMyAdmin. It creates the 14 tables (all starting with `kc_`) and the starting data.
2. In `core/`, copy each `.example.php` file to the same name without `.example` (for example `db_cred.example.php` to `db_cred.php`) and fill in your own details. The real settings files are listed in `.gitignore` and are never uploaded.
   - `db_cred.php`: `SERVER`, `USERNAME`, `PASSWD`, `DATABASE`
   - `payment_cred.php`: `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY` (test keys start with `pk_test_` and `sk_test_`)
   - `mail_cred.php`: `MAIL_FROM`, `MAIL_FROM_NAME`, and optionally `SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS`
3. Upload the folder to a PHP 8 server (or put it in `xampp/htdocs` to run it locally).
4. Allow writing to `images/packages` and `uploads/applications` so images and documents can be saved.
5. In the Paystack dashboard, set the webhook address to `.../actions/payment_ipn_action.php`.
6. Register an account on the site, then make it an administrator in phpMyAdmin:
   `UPDATE kc_customer SET user_role = 1 WHERE customer_email = 'your email';`
   After that, the admin can make other accounts site managers from **Customers** in the admin area (1 = administrator, 2 = customer, 3 = site manager).

## Testing payments (Paystack test mode)

No real money is taken.

| Method | Details |
|---|---|
| Card | 4084 0840 8408 4081, any future expiry date, CVV 408 |
| Card with PIN | 5078 5078 5078 5078 12, CVV 081, PIN 1111 |
| M-Pesa | +254 710 000 000 |


## Images

- Logo, team photos (Tracy and Ines), the first deployment photo and the unit photo: provided by KilimoChills Solution.
- `images/site/hero.jpg` and `images/site/market.jpg`: AI-generated images.
- Icons: simple SVG drawings made for this project.
