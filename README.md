# Online Food Ordering System - Final Year Team Project

**Institute:** Bengal Institute of Technology, Kolkata (MAKAUT)  
**Department:** CSE | **Batch:** 2019-2023  
**Team Size:** 5 Members | **Duration:** 3 Months  
**Project Type:** Academic Final Year Project

> **Note:** This was a **team project**. I was responsible for the **Frontend** part only. Backend, database design and order flow were done by other team members. This repository is kept as my academic record.

---

### Team Members
- **Team Lead:** Md Rony - Backend architecture, database design
- **Frontend Developer (Home + Menu):** Matiur Rahaman - Home page UI, Menu listing UI, responsive design (My role was Frontend only)
- **Members:** Pradip, Rabiul, Samaun - Restaurant management, order flow, testing

### My Contribution - Matiur Rahaman
- Home page complete frontend - hero "Order Delivery & Take-Out" section
- Menu page food listing grid with price, image cards
- Fully responsive for mobile / tablet / laptop
- Food preview section styling, navigation, footer

I did **NOT** build the full backend alone. My work was focused on Frontend UI as mentioned above.

### Project Overview
Full-featured Online Food Ordering System in PHP & MySQL. Users can browse restaurants, view menus, create accounts, place orders and track delivery. Admin panel manages dashboard, users, restaurants, categories, menus and orders.

This system was built as a final year academic project to understand full web application flow - from user browsing to admin management.

### Tech Stack
- Frontend: HTML5, CSS3, JavaScript, Bootstrap
- Backend: Core PHP
- Database: MySQL (code_camp_bd_fos)
- Server: XAMPP / Laragon, phpMyAdmin

### Database configuration and security

The shared connection is in `Online-Food-Ordering-System-in-PHP-main/connection/connect.php`.

- For the original local XAMPP setup, the project retains the database name `code_camp_bd_fos` and common local MySQL defaults (`root` with an empty password).
- The connection accepts `DB_HOST`, `DB_USER`, `DB_PASSWORD` and `DB_NAME` from the PHP process environment. Configure these in Apache/PHP before starting the server; this project does not load a `.env` file automatically.
- Use a dedicated least-privilege MySQL account with a strong password outside local development. Do not deploy with the XAMPP root/blank-password defaults or commit credentials.
- Database connection diagnostics are written to the server error log; browser responses receive a generic message.
- Customer order history uses a parameterized query, and order cancellation requires an authenticated POST with a session CSRF token and an order-ownership check.
- The schema uses `utf8mb4` for full Unicode text, enforces unique admin/customer login identifiers, and protects relationships between categories, restaurants, dishes, customers, orders and order remarks. Historical order records are restricted from accidental deletion.

This is a legacy academic PHP/MySQL team project, not a verified production deployment. The documented personal contribution is the frontend home and menu UI.

### Authentication and session lifecycle

The hardened customer and admin authentication flows share `Online-Food-Ordering-System-in-PHP-main/connection/session.php`.

- Sessions use strict mode, cookie-only transport, and disable session IDs in URLs.
- Session cookies are HttpOnly and SameSite=Lax; the Secure flag is enabled when the application is served over HTTPS.
- Customer login and admin login rotate the session ID after successful authentication.
- Customer forms and admin state-changing actions use session-bound CSRF tokens and POST validation.
- Customer and admin logout pages first display a confirmation screen. The actual logout occurs only after a CSRF-protected POST, then clears session data, expires the browser cookie, and destroys the server-side session.
- Legacy MD5 password hashes for pre-existing accounts are upgraded to `password_hash()` only after a valid login. Authentication fails closed if the upgrade cannot be persisted.
- Fresh database imports do not contain a shared/default admin account or a reusable password hash. Create the first admin with the CLI-only bootstrap script described below.

**Deployment note:** Serve the application over HTTPS in deployed environments. Configure PHP session storage and cookie settings appropriately for the hosting environment. The current implementation does not establish a tested production session-store or multi-server configuration.

**Manual verification checklist (not yet executed against a live deployment):**
1. Confirm login and registration forms reject missing/invalid CSRF tokens.
2. Confirm customer and admin session IDs change after successful login.
3. Confirm a GET request to either logout endpoint does not destroy the session.
4. Confirm logout POST without a valid token is rejected and valid logout expires the cookie.
5. Confirm a customer cannot access another customer's order history or cancel another customer's order.
6. CI integration tests verify checkout inserts all order rows or none when a later item is unavailable or a later order insert fails.
7. Confirm legacy MD5 customer/admin accounts are upgraded only after a successful password check and fail closed if the upgrade query fails.
8. Confirm the initial-admin CLI script refuses web execution, rejects weak input, succeeds only when the admin table is empty, and refuses a second bootstrap attempt.

### Available Features:
- Online Food Preview
- User Account Create
- Food Order
- Food Order Manage
- Admin Panel
- Dashboard
- User Management
- Restaurant Add
- Restaurant Management
- Restaurant Category Add
- Category Management
- Menus
- Order
- Order Management
- Order and Delivery Management

### Instructions: How to Run?
1. After you finish downloading the project, unzip the project file and head over to your XAMPP/Laragon directory.
2. There you'll find a folder named "htdocs/www".
3. Inside the "htdocs" folder, paste the project folder (not the .zip one, but the extracted one).
4. Open your favorite browser; we recommend using Google Chrome or 【entity-Mozilla Firefox¦canonical_name=Mozilla Firefox】.
5. Then, go to the URL "http://localhost/phpmyadmin".
6. Create a Database "code_camp_bd_fos".
7. Click on the "Import" tab and choose the database file (.sql) which is provided under the folder naming "DATABASE FILE".
8. After setting up all these, go to the URL "http://localhost/[ PROJECT_FOLDER_NAME ]/"
9. Configure the database environment variables for PHP/Apache as described above, then create the initial admin account using the CLI-only setup below.

### Initial admin setup (fresh installations)

The SQL seed intentionally creates **no admin account**. Do not use or restore the old demo admin credentials from earlier copies of this project.

The CLI process must also receive the same `DB_HOST`, `DB_USER`, `DB_PASSWORD` and `DB_NAME` values used by the application; web-server environment settings are not automatically inherited by a separate terminal.

Set these environment variables in the same terminal/session used to run PHP:

- `FOOD_ADMIN_USERNAME` — 3–100 characters: letters, numbers, dot, underscore or hyphen.
- `FOOD_ADMIN_EMAIL` — a valid email address.
- `FOOD_ADMIN_PASSWORD` — at least 16 characters; use a unique password.

Then run from the repository root:

```bash
php scripts/create_initial_admin.php
```

The script is CLI-only and refuses to create an account if an admin already exists. It stores a `password_hash()` value and never prints the password. Keep the environment values out of source control and unset them after setup. The admin username has a unique database index.

For an **existing database** imported before these changes, back up the database and review the preflight queries at the top of each migration. Resolve duplicate admin usernames before applying `001_admin_username_unique.sql`; resolve duplicate customer usernames/emails and orphaned relationship rows before applying `002_relational_integrity.sql`. Apply each migration once. The second migration adds foreign keys with `ON DELETE RESTRICT`, so categories/restaurants with dependent records cannot be accidentally deleted. Existing admin accounts remain intact; successful legacy MD5 logins are upgraded by the login flow.

## Product Gallery

A vertical gallery of the existing project previews. The first five images show the customer-facing experience; the remaining images are administration-side previews from the original team project.

### 01 · Homepage and food discovery

![Homepage and food discovery — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220661697-31902983-6bcc-4804-864c-37bca11a9cb1.png)

*The landing experience introduces the ordering service and guides visitors toward restaurants and menus.*

---

### 02 · Restaurant listing

![Restaurant listing — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220664145-7817eed5-e56a-464a-b3aa-c81e837dd943.png)

*Restaurant browsing gives customers a starting point for exploring available food options.*

---

### 03 · Customer login

![Customer login — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220664347-8cbb77a8-8c64-4b4d-9f86-909286401a9e.png)

*The sign-in screen provides the customer entry point to account-based ordering.*

---

### 04 · Customer registration

![Customer registration — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220664419-cc79fae6-e834-426f-9950-93cd3ec77a26.png)

*The registration screen supports creating a customer account.*

---

### 05 · Order history

![Order history — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220664502-693d905d-928e-4867-ac70-587f424c5d85.png)

*Customers can review their previously placed orders.*

### 06 · Administration preview 01

![Administration preview 01 — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220664885-02d9d951-6249-4fdf-bf14-4c9c6c060725.png)

*An additional view of the administration interface and its management workflow.*

---

### 07 · Administration preview 02

![Administration preview 02 — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220664929-6fcaee2a-a3ad-44cd-8e23-0fd7dd66a990.png)

*An additional view of the administration interface and its management workflow.*

---

### 08 · Administration preview 03

![Administration preview 03 — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220664963-41a8fd30-b6b9-4bb6-8849-51a4983d6c35.png)

*An additional view of the administration interface and its management workflow.*

---

### 09 · Administration preview 04

![Administration preview 04 — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220665094-cf456075-395b-4f1c-97f9-19435b4fdf14.png)

*An additional view of the administration interface and its management workflow.*

---

### 10 · Administration preview 05

![Administration preview 05 — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220665181-3d522f74-7b54-4953-9149-5fe0168fc321.png)

*An additional view of the administration interface and its management workflow.*

---

### 11 · Administration preview 06

![Administration preview 06 — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220665234-0156a808-4dc7-47b2-b48e-499ea64912d3.png)

*An additional view of the administration interface and its management workflow.*

---

### 12 · Administration preview 07

![Administration preview 07 — Online Food Ordering System](https://user-images.githubusercontent.com/78216965/220665318-818c7bff-ad34-4d6f-95ce-36eb34565047.png)

*An additional view of the administration interface and its management workflow.*

> **Contribution note:** This was a team project. My documented contribution was the frontend home and menu UI; the administration-side previews are included to give context about the wider team-built system.

---

---

## What I Learned From This Project

- How to work in a team of 5 members on a single project
- How to divide work - Frontend, Backend, Database, Testing
- How to make responsive UI with HTML, CSS, Bootstrap
- How Frontend connects with Backend and Database in a real project
- How to use GitHub for team collaboration

## Author

**Matiur Rahaman** - Frontend Contributor (Home + Menu)  
B.Tech, Computer Science & Engineering  
Bengal Institute of Technology, Kolkata (MAKAUT) - 2023  
GitHub: https://github.com/matiur25580


## Uploaded image directory hardening

Administrator-uploaded restaurant and dish images are stored under `admin/Res_img/` and `admin/Res_img/dishes/`. The upload helper validates the uploaded file's actual MIME type, image metadata and 1 MiB size limit, then assigns a random image-only filename. Both upload directories now include Apache `.htaccess` rules that deny direct requests for server-side script extensions while leaving normal image files available to the application.

If deploying behind **Nginx**, remember that Nginx does not read `.htaccess`; add an equivalent deny rule for script extensions within both image locations in the server configuration. Keep uploaded files non-executable at the web-server level and do not configure a script handler for either directory. The automated test checks that both Apache deny files exist and contain the expected deny rule; it does not replace verification of the actual production web-server configuration.
