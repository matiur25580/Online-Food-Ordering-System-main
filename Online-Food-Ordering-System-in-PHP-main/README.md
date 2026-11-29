# Online-Food-Ordering-System-in-PHP

Online Food Ordering System in PHP

### Available Features:

<li> Online Food Preview
<li> User Account Create
<li> Food Order 
<li> Food Order Manage
<li> Admin Panel
<li> Deshbord
<li> User Management
<li> Resturent Add
<li> Resturent Management
<li> Resturent Category Add
<li> Catagory Management
<li> Menus
<li> Order
<li> Order Management
<li> Order and Delivary Management
<li> Etc.

### Instructions: How to Run?

1.  After you finish downloading the project, unzip the project file and head over to your XAMPP/Laragon directory. <br/>
2.  There you’ll find a folder named “htdocs/www”. <br/>
3.  Inside the “htdocs” folder, paste the project folder (not the .zip one, but the extracted one). <br/>
4.  Open your favorite browser; we recommend using Google Chrome or Mozilla Firefox. <br/>
5.  Then, go to the URL “http://localhost/phpmyadmin“. <br/>
6.  Create a Database "code_camp_bd_fos". <br/>
7.  Click on the “Import” tab and choose the database file (.sql) which is provided under the folder naming “DATABASE FILE”. <br/>
8.  After setting up all these, go to the URL “http://localhost/[ PROJECT_FOLDER_NAME ]/“ <br/>
9.  All the login details are provided inside the project folder, check that out and enter them in order to use it. <br/>

### Admin Login Info Details

Email : ccbd <br/> Password: Watch This Youtube <a href = "https://www.youtube.com/watch?v=cQNX1PgWqL4&lc=UgxOVgDFfPgSoNiGlzJ4AaABAg" target="_blank"> Video </a> <br/> Subcribe my You tube Channel \***\* <a href="https://www.youtube.com/channel/UChYhUxkwDNialcxj-OFRcDw" target="_blank">Subscribe</a> \*\***

Subcribe my You tube Channel \***\* <a href="https://www.youtube.com/channel/UChYhUxkwDNialcxj-OFRcDw" target="_blank">Subscribe</a> \*\***

Author : MH RONY <br/> Website Link: https://developerrony.com <br /> GitHub Link: https://github.com/dev-mhrony <br /> Youtube Video Link:https://www.youtube.com/channel/UChYhUxkwDNialcxj-OFRcDw <br /> Youtube Channel Link: https://www.youtube.com/channel/UChYhUxkwDNialcxj-OFRcDw

## Frontend Preview

![screencapture-localhost-OnlineFood-PHP-2023-02-22-20_44_35](https://user-images.githubusercontent.com/78216965/220661697-31902983-6bcc-4804-864c-37bca11a9cb1.png)

![screencapture-localhost-OnlineFood-PHP-restaurants-php-2023-02-22-20_44_47](https://user-images.githubusercontent.com/78216965/220664145-7817eed5-e56a-464a-b3aa-c81e837dd943.png)

![screencapture-localhost-OnlineFood-PHP-login-php-2023-02-22-20_44_59](https://user-images.githubusercontent.com/78216965/220664347-8cbb77a8-8c64-4b4d-9f86-909286401a9e.png)

![screencapture-localhost-OnlineFood-PHP-registration-php-2023-02-22-20_45_09](https://user-images.githubusercontent.com/78216965/220664419-cc79fae6-e834-426f-9950-93cd3ec77a26.png)

![screencapture-localhost-OnlineFood-PHP-your-orders-php-2023-02-22-20_46_27](https://user-images.githubusercontent.com/78216965/220664502-693d905d-928e-4867-ac70-587f424c5d85.png)

## Backend Preview

![01](https://user-images.githubusercontent.com/78216965/220664885-02d9d951-6249-4fdf-bf14-4c9c6c060725.png)

![02](https://user-images.githubusercontent.com/78216965/220664929-6fcaee2a-a3ad-44cd-8e23-0fd7dd66a990.png)

![03](https://user-images.githubusercontent.com/78216965/220664963-41a8fd30-b6b9-4bb6-8849-51a4983d6c35.png)

![04](https://user-images.githubusercontent.com/78216965/220665094-cf456075-395b-4f1c-97f9-19435e6820bb.png)

![05](https://user-images.githubusercontent.com/78216965/220665181-3d522f74-7b54-4953-9149-5fe0168fc321.png)

![06](https://user-images.githubusercontent.com/78216965/220665234-0156a808-4dc7-47b2-b48e-499ea64912d3.png)

![07](https://user-images.githubusercontent.com/78216965/220665318-818c7bff-ad34-4d6f-95ce-36eb34565047.png)

![08](https://user-images.githubusercontent.com/78216965/220665496-113b0bc2-009d-41a7-a70c-46e4fefc2682.png)

## Customer security and cart request flow

- Customer sessions are initialized through `connection/session.php` before page output. Session cookies are HttpOnly and SameSite=Lax; Secure is enabled when the request uses HTTPS.
- Customer login and registration accept POST requests with the shared session CSRF token. Successful login rotates the session ID and CSRF token.
- Logout uses a confirmation page on GET and performs the actual session/cookie cleanup only after a CSRF-protected POST.
- Cart changes are handled as POST-only actions included by `dishes.php`. They use the shared CSRF token, validate item IDs and quantities, and load current product data from the database. An item must belong to the restaurant currently being viewed.
- Checkout re-reads prices from the database and writes all order rows in a transaction. It does not trust cart-supplied prices.

### Manual security verification checklist

- [ ] Submit cart add/remove/empty requests without a CSRF token and confirm they are rejected.
- [ ] Submit cart mutations using GET and confirm they are rejected.
- [ ] Try to add a dish ID belonging to a different restaurant and confirm it is rejected.
- [ ] Try invalid, array-shaped, zero, negative, and over-limit quantities.
- [ ] Open `product-action.php` directly and confirm it does not expose the include-only controller.
- [ ] Open logout confirmation with GET and confirm the session remains active until the CSRF-protected POST is submitted.
- [ ] Confirm unsupported logout methods return HTTP 405.
- [ ] Confirm login rotates the session ID and invalidates the previous ID.
- [ ] Confirm disabled customer accounts cannot log in or continue protected account/order actions.

These checks are a manual test plan; they are not represented as completed runtime tests.


## Single-restaurant cart boundary

- An active cart is bound to the first restaurant from which an item is added. Attempts to add or remove items through a different restaurant context are rejected.
- Checkout re-reads every dish and verifies its current restaurant matches the cart's recorded restaurant before inserting any order rows.
- Emptying a cart clears both its items and restaurant context. Legacy non-empty carts without a restaurant context are treated as ambiguous and must be cleared before checkout.
- Automated integration coverage verifies restaurant binding, cross-restaurant rejection, legacy-cart rejection, and clean reset behavior.

## Customer order cancellation history

- Customers can cancel only their own pending orders. The cancellation endpoint verifies ownership and status under a database row lock.
- A successful cancellation changes the order status to `rejected` and appends a customer-cancellation entry to the order remark history in the same transaction. If either write fails, both are rolled back.
- Repeated cancellation attempts and attempts against another customer's order are rejected without creating duplicate history entries.

## Admin customer and order data protection

- The customer list escapes database-backed values before rendering and exposes account block/unblock actions only through CSRF-protected POST requests.
- Customer status updates accept only the supported values `0` (blocked) and `1` (active), use prepared statements, and reject stale concurrent changes.
- The customer edit form validates scalar inputs, checks username/email conflicts, uses prepared statements, and hashes a replacement password only when one is supplied.
- Customer and order records are retained to protect historical order and remark references. Use customer block/unblock controls and the order status lifecycle instead of hard-deleting history.
- Admin order and customer detail views render database values as escaped text.

### Admin security verification checklist

- [ ] Submit customer status changes without a CSRF token and confirm they are rejected.
- [ ] Try array-shaped IDs/status values and status values other than `0` or `1`.
- [ ] Confirm blocked customers cannot log in or continue protected account/order actions.
- [ ] Submit customer edit requests with invalid email, phone, overlong fields, duplicate username/email, and array-shaped values.
- [ ] Confirm leaving the new-password field blank preserves the existing password.
- [ ] Confirm customer/order list values containing HTML markup render as text.
- [ ] Confirm customer and order hard-delete endpoints no longer delete historical records.

These are manual test cases; they have not been run against a live PHP/MySQL browser environment.


## Admin authentication and session validation

- Protected admin pages load the shared session bootstrap and require a positive numeric admin ID in the session.
- Every protected admin request verifies that the admin ID still exists and that its stored password hash still matches the fingerprint captured at login. Deleting an admin account or changing its password invalidates existing sessions and the admin CSRF token; database verification failures fail closed.
- Admin login rejects non-scalar username/password input, uses a generic authentication error, and regenerates the session ID after successful authentication.
- Legacy 32-character MD5 admin passwords are upgraded to `password_hash()` only after a successful password match. The update is conditional on the stored legacy hash still matching, so a concurrent password change cannot be overwritten; failed upgrades do not establish a session.
- Admin state-changing requests use the admin-specific CSRF token and POST-only handlers. Logout is a confirmation page on GET/HEAD and requires a CSRF-protected POST to destroy the session and expire its cookie.
- Dashboard query failures are logged server-side and shown as an unavailable value instead of triggering row-count errors.

### Admin authentication regression checklist

- [ ] Attempt login with array-shaped username/password parameters and confirm a generic invalid-credentials response.
- [ ] Confirm successful login rotates the session ID and CSRF token.
- [ ] Delete an admin row or change its password while its session is active and confirm the next protected request invalidates that session.
- [ ] Simulate a database error during admin-session verification and confirm protected pages fail closed.
- [ ] Confirm stale or malformed admin session IDs cannot access protected routes.
- [ ] Confirm unsupported methods on the login/logout routes return HTTP 405.
- [ ] Confirm logout GET/HEAD does not destroy the session and logout POST without a valid CSRF token is rejected.
- [ ] Confirm a failed legacy MD5 password upgrade does not create an authenticated admin session.
- [ ] Confirm dashboard count/earnings query failures are logged and rendered as unavailable.

These are manual verification cases. Browser-level session tests and live PHP/MySQL integration checks have not yet been executed.
