# Silikaya · Sage 200 Evolution portal

Laravel 13 starter for a PHP portal targeting **Sage 200 Evolution 11.1.6** through the **Freedom Web Service**. Staff sign in with a portal email and password. The server connects to Freedom with separately configured agent credentials.

## Local development

Use PHP 8.4 with Laravel's standard extensions plus cURL, mbstring, XML, PDO MySQL, PDO SQLite and SQLite (tests), Composer 2 and Node 24 with npm. In the prepared cloud workspace run `source /workspace/runtime/activate` first to load the local PHP and Composer tools. On other machines use your installed tools.

### Prepare a fresh checkout

Run these commands from the repository root. In PowerShell use `Copy-Item .env.example .env` instead of `cp -n` on a fresh checkout. Preserve any existing environment file and application key. The key protects encrypted customer details and is used for duplicate detection.

```sh
cp -n .env.example .env
composer install
composer check-platform-reqs
php artisan key:generate
npm ci
npm run build
```

### Initialize MariaDB

Keep the portal database separate from the Sage Evolution company database. Never run Laravel migrations against Sage. [database/setup/mariadb.sql](database/setup/mariadb.sql) creates `silikaya_portal` and its 11 tables with indexes and foreign keys. The only inserted rows record the six Laravel migrations included in this snapshot. No portal users, passwords, access grants, sessions or customer records are bundled.

**New database only.** Import once using an account authorized to create databases. Run from the repository root with a client that stops on errors. Do not use `--force` for this import. If the database already exists, skip the snapshot and use the migration instructions below. Replace the host and port as needed.

```sh
mariadb --host=127.0.0.1 --port=3306 --user=root --password < database/setup/mariadb.sql
```

With XAMPP in PowerShell, use the client's source command. The following example uses port 3317 for an isolated instance.

```powershell
& C:\xampp\mysql\bin\mysql.exe --host=127.0.0.1 --port=3317 --user=root --password --abort-source-on-error --execute="source database/setup/mariadb.sql"
```

Provision a dedicated database login through your database administrator. For a local TCP connection the following example grants permissions for the portal and migrations. Replace the password placeholder with a unique secret before execution. Use a separate migration account for deployments where the application should have only SELECT, INSERT, UPDATE and DELETE.

```sql
CREATE USER 'portal'@'127.0.0.1' IDENTIFIED BY '<replace-with-a-unique-random-password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP
    ON `silikaya_portal`.* TO 'portal'@'127.0.0.1';
```

Set `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, the actual `DB_PORT`, `DB_DATABASE=silikaya_portal`, `DB_USERNAME=portal` and `DB_PASSWORD` in the private `.env`. Configure the four Freedom settings below, including the registered company path, before creating the first administrator.

**After import or on an existing installation**, run the following commands. You can also start with a provisioned empty database and let Laravel create all tables from migrations. Back up existing installations before upgrades. PHPUnit uses in-memory SQLite.

```sh
php artisan config:clear
php artisan migrate
php artisan migrate:status
php artisan test
```

### Create the first administrator with a temporary password

Before opening registration, replace the example email with the administrator's real address. Run the [Artisan provisioning command](routes/console.php) in a trusted terminal.

```sh
php artisan portal:admin admin@example.com --temporary
php artisan serve --no-reload
```

Enter a unique temporary password of 12 to 72 bytes at the hidden prompt. Send it privately to the administrator. The command stores a hash and creates company-specific grants for user retrieval and editing plus customer retrieval and creation. It refuses an existing email without changing that account.

At [first sign-in](http://127.0.0.1:8000/login), the administrator must replace the temporary password under **Account** before using the portal. The account remains an administrator after the password change. Existing installations with an administrator can skip this step. No shared default password or local credential file is required.

Keep both lockfiles in version control. Keep `.env`, database files, credential files, `vendor` and `node_modules` private.

### Restart the configured Windows checkout

The isolated XAMPP MariaDB data directory is under the ignored `storage/portal-db` directory. The server listens on loopback port 3317. After a reboot, start it in one PowerShell terminal from the project root, then start Laravel in another. Skip any process already running.

```powershell
& C:\xampp\mysql\bin\mysqld.exe "--defaults-file=$PWD\storage\portal-db\data\my.ini" --console
```

```powershell
$env:Path = "$PWD\vendor\local-php84;$env:Path"
php artisan serve --no-reload
```

The local database administration settings are in `storage/portal-db/admin.cnf`. Stop the isolated instance cleanly with `& C:\xampp\mysql\bin\mysqladmin.exe "--defaults-file=$PWD\storage\portal-db\admin.cnf" shutdown`. Do not commit or share the data directory.

## Portal access


1. Staff register at `/register` or sign in at `/login`. New accounts have no grants. Email ownership is not automatically verified.
2. An administrator should verify the staff member's identity, then open **Access rights**, select customer actions and save. Unchecking every action revokes customer access. The next request rechecks the current company's grants.
3. Each `access_rights` row is unique by user, company and module. Retrieve allows case-insensitive lookup by full code across that company. Add allows a confirmed customer submission. Edit and delete are stored for future customer routes. Staff cannot grant themselves administrator privileges through registration. Only the CLI provisions new administrators.
4. The web forms use Laravel sessions and CSRF protection. The server enforces the same permissions on direct requests. The CLI commands are for trusted machine operators.

| Portal endpoint | Required access |
| --- | --- |
| GET /, GET /account, PUT /account/password, POST /logout | Signed in |
| POST /customers/lookup | customers.retrieve |
| GET /customers/create | customers.add |
| POST /customers | customers.add |
| GET /access | users.retrieve |
| PUT /access/{user} | users.retrieve and users.edit |

The create form sends a real `CustomerInsert` POST after confirmation. The Customer, Tax and Contact details sections map validated inputs to the installed CustomerDto contract in app/CustomerForm.php. Code comparisons ignore letter case and the portal displays the code returned by Sage. Suggestions for groups, areas, reps, ageing periods and price lists come from the first 100 entries per list and are cached for five minutes. Where suggestions are unavailable, enter known Sage codes or IDs manually. The contract was inspected locally and covered with HTTP fakes. Verify a permitted test record in a sandbox before production use. The portal reserves a keyed hash of each company/customer code in `customer_submissions` and records the submitting user, timestamps and outcome. Repeated submissions are blocked, including rejected and uncertain results. Operators must check Sage before manually releasing any failed reservation. Keep the application key stable.

Fields marked **Portal only** have no verified mapping in the installed CustomerInsert contract. These include several account flags, price list, ageing period, passport and multiple delivery addresses. They are encrypted with the portal key in customer_submissions. They do not change Sage accounting, tax or processing settings. Apply them in Evolution separately when required. Users with customer retrieval rights can view these details on lookup after Freedom accepts the submission. Invalid drafts are encrypted for the next form request. Keep access restricted to staff authorized to see identity and contact information.

## Connect a test company

Reference: supplied *Sage Evolution Freedom API Guidelines* (filename V1.00, page footers V1.04), pp. 2–4 and 43–47. Confirm the routes and formats with the installed 11.1.6 service before implementing business calls. The guide mixes REST examples and .NET service bindings.

1. On the Windows host, install the compatible Freedom service. In Evolution open Administrator → System Wizard → Services and configure Freedom and failover for the test company. Confirm Evolution Freedom Service is running in services.msc.
2. Verify registration locally using the guide's example `http://127.0.0.1:5000/freedom.core/registration/rest/help`. Substitute the actual binding. Port 5000 is an example. Loopback in a cloud container refers to that container.
3. For remote access, provide private routing to a trusted HTTPS endpoint with a valid certificate. If Freedom only offers HTTP, terminate TLS at a trusted gateway on the Freedom host. Restrict access to the portal host and forward Authorization. Basic authentication alone does not encrypt credentials.
4. Set these server-only variables in the local .env or deployment secret store. Never use a VITE_ prefix or send agent credentials to a browser.

| Variable | Value |
| --- | --- |
| SAGE_FREEDOM_ORIGIN | HTTPS origin including optional port, e.g. https://freedom.example.com. For a local HTTP listener use http://127.0.0.1:5000 |
| SAGE_FREEDOM_COMPANY | Exact registered company path name, e.g. "Freedom Database", without URL encoding |
| SAGE_FREEDOM_AGENT | Dedicated least-privilege Evolution agent name in that company |
| SAGE_FREEDOM_PASSWORD | Corresponding agent password |

Both CLI commands try HTTPS first. An explicit HTTP origin permits a retry on the same port only in Laravel's `local` or `testing` environment, only for `127.0.0.1`, `[::1]` or `localhost` (pinned to IPv4 loopback), and only when TLS reports "wrong version number" from a plaintext listener. Certificate errors, redirects and HTTP errors never trigger fallback. HTTPS origins always require TLS.

Run `php artisan config:clear` after local configuration changes, then `php artisan freedom:check`. It sends a Basic-authenticated GET to `/Freedom.Core/{encoded company}/SDK/Rest/help`, refuses redirects and expects HTTP 200 with CustomerFind in the response. Connection and total timeouts per attempt are 3 and 10 seconds. No account data is requested. Help may be public, so success does not validate company data access.

## Validate one customer

Use the company path from `Registration/Rest/GetRunningServices`. Run `php artisan freedom:customer` and enter the test code in any letter case at the hidden prompt. The command reports whether the code matched and prints the boolean active flag. It does not print the customer record.

The installed SDK advertises `GET /Freedom.Core/{company}/SDK/Rest/CustomerFind?code={CODE}`. The code is a URL-encoded query value. A successful read returned `application/json; charset=utf-8`. The sanitized subset is in `tests/Fixtures/freedom-customer.json`. An unknown code returned HTTP 200 with an empty body and no content type. Missing authentication returned an HTTP 500 XML fault containing `Access Denied!`.

For the live check, the first account ordered by `Client.Account` in Evolution matched the lookup code. The active flag agreed with the one-record XML response from `CustomerList?orderby=Account&pageNumber=1&pageSize=1`. The SQL credit hold field is separate from active status. No direct SQL connection is needed by the application.

For 401/403 check the agent, permissions and gateway. For 404 check company registration and route casing. For a connection failure verify DNS, firewall, service binding and certificate trust. Never disable TLS checks. A customized help page may require adjusting the discovery check.

## Implementation sequence

1. **Validate a read (completed on the test server).** Repeat the single-customer check above after changing the service or company.
2. **Extend customer access.** Sign-in, module permissions and single-customer lookup are implemented. Implement CustomerList with Account ordering, page 1 and size 10 initially. Add per-customer restrictions before opening access to staff who should only see selected accounts. Keep balances and customer details out of logs.
3. **Expand to inventory and prices.** Verify warehouse, currency, tax and price-list rules against test-company results. Scope caches by company and permissions. Use bounded retries only for transient read failures.
4. **Gate sales orders separately.** Require explicit write permissions, validation, audit records and duplicate prevention. Reconcile ambiguous timeouts against Sage before resubmitting any POST. Test posting and reconciliation in a sandbox before enabling production writes.

The automated checks use simulated HTTP responses. Run discovery and compare a real test-company read when configuring a new installation.
