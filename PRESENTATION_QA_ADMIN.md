# CirculAPU Admin and Shared-Code Presentation Guide

Prepared from the current repository state for the contributor whose commits use
`leegynpaul123456@gmail.com`.

## 1. Your actual scope

Git blame attributes essentially all current code in `Admin/` to you. It also
attributes nearly all of the shared authentication, routing, profile, navigation,
simulation, and base styling code to you. Teammates' Manager, Auditor, and Member
feature pages are integrations, not code you should claim as your own. PHPMailer is
a third-party library: say that you integrated it; do not say that you wrote it.

Your main scope is:

- Admin dashboard, user management, reports, analytics, logs, notifications, tiers,
  and role simulation.
- Login, logout, sign-up, OTP, password reset/change, profile settings, and role
  routing.
- Shared header, sidebar, mobile bottom navigation, settings panel, about page,
  database connection, and most shared CSS.

## 2. The 40-second overview to memorise

> CirculAPU is a PHP and MySQL circular-economy platform with four roles: Member,
> Manager, Auditor, and Admin. My main responsibility was the Admin module and the
> shared platform layer. The shared layer authenticates users, stores their identity
> and role in a PHP session, routes them to the correct dashboard, and renders
> role-specific navigation. The Admin module provides user and tier management,
> report resolution, system logs, notifications, analytics, and read-only role
> simulation. I used prepared statements for user-controlled database values,
> output escaping against XSS, CSRF tokens for important mutations, and transactions
> for operations that must succeed atomically.

## 3. Request lifecycle and architecture

1. Apache serves a PHP page.
2. `session_start()` restores server-side session data using the browser's session
   cookie.
3. Protected pages check `$_SESSION['user_id']` and the required role.
4. The page includes `db.php`, which creates the MySQLi connection.
5. PHP validates GET/POST data and runs SQL.
6. Results are rendered into HTML with `htmlspecialchars()` where text can be
   influenced by a user or the database.
7. `sidebar.php`, `header.php`, `right_bar.php`, and `bottom_nav.php` provide the
   common shell.
8. CSS applies a role colour theme and responsive layouts; JavaScript handles small
   client-side interactions.

Important distinction: PHP and SQL execute on the server. HTML/CSS/JavaScript run
in the browser. JavaScript can improve the interface, but security validation must
still happen in PHP because browser code can be bypassed.

## 4. PHP syntax used throughout

- `$_GET` reads URL query parameters, normally for searches, filters, IDs, and pages.
- `$_POST` reads submitted form bodies, normally for state-changing actions.
- `$_SESSION` stores logged-in identity and role on the server between requests.
- `$_SERVER['REQUEST_METHOD']` distinguishes GET from POST.
- `??` supplies a safe fallback when an array key is absent.
- `trim()` removes surrounding whitespace.
- `(int)` and `(string)` make expected types explicit.
- `in_array($value, $allowed, true)` performs strict allow-list validation.
- `require_once` loads required code once; `include` inserts reusable page UI.
- `header('Location: ...'); exit();` redirects and then stops execution. The `exit()`
  matters because a redirect header does not itself stop PHP.
- `prepare()`, `bind_param()`, and `execute()` keep values separate from SQL syntax.
  In bind types, `s` means string and `i` means integer.
- `fetch_assoc()` returns one database row as an associative array.
- `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` turns HTML metacharacters into safe
  text and is the main output defence against reflected/stored XSS.
- `urlencode()` is for one URL component; `http_build_query()` safely builds a query
  string from an array.
- `try/catch` allows database failures to be handled without exposing internals.
- `begin_transaction()`, `commit()`, and `rollback()` make a multi-query operation
  all-or-nothing.
- `FOR UPDATE` locks the selected row until the transaction finishes, preventing two
  administrators from making conflicting decisions simultaneously.

## 5. Shared entry, database, and routing files

### `index.php`

This is the smallest entry point. It redirects `/CirculAPU/` to `login.php`. It has
no interface or database work.

### `db.php`

- Lines 4-10 enforce simulation read-only mode. If a simulated session attempts a
  request other than GET or HEAD, the server returns HTTP 403 and exits. This is
  stronger than relying only on disabled buttons.
- Lines 13-16 define the local XAMPP connection values.
- Line 19 constructs a `mysqli` connection in `$conn`.
- Lines 22-24 stop with an error if MySQL cannot be reached.

Defence answer: centralising the connection avoids repeating configuration. In a
production version, credentials would come from environment variables, connection
errors would be logged rather than displayed, and the connection would explicitly
set `utf8mb4` everywhere.

### `dashboard.php`

- Starts the session and rejects unauthenticated access.
- Reads `user_role` and uses a `switch` to redirect Admin, Manager, Auditor, or
  Member to the correct dashboard.
- An unknown role destroys the session and returns to login. This is fail-closed
  behaviour.

### `about.php`

This is a protected shared informational page. It derives a role-specific body
class such as `role-admin`, includes the common navigation shell, and renders the
project purpose and team information. Dynamic role text is escaped.

## 6. Authentication and account lifecycle

### `login.php`

`recordSuccessfulLogin()`:

- Finds the largest numeric part of a `LOG...` ID, adds one, pads it to three
  digits, and inserts a `Login` row into `systemlog`.
- It retries up to three times because MAX-plus-one IDs can collide when requests
  happen together.
- It reads back `timeLogged` so the profile page can display the latest login.
- If logging fails, authentication still succeeds; the failure is written to the
  server error log. Audit logging is useful but should not lock a valid user out.

Remember-me branch:

- If there is no session but a `remember_user_id` cookie exists, the code reconstructs
  session identity from four cookies.
- It optionally retrieves a missing email and records another successful login.
- A normal existing session is redirected straight to `dashboard.php`.

POST login branch:

- Reads email and password and rejects empty fields.
- Looks up the account by email using a prepared statement.
- Uses `password_verify()` for hashes. It temporarily accepts a plaintext legacy
  password and immediately upgrades it with `password_hash()`.
- Saves ID, name, role, email, and login time in the session.
- If Remember Me is selected, cookies last 30 days.
- Both an unknown email and incorrect password return the same generic message,
  reducing account enumeration.

Critical limitation to state honestly: the query currently does not require an
`Active` status, and the remember-me cookies contain trusted identity/role data
without a random server-validated token. They also lack explicit Secure, HttpOnly,
and SameSite options. A production design should use an opaque random selector and
validator stored hashed in the database, check account status on every restoration,
regenerate the session ID after login, and set secure cookie attributes.

### `logout.php`

- Clears the in-memory session array and destroys the server-side session.
- Expires all four remember-me cookies by setting dates in the past.
- Redirects to login and exits.

### `signup.php`

This implements a two-step workflow in one page.

OTP endpoint:

- A POST with `action=send_otp` returns JSON rather than HTML.
- It sanitises and validates the email, creates a six-digit OTP, and binds the OTP
  to that email in the session.
- PHPMailer is configured as an SMTP client using Gmail, STARTTLS, and port 587.
  The library handles the SMTP protocol; your code supplies configuration, sender,
  recipient, subject, and HTML body.
- Success or failure is returned as JSON to `fetch()`.

Step 1:

- Preserves name, email, and verification code after form submissions.
- `go_to_step2` checks required values and requires both the OTP and email to equal
  their session values. Binding the OTP to the email prevents changing the address
  after requesting the code.

Step 2:

- Requires matching passwords with at least eight characters, uppercase,
  lowercase, and a number or listed symbol.
- Checks email uniqueness with a prepared query.
- Generates the next `U###` ID, hashes the password with bcrypt, inserts an Active
  Member with zero EcoPoints, and assigns starting tier `T001` in `UserTier`.
- Clears OTP session values and redirects after a success message.

Browser JavaScript:

- `triggerSendOTP()` validates that an email exists, sends URL-encoded data with
  `fetch()`, parses JSON, and updates button/status text.
- `togglePasswordVisibility()` switches an input between `password` and `text`.
- Live requirement indicators use regular expressions to show password strength.
- `goBackToStep1()` changes the hidden step and submits the form.

Limitations: the mail credential must never be hard-coded; the current OTP uses
`rand()`, has no expiry, resend throttle, attempt limit, or one-way storage. Use
`random_int()`, store a hash plus expiration, rate-limit by account/IP, invalidate
after use, and place SMTP secrets in environment variables. The user insert and
tier insert should also share a database transaction.

### `send-otp.php`

This is a standalone version of the signup OTP endpoint. It repeats PHPMailer setup,
email validation, session OTP storage, and a JSON response. The current signup page
calls its own inline endpoint, so this file is redundant/legacy. A clean refactor
would keep one endpoint and one reusable mail configuration to avoid inconsistent
behaviour.

### `reset_password.php`

- The reset OTP endpoint first checks that the email exists, then emails a session-
  stored code through PHPMailer.
- Step 1 verifies the code and email; step 2 validates and hashes the new password.
- The update uses a prepared statement keyed by email, clears reset session values,
  and redirects to login.
- Its JavaScript mirrors signup: asynchronous OTP request, status feedback, password
  visibility and rules, and back navigation.

Limitations are similar to signup: exposed configuration, no OTP expiry/rate limit,
and no CSRF protection. It also creates a second database connection manually rather
than consistently using `db.php`. A stronger reset flow uses a one-time random token
stored hashed with a short expiry and revokes existing login/remember tokens after
the password changes.

### `change_password.php`

- Requires a logged-in session and loads the shared database.
- Creates a 32-byte random CSRF token represented as hexadecimal.
- On POST, safely reads four fields and queries the current Active user.
- `hash_equals()` performs timing-safe token comparison.
- It verifies the current password, then checks confirmation, minimum length,
  uppercase, lowercase, and digit requirements.
- It hashes and updates the password through a prepared statement.
- It records a system-log entry where possible, rotates the CSRF token, and uses the
  Post/Redirect/Get pattern with `?updated=1` to prevent resubmission on refresh.
- The HTML renders three password fields and the JS toggles visibility.

The plaintext fallback for the current password exists for legacy data migration,
but should be removed once all stored passwords are hashes.

### `profile_setting.php`

- Loads the logged-in user and falls back to session data only if the database row
  is unavailable.
- `?edit=1` controls view versus edit mode.
- A dedicated CSRF token protects name/email changes.
- POST validates name length, email format, and duplicate email ownership.
- It updates the user with a prepared statement, writes an Update system log, updates
  session display values, rotates the token, and redirects.
- Additional queries load five recent `systemlog` activities and the last password-
  change record. Last login comes from the database or current session.
- HTML conditionally renders text or form inputs, account badges, dates, activity,
  and an Admin-only link to filtered system logs.

## 7. Shared layout and browser behaviour

### `header.php`

- Starts a session only if one is not already active, avoiding duplicate-start
  warnings.
- Reads display identity and role, maps each role to its dashboard and notification
  page, and defines searchable feature links for that role.
- Renders the mobile brand, feature search, notification button, and profile button.
- Includes `right_bar.php` and `bottom_nav.php` once.
- JavaScript filters the role feature array, renders results using `createElement`
  and `textContent`, supports arrow keys/Enter/Escape, updates ARIA state, closes on
  outside click, and opens/closes the settings drawer.

Using `textContent` for results is safer than injecting a string with `innerHTML`.

### `sidebar.php`

- Detects the current filename and role.
- A PHP `switch` renders only the links relevant to Admin, Auditor, Manager, or
  Member. Arrays of related filenames keep the correct section highlighted on child
  pages.
- JavaScript manages the mobile drawer/backdrop and Escape key.
- Desktop collapse state is stored in `localStorage`, so it persists between pages
  without involving the server.

### `right_bar.php`

The settings drawer links to profile, password, and about pages. The logout buttons
open an accessible confirmation dialog. JavaScript closes the drawer, handles
Cancel, backdrop click, and Escape, while the confirmed action is a POST form to
`logout.php`.

### `bottom_nav.php`

PHP maps each role to a compact set of mobile links. It loops through tuples of
label, URL, icon key, and active pages. Most icons are inline SVG; Manager-specific
icons can use PNG files. `aria-current="page"` identifies the active destination for
assistive technology.

### `simulation_header.php` and `revert_simulation.php`

- The banner recognises either a query-based preview or the legacy session-based
  simulation.
- In query preview it captures clicks and all submits. In legacy simulation it
  blocks non-GET forms in the browser.
- Server-side `db.php` separately blocks non-GET/HEAD operations, so disabling JS
  does not restore write access.
- Revert restores the saved Admin identity, clears every simulation flag, and
  returns to the simulation selector.

## 8. Admin helper layer

### `Admin/admin_helpers.php`

`adminNextIdentifier()`:

- Uses an internal allow-listed definition map for table, ID column, prefix, and
  substring position.
- Extracts numeric suffixes, finds the maximum, adds one, pads to three digits, and
  returns IDs such as `LOG007`, `ET012`, `U009`, or `T004`.
- The allow-list matters because SQL identifiers cannot be bound as normal prepared-
  statement values.

`adminWriteSystemLog()` creates a new log ID and inserts who acted, the action,
reference type/ID, and description.

`adminWriteEcoPointTransaction()` returns immediately for a zero change. Otherwise,
it records signed points, derives Earned versus Deducted, labels the source as an
Admin adjustment, and references the Admin who made it.

`adminCsrfToken()` lazily creates a cryptographically random session token.
`adminVerifyCsrfToken()` compares a submitted token with `hash_equals()`.

Known design trade-off: MAX-plus-one human-readable IDs are simple to demonstrate
but can race under concurrency. Database auto-increment keys or a dedicated sequence
would be safer at scale.

## 9. Admin pages

### `admin_dashboard.php`

- Protects the route, enables strict MySQLi exceptions, sets Kuala Lumpur time, and
  defines helpers for escaping, friendly dates, activity verbs, and icons.
- Initialises safe empty/zero values before database work.
- One aggregate query counts all non-deleted and Active users.
- Another counts pending reports; a prepared query counts this Admin's unread
  notifications.
- A joined query retrieves recent system activity with performer names; another
  retrieves the Admin's latest notifications.
- A catch block logs technical details while the UI shows a safe database message.
- The HTML renders welcome text, four KPI cards, activity/notification empty states,
  and quick-action links.

Explain `COALESCE(SUM(status='Active'), 0)`: MySQL evaluates the comparison as 1 or
0; summing counts matching rows, and `COALESCE` returns zero instead of NULL.

### `user_management.php`

- Reads search, status, role, date, and page from GET.
- Status and role are validated against allow-lists; page cannot be below one.
- It builds the same WHERE clauses, parameter list, and type string for a count query
  and a data query.
- Search uses `%term%` with `LIKE`; filters are exact; date uses `DATE(dateCreated)`.
- The count determines total pages. The requested page is clamped, then integer LIMIT
  and OFFSET values are appended.
- `userManagementUrl()` preserves filters while changing the page.
- HTML renders filters, a user table, status/role badges, edit links, a status-toggle
  POST form with CSRF, result counts, and a five-page sliding pagination window.
- The current Admin gets no status-toggle button, preventing accidental self-lockout.

### `admin_toggle_status.php`

- This is a focused POST action rather than a visible page.
- `toggleRedirect()` only preserves five expected scalar query values. This avoids
  blindly reflecting arbitrary submitted parameters.
- It requires POST plus a valid CSRF token, rejects a blank/self ID, and opens a
  transaction.
- The target row is locked with `FOR UPDATE`.
- Only Active/Suspended states are accepted. The last Active Admin cannot be
  suspended.
- It toggles the state, writes a system log, commits, and returns to the filtered
  list. Any exception rolls back and returns a generic failure notice.

### `admin_edit_user.php`

- Validates the URL ID and permits only known roles/statuses.
- POST verifies CSRF, name length, email format, non-negative EcoPoints, and blocks
  changing the current Admin away from Active Admin.
- A transaction locks the current user, checks email uniqueness, and protects the
  final Active Admin.
- It compares old and new data to describe changed fields, updates the row, and
  records only the EcoPoint difference—not the final balance—as a transaction.
- It writes an audit log and commits. When editing yourself, it synchronises name
  and email in the session.
- GET reloads the user and counts non-removed assets owned by them.
- HTML has editable and read-only fields. JavaScript synchronises status buttons
  with a hidden input and adds/deducts ten points while clamping at zero.

### `create_dummy_account.php`

- Uses the same Admin/CSRF/allow-list/input-validation pattern.
- Within a transaction it checks email uniqueness, generates a user ID, hashes the
  temporary password, inserts the account, records any starting EcoPoints, logs the
  creation, and commits.
- Post/Redirect/Get shows the created ID without repeating the insert on refresh.
- JavaScript controls status, point increments, and form clearing.

Say clearly that a fixed displayed temporary password is acceptable only for a
classroom dummy-account feature. A real system should generate a random expiring
invitation, require first-login password change, and never reveal credentials in a
URL or persistent message.

### `tiers.php`

- Handles both save and delete actions with one POST controller and CSRF check.
- Create validates `T###`; edit confirms the target exists.
- Tier name and minimum EcoPoints must be unique, making progression unambiguous.
- Image upload allows PNG/JPEG/WEBP, enforces 2 MB, detects MIME using `finfo`, maps
  MIME to a server-selected extension, creates a random filename, and moves the
  temporary upload into assets.
- Insert/update uses prepared statements and logs the action.
- Delete is refused if users are assigned or if it is the final tier.
- GET supports search and left-joins `usertier` so each row includes assigned-user
  count. The form can repopulate invalid submitted values.
- HTML combines create/edit form, upload control, filters, table, badges, and guarded
  delete forms.

Potential improvement: remove an old image only after a successful update, and wrap
database changes plus logging in a transaction. Filesystem and database operations
cannot be perfectly atomic, so cleanup logic is needed.

### `reports_queue.php`

- Uses the same reusable dynamic-filter and pagination pattern as user management.
- The joined query connects `report` to reporter `user` and `verificationrecords`
  so the table can display reporter and target context.
- Search spans report ID, reporter identity, target type, and target ID.
- Each row links to the detail/decision page; there is no state-changing GET action.

### `admin_report_details.php`

This is the most important transactional Admin workflow.

- It validates report ID, POST resolution, and CSRF.
- It starts a transaction and locks the report plus related verification record.
- It rejects missing/already-resolved reports.
- Approve means the escalation is upheld by Admin: verification becomes Approved;
  an Asset may return to Published. Reject makes verification Rejected; an Asset is
  Removed and Unavailable. Mission submissions receive the equivalent status.
- It appends a shortened decision note to verification remarks.
- It marks the report Resolved and requires exactly one affected row, catching a
  concurrent status change.
- It logs the decision and commits, or rolls back every related update on failure.
- GET joins reporter, verification, and Auditor information for display.
- Evidence paths normalise slashes and reject `..` traversal before building a URL.
- The HTML escapes metadata/reason, uses `nl2br()` for statement line breaks, displays
  evidence, and only shows decision buttons for Pending reports.

### `system_logs.php`

- Validates action/reference filters against fixed arrays.
- Builds optional WHERE clauses for free-text search, action, reference, and date.
- Left-joins users so logs survive even if user details become unavailable.
- Runs a count query for pagination, then retrieves the selected page ordered newest
  first.
- `logPageUrl()` changes only `page` while retaining active filters.
- HTML presents filter controls, activity history, safe escaped cells, empty/error
  states, and pagination.

### `admin_notifications.php`

- `e()` is a short escaping helper.
- `notificationReturn()` preserves search/status after a mutation and applies
  Post/Redirect/Get.
- POST marks one notification only when both notification ID and logged-in Admin ID
  match, or marks all of this Admin's unread notifications.
- Aggregate SQL counts total and unread. Dynamic search/status filtering then loads
  the matching notifications.
- HTML renders KPI cards, filters, unread-row emphasis, and per-row/all-read actions.

Improvement: these POST actions should also use the shared Admin CSRF token.

### `analytics.php`

- Allow-lists All Time, This Month, This Semester, and This Year.
- `DateTimeImmutable` calculates a start boundary without mutating the original date.
- Asset query groups counts by availability status.
- Exchange query joins borrowings, assets, and categories, counting only completed
  exchanges.
- Productivity left-joins system logs to Active Managers/Auditors, so staff with zero
  actions can still appear.
- EcoPoint activity groups absolute point movement by day; `array_reverse()` puts the
  six retrieved dates into chronological display order.
- PHP serialises chart arrays with `json_encode()` into escaped `data-*` attributes.
- JavaScript reads those arrays. Donut arcs use each value's fraction of `2π`; the
  line chart calculates plot dimensions, grid ticks, coordinates, a filled area,
  line segments, points, and date labels on a Canvas 2D context.
- The productivity bar chart is server-rendered with CSS percentage heights.
- Print-specific markup/CSS and the shared print helper produce a clean report.

Be ready to explain `SUM(ABS(points))`: it measures total EcoPoint activity volume,
not the net balance. If the business question were net change, use `SUM(points)`.

### `role_simulation.php` and `launch_simulation.php`

- The selector displays Manager, Auditor, and Member cards.
- Launch allow-lists the role by using it as a key in a role-to-dashboard map.
- It selects the earliest Active account for that role; if none exists, it returns a
  safe error.
- It stores the complete Admin identity, sets read-only flags, temporarily replaces
  session identity with the preview user, and redirects to that dashboard.
- The shared simulation banner and `db.php` enforce read-only behaviour; revert
  restores Admin state.

Trade-off: using a real user's identity is simple for a demo but can expose that
user's data. A production implementation should use dedicated preview accounts or
render permissions without impersonating a real account.

## 10. CSS you should understand

### `style.css`

- `:root` stores shared dimensions and transition timing.
- `body.role-admin`, `.role-manager`, `.role-auditor`, and `.role-member` assign CSS
  custom properties such as primary colour. Components consume variables, so one
  component works across all roles.
- Layout rules position the fixed sidebar/header and calculate main-content width.
- Header/search rules define the search dropdown, states, identity block, and mobile
  controls.
- Sidebar rules define expanded/collapsed geometry and transitions.
- Reusable cards, tables, badges, alerts, buttons, forms, pagination, and empty states
  reduce duplicated page CSS.
- Authentication rules style the split login page and centred signup/reset pages.
- Management rules provide consistent filter/list/table behaviour.
- Right-sidebar and dialog rules support settings/logout UI.
- Media queries progressively switch grids to columns, turn table rows into mobile
  cards where applicable, hide desktop navigation, and show the bottom navigation.
- `@media print` hides interactive navigation and simplifies printed content.

### `Admin/admin_style.css`

- Admin-specific headings, filters, table actions, badges, edit forms, reports, and
  analytics extend—not replace—the shared stylesheet.
- Analytics uses grid layouts, donut/line chart containers, and CSS bar charts.
- Dashboard rules create KPI and two-column panel layouts.
- Tier rules style the editor, upload field, identity/icon, points, and actions.
- Later media queries override desktop layouts at 1100, 900, 768, 720, 700, and 520
  pixel breakpoints.
- Print rules hide normal controls and preserve analytical content.

CSS specificity answer: a selector such as `.analytics-page .analytics-card` is more
specific than `.analytics-card`, so the page-scoped rule can override the generic
component without `!important`.

## 11. Database relationships relevant to your part

- `user` is the central identity table.
- `assets.ownerID` points to a user; assets also point to categories.
- `borrowings` connects a borrower and asset through a lifecycle.
- `verificationrecords` identifies a target and the Auditor decision.
- `report.verificationID` links an escalation to that decision.
- `notification.userID` gives each user their own messages.
- `systemlog.userID` records who performed an action.
- `ecopointstransaction.userID` is the immutable history of point changes, while
  `user.ecopoint` is the current balance.
- `usertier` joins users to tiers.

Prepared-statement answer: values are sent separately from SQL syntax, so an input
such as `' OR 1=1 --` remains data rather than becoming executable SQL.

## 12. Security controls and honest limitations

Implemented controls:

- Session and role checks on protected Admin routes.
- Prepared statements for user-controlled values.
- Allow-lists for roles, statuses, filters, actions, and simulation destinations.
- Output escaping for HTML and URL encoding for IDs.
- Password hashing and legacy-hash migration.
- CSRF tokens on major Admin mutations and account changes.
- Transactions and row locks for coupled/concurrent decisions.
- MIME/size restrictions and random names for tier image uploads.
- Server-side 403 protection for simulation writes.
- Generic public errors with detailed server logging in several workflows.

Issues you should proactively acknowledge if asked:

1. SMTP credentials are committed in source. Rotate/revoke the exposed app password,
   remove it from current files and Git history, and use environment variables.
2. Remember-me trusts editable cookies and needs opaque database-backed tokens with
   Secure, HttpOnly, and SameSite attributes.
3. Login should enforce `status='Active'` and regenerate the session ID.
4. OTPs need `random_int()`, expiration, throttling, attempt limits, hashed storage,
   and single use.
5. `admin_notifications.php` lacks CSRF validation on mark-read actions.
6. MAX-plus-one custom IDs can collide; database-generated IDs are safer.
7. Some account workflows lack transactions and consistent connection reuse.
8. Role simulation should avoid impersonating real users.

A strong answer is: “This is the current prototype limitation; the concrete fix is
X.” Do not claim a control exists when it does not.

## 13. Likely lecturer questions and model answers

**Why use sessions?**  
Sessions keep authenticated identity on the server across HTTP requests. The browser
holds only the session identifier, while pages read `user_id` and `user_role` to
authorise access.

**Authentication versus authorisation?**  
Authentication proves who logged in. Authorisation decides what that identity may
access. Password verification authenticates; the Admin role check authorises.

**Why check the role on every Admin page?**  
Hiding links is only presentation logic. A user can type a URL manually, so the
server must reject unauthorised requests at every protected endpoint.

**Why prepared statements?**  
They separate SQL structure from values, defend against SQL injection, and handle
value quoting correctly.

**Why escape database output if it was validated earlier?**  
Data can enter through other modules or imports. Escaping at the output boundary is
contextually correct and protects against stored XSS.

**What is CSRF?**  
It is when another site causes a logged-in browser to submit an unwanted action.
The attacker cannot know the random session token, so the server rejects the form.

**Why use a transaction for report resolution?**  
One decision updates verification, target content, report status, and audit log. A
partial update would create contradictory state, so either all changes commit or all
roll back.

**Why `FOR UPDATE`?**  
It serialises decisions on the same row. A second Admin cannot resolve stale Pending
data while the first transaction is completing.

**Why Post/Redirect/Get?**  
After a successful POST, redirecting to GET prevents a browser refresh from repeating
the mutation and gives a clean success URL.

**Why maintain both EcoPoint balance and transaction history?**  
The balance is fast to display; the ledger explains how it changed and supports an
audit. When editing, the code records the difference so both remain consistent.

**How are charts produced without a chart library?**  
PHP aggregates MySQL data and serialises arrays as JSON. Browser JavaScript reads
the data attributes and draws arcs/lines using the Canvas 2D API; bars use CSS height
percentages.

**How does responsive design work?**  
Flexible grids and media queries change columns, controls, navigation, and tables at
smaller widths. Desktop uses the sidebar; mobile exposes a drawer and bottom nav.

**Did you write PHPMailer?**  
No. It is an external library. I integrated it and configured SMTP, messages, and
the OTP workflow around it.

**What would you improve first?**  
Immediately rotate and externalise the exposed SMTP secret. Next, replace remember-
me cookies with revocable opaque tokens, enforce account status during login, and
harden OTP expiration/rate limiting.

**What was technically hardest?**  
The report-resolution workflow because one Admin decision must update several related
records consistently and safely under possible concurrent access. Transactions,
row locking, affected-row checks, and logging address that.

**Where is polymorphism/OOP?**  
This application is mostly procedural PHP with library objects such as `mysqli`,
`DateTimeImmutable`, and `PHPMailer`. Do not invent an OOP architecture. A future
refactor could use controllers/services/repositories, but the current design favours
direct, readable page controllers for the project scope.

## 14. Demo sequence

1. Log in and explain session creation plus role routing.
2. Show Admin dashboard KPIs and identify which aggregate query feeds each card.
3. Filter User Management, edit EcoPoints, and show the corresponding ledger/log.
4. Open a Pending report and explain the transaction before pressing a decision.
5. Show Analytics and change timeframe; explain server aggregation versus browser
   rendering.
6. Launch role simulation and demonstrate that a POST/write is blocked.
7. Return to Admin and show System Logs as the audit trail.

Do not mutate important demonstration data without a backup. Prepare one known test
account and one Pending test report in advance.

## 15. Final rehearsal checklist

- You can explain PHP/server versus JavaScript/browser responsibilities.
- You can trace login from form to query to hash verification to session to routing.
- You know the difference between escaping, validation, prepared statements, CSRF,
  and transactions; they solve different threats.
- You can trace one user update and one report decision across all affected tables.
- You can explain every chart metric, especially activity volume versus net points.
- You call PHPMailer a dependency that you integrated.
- You do not deny the current security limitations; you state concrete fixes.
- You have rotated the exposed Gmail app password before sharing or presenting the
  repository.

