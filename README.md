# KNIGHTSHOP

KNIGHTSHOP is a PHP and MySQL/MariaDB shoe-store application. The existing KNIGHTSHOP pages, JavaScript modules, CSS theme, and local product images remain the presentation baseline.

## Requirements

- Apache with PHP 8.2 or newer.
- MySQL or MariaDB 10.4 or newer.
- PHP extensions: `mysqli`, `mbstring`, and `fileinfo`.
- A writable private directory outside the web document root for payment proofs.

## Installation

1. Place the project in the Apache document root, for example `C:\xampp\htdocs\knighshop`.
2. Select the MySQL database named `knightshop` (with a `t`) in phpMyAdmin and import `knightshop.sql`.
3. With that same database selected, import `seed-products.sql` to add the shoe catalog and its product images, stock variants, and demo ratings.
4. If upgrading an existing KNIGHTSHOP database, back it up first, then run `database-updates.sql` against that database. Do not import the full dump over an existing store database.
5. Configure the database connection with the environment variables below. Local defaults are for development only.
6. Ensure the private payment-proof directory can be created and written to by the PHP/Apache process.
7. Open the project through Apache at `http://localhost/knighshop/`. Do not open PHP pages as local files.
8. Change the seeded demo passwords and placeholder bank details before using the application outside a local demo.

The seeded demo accounts are `admin@tokosepatu.com` and `pelanggan@tokosepatu.com`; both initially use the password `password`.

## Configuration

`koneksi.php` reads the following environment variables:

| Variable | Development default | Purpose |
| --- | --- | --- |
| `KNIGHTSHOP_DB_HOST` | `127.0.0.1` | MySQL/MariaDB host |
| `KNIGHTSHOP_DB_USER` | `root` | Database user |
| `KNIGHTSHOP_DB_PASSWORD` | empty | Database password |
| `KNIGHTSHOP_DB_NAME` | `knightshop` | Database name |
| `KNIGHTSHOP_PRIVATE_UPLOAD_DIR` | sibling `knightshop-private/payment-proofs` directory | Private payment-proof storage |

For deployment, use a dedicated database account with only the required database privileges and set a strong password. Set `KNIGHTSHOP_PRIVATE_UPLOAD_DIR` to an absolute path that is not served by Apache.

## Shared-hosting deployment

The files in VS Code do not update the live website automatically. Upload the project files to the hosting account's web root, preserving the `assets`, `css`, and `js` directories. Create a MySQL database and user in the hosting control panel, import `knightshop.sql`, then import `seed-products.sql` while that same database is selected. Configure the four `KNIGHTSHOP_DB_*` values using the host's supported environment-variable or private-configuration mechanism. Use the exact database host, database name, and username shown by the host; the local defaults (`127.0.0.1`, `root`, and an empty password) are not production credentials. Do not put database credentials in a publicly accessible file.

After deployment, open `products-api.php` directly: a successful setup should return JSON with HTTP 200. If it returns an error, check the hosting PHP error log for the database connection details. Confirm that the host provides PHP 8.2+, `mysqli`, `mbstring`, and `fileinfo`, and keep payment uploads outside the public web root.

The store's flat shipping cost and bank-transfer details are stored in the `settings` table. Admins can update these details under **Pengaturan**. Payment gateway processing is not configured; transfers and e-wallet receipts are verified manually.

### InfinityFree configuration

1. In InfinityFree Control Panel, create or select the MySQL database. Copy the exact MySQL hostname, database name, database username, and password.
2. Import `knightshop.sql`, then `seed-products.sql`, into the selected database in phpMyAdmin.
3. Configure `KNIGHTSHOP_DB_HOST`, `KNIGHTSHOP_DB_USER`, `KNIGHTSHOP_DB_PASSWORD`, and `KNIGHTSHOP_DB_NAME` using a method supported by the host. If environment variables are unavailable, update the fallback values in `koneksi.php` with the exact values from the control panel.
4. Upload the complete project, including `assets`, `css`, and `js`, and open `https://domain-anda/products-api.php`. A working deployment returns a JSON array. A DNS/redirect page or HTML response means the domain or hosting account itself is not active, not that the PHP code is broken.
5. Do not use `127.0.0.1`, `root`, or a local password on shared hosting. Keep database credentials private and never commit them to a public repository.

## Customer workflow

1. Browse the catalog and open a product to select a stocked size/color.
2. Add the selected variant to the cart; signed-in customer carts are stored in MySQL.
3. Select a saved address or enter delivery details during checkout.
4. Review the server-configured shipping cost, choose COD or a manual payment method, and submit the order.
5. For non-COD orders, upload a JPG, PNG, WebP, or PDF proof (maximum 5 MB) from **Histori Belanja**.
6. Track status and the shipment tracking number in order history. Customers may cancel pending orders or confirm receipt after shipment.
7. Manage profile, password, and delivery addresses at `profile.php`.

## Admin workflow

- Sign in with an admin account and open **Admin**.
- Review the dashboard; manage products, categories, brands, variants, stock, customers, reviews, orders, and store shipping settings.
- Verify a manual payment by moving an eligible order to **Dibayar**. A non-COD order must have an uploaded proof before it can be verified.
- Move an order through processing/packing/shipping; record the courier and tracking number in the order table.
- Use **Laporan** to filter the available sales, monthly, product/category, stock, payment, and customer summaries. Reports can be printed or exported as CSV.
- Review important administrative changes under **Log Aktivitas**.

## Security and data handling

- Passwords use PHP's password hashing APIs; database operations use prepared statements.
- State-changing JSON and upload requests require a session CSRF token. Sessions use strict mode and HTTP-only, SameSite cookies; session IDs rotate after authentication and password changes.
- Login attempts are limited per account/IP pair. Roles and active account status are revalidated on protected API requests.
- Checkout recalculates variant prices, available stock, promotions, and shipping on the server in a database transaction.
- Payment files are MIME-checked, size-limited, randomly named, stored outside the public directory by default, and served only through an authenticated endpoint.
- Order status changes, stock adjustments, and key admin actions are recorded in history/audit tables.

## Current scope notes

This project remains a lightweight native-PHP implementation. It does not include email delivery for password reset or email verification, an automated payment gateway, product-image uploads, product editing, a complete wishlist UI, or PDF/Excel export. Product and brand records can be added and deactivated; products support size/color variants and stock adjustments, but variant price/size editing is not provided. Validate these requirements before treating the store as production-ready.
