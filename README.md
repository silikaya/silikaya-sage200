# Silikaya · Sage 200 Evolution portal

Laravel 13 starter for a PHP portal targeting **Sage 200 Evolution 11.1.6** through the **Freedom Web Service**. The homepage is Laravel's welcome page. The first integration feature is a CLI discovery check. Customer screens, portal sign-in and business transactions are planned.

## Local development

Use PHP 8.4 with Laravel's standard extensions plus cURL, mbstring, XML, PDO SQLite and SQLite, Composer 2 and Node 24 with npm. In the prepared cloud workspace run `source /workspace/runtime/activate` first to load the local PHP and Composer tools. On other machines use your installed tools.

From the repository root on a fresh checkout:

```sh
cp -n .env.example .env
composer install
composer check-platform-reqs
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan test
php artisan serve --no-reload
```

Generate the app key only on first setup. Open http://127.0.0.1:8000 locally. Use `npm run dev` in another terminal for asset changes. The build uses system fonts. Commit both lockfiles when updating dependencies. Keep .env, vendor, node_modules and local databases private.

SQLite stores Laravel data such as users and sessions. Never point Laravel migrations at the Evolution company database. Only the server-side Laravel client should talk to Freedom. Laravel's HTTP client already provides Basic authentication, timeouts and test fakes.

## Connect a test company

Reference: supplied *Sage Evolution Freedom API Guidelines* (filename V1.00, page footers V1.04), pp. 2–4 and 43–47. Confirm the routes and formats with the installed 11.1.6 service before implementing business calls. The guide mixes REST examples and .NET service bindings.

1. On the Windows host, install the compatible Freedom service. In Evolution open Administrator → System Wizard → Services and configure Freedom and failover for the test company. Confirm Evolution Freedom Service is running in services.msc.
2. Verify registration locally using the guide's example `http://127.0.0.1:5000/freedom.core/registration/rest/help`. Substitute the actual binding. Port 5000 is an example. Loopback in a cloud container refers to that container.
3. Provide private routing from Laravel to a trusted HTTPS endpoint with a valid certificate. If Freedom only offers HTTP, terminate TLS at a trusted gateway on the Freedom host. Restrict access to the portal host and forward Authorization. Basic authentication alone does not encrypt credentials.
4. Set these server-only variables in the local .env or deployment secret store. Never use a VITE_ prefix or send agent credentials to a browser.

| Variable | Value |
| --- | --- |
| SAGE_FREEDOM_ORIGIN | HTTPS origin including optional port, e.g. https://freedom.example.com |
| SAGE_FREEDOM_COMPANY | Exact registered company path name, e.g. "Freedom Database", without URL encoding |
| SAGE_FREEDOM_AGENT | Dedicated least-privilege Evolution agent name in that company |
| SAGE_FREEDOM_PASSWORD | Corresponding agent password |

Run `php artisan config:clear` after local configuration changes, then `php artisan freedom:check`. It sends a Basic-authenticated GET to `/Freedom.Core/{encoded company}/SDK/Rest/help`, refuses redirects and expects HTTP 200 with CustomerFind in the response. Connection and total timeouts are 3 and 10 seconds. No account data is requested. Help may be public, so success does not validate company data access.

For 401/403 check the agent, permissions and gateway. For 404 check company registration and route casing. For a connection failure verify DNS, firewall, service binding and certificate trust. Never disable TLS checks. A customized help page may require adjusting the discovery check.

## Implementation sequence

1. **Validate a read.** From the installed SDK help capture the exact CustomerFind GET template and response media type. The guide shows CustomerFind{CODE}. Verify separators and encoding with a known test account. Check its code and active status against Evolution and record a sanitized fixture. Test an unknown code and denied access too.
2. **Build a read-only customer portal.** Extract a shared Freedom client, map only required fields and handle transport errors separately from business errors. Implement CustomerList with Account ordering, page 1 and size 10 initially. Enforce sign-in, company membership and account-level authorization on every request before displaying records. Keep balances and customer details out of logs.
3. **Expand to inventory and prices.** Verify warehouse, currency, tax and price-list rules against test-company results. Scope caches by company and permissions. Use bounded retries only for transient read failures.
4. **Gate sales orders separately.** Require explicit write permissions, validation, audit records and duplicate prevention. Reconcile ambiguous timeouts against Sage before resubmitting any POST. Test posting and reconciliation in a sandbox before enabling production writes.

The automated checks use simulated HTTP responses. Run the discovery command and compare a real test-company read before declaring the integration operational.
