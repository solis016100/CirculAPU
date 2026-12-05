# PHP and SQL Function Reference for Your CirculAPU Code

This reference covers the functions and methods actually used in your current
Admin/shared PHP scope. “Syntax” shows the normal call shape; arguments in square
brackets are optional.

## 1. First: function, method, construct, and SQL function are different

```php
trim($value);                    // PHP function
$stmt->execute();               // object method
DateTimeImmutable::createFromFormat(...); // static method (general example)
isset($array['key']);            // PHP language construct, not a function
```

```sql
SELECT COUNT(*) FROM user;       -- SQL aggregate function
SELECT * FROM user WHERE ...;    -- SQL statement and clauses
```

PHP function arguments use parentheses and are normally separated by commas.
Object methods use `->`. SQL executes inside MySQL, while PHP functions execute in
the PHP runtime.

## 2. Array functions

### `array_column()`

Extracts one column from a list of associative arrays.

```php
array_column(array $array, int|string|null $column_key, int|string|null $index_key = null): array
$points = array_column($ecopoint_data, 'points');
```

### `array_filter()`

Keeps elements accepted by a callback. Without a callback, it removes values PHP
considers false, such as `null`, `''`, `0`, and `false`.

```php
array_filter(array $array, ?callable $callback = null, int $mode = 0): array
$parts = array_filter([$oldRemarks, $decisionNote]);
```

### `array_key_exists()`

Checks whether an array has a key, even if the value is `null`.

```php
array_key_exists(string|int $key, array $array): bool
if (array_key_exists($status, $asset_counts)) { ... }
```

Unlike `isset($array[$key])`, this returns true for a present key whose value is
`null`.

### `array_map()`

Calls a callback once for each item and returns transformed values.

```php
array_map(?callable $callback, array $array, array ...$arrays): array
$labels = array_map(fn($item) => date('j M', strtotime($item['date'])), $data);
```

### `array_merge()`

Combines arrays. Later string keys replace earlier ones; numeric keys are reindexed.

```php
array_merge(array ...$arrays): array
$all = array_merge($adminFiles, $sharedFiles);
```

### `array_push()`

Appends one or more items and returns the new length.

```php
array_push(array &$array, mixed ...$values): int
array_push($params, $search, $search);
```

For one value, `$array[] = $value` is simpler.

### `array_reverse()`

Reverses element order.

```php
array_reverse(array $array, bool $preserve_keys = false): array
$ecopoint_data = array_reverse($ecopoint_data);
```

Your query retrieves newest dates first; reversing makes the chart chronological.

### `array_values()`

Returns only values and resets numeric keys from zero.

```php
array_values(array $array): array
$values = array_values($asset_counts);
```

### `count()`

Counts array elements or a `Countable` object.

```php
count(Countable|array $value, int $mode = COUNT_NORMAL): int
$shown = count($notifications);
```

Do not confuse PHP `count()` with SQL `COUNT()`.

## 3. String functions

### `trim()` and `ltrim()`

```php
trim(string $string, string $characters = " \n\r\t\v\0"): string
ltrim(string $string, string $characters = " \n\r\t\v\0"): string
$email = trim($_POST['email'] ?? '');
$relative = ltrim($path, '/');
```

`trim` removes both ends; `ltrim` removes only the left/start.

### `strlen()` and `mb_strlen()`

```php
strlen(string $string): int
mb_strlen(string $string, ?string $encoding = null): int
```

`strlen` counts bytes. `mb_strlen` counts multibyte characters correctly, which is
better for Unicode names/descriptions.

### `substr()` and `mb_substr()`

```php
substr(string $string, int $offset, ?int $length = null): string
mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
$remarks = mb_substr($remarks, 0, 255);
```

The multibyte version avoids cutting a UTF-8 character in the middle.

### `strtolower()` and `strtoupper()`

```php
strtolower(string $string): string
strtoupper(string $string): string
$key = strtolower($targetType);
```

They normalise case for comparison/display. These basic versions are not fully
Unicode-aware.

### `str_replace()`

Replaces every matching substring.

```php
str_replace(array|string $search, array|string $replace,
            array|string $subject, int &$count = null): array|string
$key = str_replace([' ', '_', '-'], '', $targetType);
```

### `str_contains()`

Checks whether a substring occurs.

```php
str_contains(string $haystack, string $needle): bool
if (!str_contains($normalisedPath, '..')) { ... }
```

### `explode()` and `implode()`

```php
explode(string $separator, string $string, int $limit = PHP_INT_MAX): array
implode(string $separator, array $array): string
$firstName = explode(' ', $fullName)[0];
$remarks = implode(' | ', $parts);
```

`explode` splits a string; `implode` joins array values.

### `str_pad()`

Pads a string to a chosen length.

```php
str_pad(string $string, int $length, string $pad_string = ' ',
        int $pad_type = STR_PAD_RIGHT): string
$id = 'LOG' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
```

### `sprintf()`

Formats values using placeholders.

```php
sprintf(string $format, mixed ...$values): string
$userID = sprintf('U%03d', $nextNumber);
```

`%d` is an integer; `%03d` pads it to width three with zeroes.

### `preg_match()`

Tests a Perl-compatible regular expression. It returns `1` for a match, `0` for no
match, and `false` on error.

```php
preg_match(string $pattern, string $subject, array &$matches = null,
           int $flags = 0, int $offset = 0): int|false
preg_match('/^T\d{3}$/', $tierID);
```

`^` means start, `\d{3}` means exactly three digits, and `$` means end.

### `basename()`

Returns the final filename component of a path.

```php
basename(string $path, string $suffix = ''): string
$currentPage = basename($_SERVER['PHP_SELF']);
```

### `number_format()`

Formats a number for display.

```php
number_format(float $num, int $decimals = 0,
              ?string $decimal_separator = '.', ?string $thousands_separator = ','): string
echo number_format($total);
```

## 4. Escaping, encoding, and data conversion

### `htmlspecialchars()`

Escapes special HTML characters so a value renders as text rather than markup.

```php
htmlspecialchars(string $string, int $flags = ENT_QUOTES | ENT_SUBSTITUTE,
                  ?string $encoding = null, bool $double_encode = true): string
echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
```

Use this for HTML text and attribute values. It is not SQL escaping.

### `nl2br()`

Adds `<br>` before line breaks. Escape first, then preserve line breaks.

```php
nl2br(string $string, bool $use_xhtml = true): string
echo nl2br(htmlspecialchars($report['reason']));
```

### `urlencode()`

Encodes one value for a URL query/path component.

```php
urlencode(string $string): string
$url = 'admin_edit_user.php?id=' . urlencode($userID);
```

### `http_build_query()`

Builds a complete URL query string from an array.

```php
http_build_query(array|object $data, string $numeric_prefix = '',
                 ?string $arg_separator = null, int $encoding_type = PHP_QUERY_RFC1738): string
$query = http_build_query(['page' => 2, 'status' => 'Active']);
```

### `parse_str()`

Parses a query string into an array. Always provide the second argument.

```php
parse_str(string $string, array &$result): void
parse_str($_POST['return_query'] ?? '', $candidateData);
```

Your code then allow-lists keys instead of trusting everything parsed.

### `json_encode()`

Converts a PHP value to JSON.

```php
json_encode(mixed $value, int $flags = 0, int $depth = 512): string|false
echo json_encode(['status' => 'success']);
```

It is used for AJAX responses and chart arrays passed to JavaScript.

### `bin2hex()`

Converts binary bytes to hexadecimal text.

```php
bin2hex(string $string): string
$token = bin2hex(random_bytes(32)); // 64 printable hex characters
```

## 5. Validation and type-checking functions

### `filter_var()`

Validates or sanitises one value according to a filter.

```php
filter_var(mixed $value, int $filter = FILTER_DEFAULT,
           array|int $options = 0): mixed
$email = filter_var($input, FILTER_SANITIZE_EMAIL);
$valid = filter_var($email, FILTER_VALIDATE_EMAIL);
$points = filter_var($input, FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0]]);
```

Sanitisation changes data; validation determines whether it is acceptable.

### `in_array()`

```php
in_array(mixed $needle, array $haystack, bool $strict = false): bool
in_array($role, ['Admin', 'Manager', 'Auditor', 'Member'], true);
```

Use `true` for strict type-aware comparison.

### `is_string()`, `is_scalar()`, and `is_file()`

```php
is_string(mixed $value): bool
is_scalar(mixed $value): bool // string, int, float, or bool
is_file(string $filename): bool
```

Your code uses them to reject unexpected array-shaped form values and verify files.

### `file_exists()` and `filemtime()`

```php
file_exists(string $filename): bool
filemtime(string $filename): int|false
```

`file_exists` checks whether a path exists. `filemtime` returns its modification
timestamp; appending it as `?v=...` makes browsers reload changed CSS.

## 6. Password, token, and security functions

### `password_hash()`

Creates a slow, salted one-way password hash.

```php
password_hash(string $password, string|int|null $algo,
              array $options = []): string
$hash = password_hash($password, PASSWORD_DEFAULT);
```

Your code also uses `PASSWORD_BCRYPT`. The database column should be at least 255
characters so future algorithms fit.

### `password_verify()`

Checks a password against a stored hash. It safely extracts algorithm/salt details
from the hash.

```php
password_verify(string $password, string $hash): bool
if (password_verify($entered, $row['password'])) { ... }
```

### `password_get_info()`

Describes the algorithm used by a stored hash.

```php
password_get_info(string $hash): array
$isHashed = password_get_info($stored)['algo'] !== null;
```

### `password_needs_rehash()`

Returns true when a valid existing hash should be upgraded to the chosen algorithm
or options.

```php
password_needs_rehash(string $hash, string|int|null $algo,
                      array $options = []): bool
```

### `random_bytes()`

Returns cryptographically secure random bytes.

```php
random_bytes(int $length): string
$csrf = bin2hex(random_bytes(32));
```

### `rand()`

Returns a pseudo-random integer.

```php
rand(int $min, int $max): int
$otp = rand(100000, 999999);
```

Your current OTP uses this, but security-sensitive codes should use:

```php
$otp = random_int(100000, 999999);
```

### `hash_equals()`

Timing-safe string comparison, used for CSRF tokens.

```php
hash_equals(string $known_string, string $user_string): bool
hash_equals($_SESSION['token'], $_POST['token'] ?? '');
```

Put the secret known string first.

## 7. Sessions, cookies, and HTTP functions

### `session_start()` and `session_status()`

```php
session_start(array $options = []): bool
session_status(): int
```

`session_start` creates/resumes the session and populates `$_SESSION`.
`session_status()` returns `PHP_SESSION_DISABLED`, `PHP_SESSION_NONE`, or
`PHP_SESSION_ACTIVE`.

### `session_destroy()`

Destroys server-side session storage. Your logout also clears `$_SESSION` first.

```php
session_destroy(): bool
$_SESSION = [];
session_destroy();
```

### `setcookie()`

Sends a response header asking the browser to store/expire a cookie.

```php
setcookie(string $name, string $value = '', array $options = []): bool
setcookie('remember_user_id', $id, [
    'expires' => time() + 86400 * 30,
    'path' => '/', 'secure' => true,
    'httponly' => true, 'samesite' => 'Lax'
]);
```

The options form is safer and clearer than the older positional form used currently.

### `header()`

Sends an HTTP response header before output begins.

```php
header(string $header, bool $replace = true, int $response_code = 0): void
header('Location: dashboard.php');
exit();
header('Content-Type: application/json');
```

### `http_response_code()`

Gets or sets the response status code.

```php
http_response_code(int $response_code = 0): int|bool
http_response_code(403);
```

### `time()`

Returns the current Unix timestamp in seconds.

```php
time(): int
$expires = time() + 86400 * 30;
```

## 8. Date/time and numeric functions

### `date_default_timezone_set()`

```php
date_default_timezone_set(string $timezoneId): bool
date_default_timezone_set('Asia/Kuala_Lumpur');
```

### `date()` and `strtotime()`

```php
date(string $format, ?int $timestamp = null): string
strtotime(string $datetime, ?int $baseTimestamp = null): int|false
echo date('d M Y, h:i A', strtotime($row['timeLogged']));
```

Common tokens: `d` two-digit day, `j` unpadded day, `M` short month, `Y` four-digit
year, `h` 12-hour time, `i` minutes, and `A` AM/PM.

### `min()`, `max()`, `ceil()`, `round()`

```php
min(mixed $value, mixed ...$values): mixed
max(mixed $value, mixed ...$values): mixed
ceil(int|float $num): float
round(int|float $num, int $precision = 0,
      int $mode = PHP_ROUND_HALF_UP): float
```

They clamp pages, calculate total pages, choose chart maxima, and produce display
percentages.

### `DateTimeImmutable` and its methods

```php
$now = new DateTimeImmutable('now');
$start = $now->modify('first day of this month')->setTime(0, 0);
$semester = $now->setDate($year, $month, 1)->setTime(0, 0);
$sqlDate = $start->format('Y-m-d H:i:s');
```

- `modify(string $modifier): DateTimeImmutable` applies a textual adjustment.
- `setDate(int $year, int $month, int $day): DateTimeImmutable` sets date fields.
- `setTime(int $hour, int $minute, int $second = 0): DateTimeImmutable` sets time.
- `format(string $format): string` returns formatted text.

“Immutable” means each modification returns a new object rather than changing the
original `$now`.

## 9. Files, errors, and configuration

### `move_uploaded_file()`

Moves a genuine PHP HTTP-upload temporary file to its destination.

```php
move_uploaded_file(string $from, string $to): bool
move_uploaded_file($_FILES['tier_icon']['tmp_name'], $destination);
```

Your tier code checks upload error, size, and MIME type before calling it.

### `finfo->file()`

Detects a file's MIME type from its contents.

```php
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($_FILES['tier_icon']['tmp_name']);
```

This is stronger than trusting the browser-provided extension or content type.

### `error_log()`

Writes a diagnostic message to the configured server error log.

```php
error_log(string $message, int $message_type = 0,
          ?string $destination = null, ?string $additional_headers = null): bool
```

Log technical details; show users a generic failure message.

### `Throwable->getMessage()`

Returns an exception/error's message.

```php
try { ... } catch (Throwable $exception) {
    error_log($exception->getMessage());
}
```

### `mysqli_report()`

Configures MySQLi error behaviour.

```php
mysqli_report(int $flags): bool
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
```

The flags make database errors throw exceptions, which transactions can catch.

## 10. MySQLi object methods and result properties

### Connection creation

```php
$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) { ... }
$conn->set_charset('utf8mb4');
```

- `set_charset(string $charset): bool` selects connection encoding.
- `connect_error` is a property containing the connection failure message.

### `query()`

Executes SQL directly. Use it only when the SQL has no untrusted value interpolation.

```php
$result = $conn->query('SELECT COUNT(*) AS total FROM tiers');
```

### `prepare()`

Creates a prepared statement with `?` placeholders.

```php
$stmt = $conn->prepare('SELECT * FROM user WHERE userID = ?');
```

### `bind_param()`

Binds variables by reference. The type string has one character per placeholder:
`s` string, `i` integer, `d` double, and `b` binary/blob.

```php
$stmt->bind_param('si', $userID, $limit);
$stmt->bind_param($types, ...$params); // argument unpacking for dynamic filters
```

### `execute()`

Runs the prepared statement.

```php
$stmt->execute(): bool
```

### `get_result()`

Returns a `mysqli_result` for a SELECT prepared statement.

```php
$result = $stmt->get_result();
```

### `fetch_assoc()` and `fetch_all()`

```php
$row = $result->fetch_assoc();              // one row or null
$rows = $result->fetch_all(MYSQLI_ASSOC);   // all rows
```

`fetch_assoc` uses column/alias names as keys.

### `close()`

Releases a statement or connection resource.

```php
$stmt->close();
$conn->close();
```

### Transactions

```php
$conn->begin_transaction();
try {
    // related queries
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
}
```

- `begin_transaction()` disables immediate commit for the unit of work.
- `commit()` permanently saves all changes.
- `rollback()` reverses changes since the transaction began.

### `real_escape_string()`

Escapes a string for the current MySQL connection.

```php
$safe = $conn->real_escape_string($value);
```

Prepared statements are normally preferable. In analytics, the interpolated date is
created internally and then escaped; it is not raw user input.

### Important properties

```php
$result->num_rows;       // number of returned rows
$stmt->affected_rows;   // rows changed by INSERT/UPDATE/DELETE
$conn->connect_error;   // connection error text or null
```

Your report decision requires `affected_rows === 1` to detect concurrent resolution.

## 11. PHPMailer methods

PHPMailer is a third-party class that you integrated.

```php
$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.example.com';
$mail->SMTPAuth = true;
$mail->Username = getenv('SMTP_USERNAME');
$mail->Password = getenv('SMTP_PASSWORD');
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;
$mail->setFrom('noreply@example.com', 'CirculAPU');
$mail->addAddress($email);
$mail->isHTML(true);
$mail->Subject = 'Verification code';
$mail->Body = $html;
$mail->send();
```

- `isSMTP()` chooses SMTP transport.
- `setFrom(address, name)` sets the sender.
- `addAddress(address[, name])` adds a recipient.
- `isHTML(true)` declares an HTML body.
- `send()` performs delivery and throws/fails when delivery is unsuccessful.

SMTP secrets must come from environment configuration, not committed PHP files.

## 12. Custom project functions

These are defined by your project, not built into PHP.

```php
adminDashboardEscape($value): string
```

Wrapper around `htmlspecialchars()` for dashboard output.

```php
adminDashboardDate(?string $value): string
```

Returns `Today`, `Yesterday`, a full date, or `-` for invalid/missing dates.

```php
adminActivityLabel(string $action, string $reference): string
adminActivityIcon(string $action): string
```

Map log actions to human-readable verbs and icon filenames.

```php
adminNextIdentifier(mysqli $conn, string $kind): string
```

Generates the next human-readable ID for an allow-listed entity kind.

```php
adminWriteSystemLog(mysqli $conn, string $adminID, string $action,
                    string $referenceType, ?string $referenceID,
                    string $description): void
```

Inserts one audit-log row.

```php
adminWriteEcoPointTransaction(mysqli $conn, string $userID, int $points,
                              string $adminID): void
```

Records a non-zero point adjustment in the ledger.

```php
adminCsrfToken(): string
adminVerifyCsrfToken(string $token): bool
```

Create/retrieve and validate the Admin CSRF token.

```php
recordSuccessfulLogin(mysqli $conn, string $userID): ?string
```

Writes a Login audit row and returns its timestamp, or null after failed retries.

```php
userManagementUrl(int $page): string
reportQueueUrl(int $page): string
logPageUrl(int $page): string
```

Preserve current filters while generating pagination URLs.

```php
notificationReturn(string $flag): never
toggleRedirect(string $notice): never
```

Build redirect URLs that retain safe filter state, call `header()`, then exit. The
`never` return type states that the function cannot return normally.

```php
e($value): string
```

Short HTML-escaping helper in notifications/log pages.

```php
printButton(string $label, string $icon, string $class): void
```

Shared helper from `print.php` that renders a print button.

## 13. PHP language constructs used

These look function-like but are part of PHP grammar.

```php
isset($value, ...$more): bool        // false if missing or null
empty($value): bool                  // true for missing/false-like values
unset($array['key']);                // removes a variable/key
echo $value;                         // writes response output
exit('message');                     // stops execution
die('message');                      // alias of exit
require_once 'db.php';               // mandatory, loaded once
include '../header.php';             // includes file; warning if missing
```

Control syntax:

```php
if ($condition) { ... } elseif ($other) { ... } else { ... }
foreach ($rows as $row) { ... }
while ($row = $result->fetch_assoc()) { ... }
for ($i = 0; $i < 3; $i++) { ... }
switch ($role) { case 'Admin': ...; break; default: ...; }
$icon = match ($action) { 'Create' => 'create.png', default => 'default.png' };
try { ... } catch (DomainException $e) { ... } catch (Throwable $e) { ... }
throw new RuntimeException('message');
```

Useful operators:

```php
$value = $array['key'] ?? 'fallback'; // null coalescing
$ok = $a === $b;                      // strict equality: value and type
$ok = $a !== $b;                      // strict inequality
$text .= ' more';                     // append and assign
$params[] = $value;                   // append array value
fn($x) => $x * 2;                     // arrow function
...$params;                            // unpack array into arguments
```

## 14. SQL aggregate and scalar functions

### `COUNT()`

Counts rows/non-null expressions.

```sql
COUNT(*)
COUNT(column_name)
COUNT(DISTINCT column_name)

SELECT COUNT(*) AS total
FROM user
WHERE status = 'Active';
```

`COUNT(*)` counts rows. `COUNT(column)` ignores NULL in that column.

### `SUM()`

Adds numeric values.

```sql
SUM(expression)
SELECT SUM(points) AS net_points FROM ecopointstransaction;
```

Your MySQL query also uses `SUM(status='Unread')`: comparisons evaluate to 1 or 0,
so summing counts true rows.

### `MAX()`

Returns the greatest non-null value.

```sql
MAX(expression)
SELECT MAX(timeLogged) AS latest FROM systemlog;
```

### `COALESCE()`

Returns the first non-null argument.

```sql
COALESCE(value1, value2, ...)
SELECT COALESCE(SUM(points), 0) AS total FROM ecopointstransaction;
```

Aggregate functions can return NULL for no matching values; `COALESCE(..., 0)` gives
a usable zero.

### `CAST()`

Converts a value to a chosen SQL type.

```sql
CAST(expression AS type)
CAST(SUBSTRING(userID, 2) AS UNSIGNED)
```

This changes `U007` → substring `007` → unsigned integer `7`.

### `SUBSTRING()`

Extracts part of a string. MySQL positions begin at 1.

```sql
SUBSTRING(string, start[, length])
SUBSTRING(logID, 4) -- 'LOG012' becomes '012'
```

### `DATE()`

Extracts the date portion from a date/time value.

```sql
DATE(datetime_expression)
SELECT DATE(transactionDate), SUM(points)
FROM ecopointstransaction
GROUP BY DATE(transactionDate);
```

### `ABS()`

Returns absolute magnitude.

```sql
ABS(number)
SUM(ABS(points))
```

`SUM(ABS(points))` measures total movement/activity. `SUM(points)` measures net gain
or loss.

### `NOW()`

Returns the database server's current date and time.

```sql
NOW()
UPDATE assets SET updatedDate = NOW() WHERE assetID = ?;
```

### `CONCAT()`

Joins strings into one result.

```sql
CONCAT(value1, value2, ...)
CONCAT('UT', ?) -- e.g. 'UT' + 'U007' = 'UTU007'
```

If any argument is NULL, MySQL `CONCAT` returns NULL.

## 15. SQL expressions used

### `CASE`

Conditional expression inside a query.

```sql
CASE
    WHEN condition THEN result
    WHEN other_condition THEN other_result
    ELSE fallback
END
```

Your report resolution uses:

```sql
listingStatus = CASE
    WHEN listingStatus IN ('Ready for Verification', 'Rejected') THEN 'Published'
    ELSE listingStatus
END
```

This republishes only appropriate assets and preserves any other status.

### Comparisons and Boolean operators

```sql
=, !=, <>, <, <=, >, >=
condition AND condition
condition OR condition
NOT condition
column IN ('A', 'B')
column LIKE '%text%'
column IS NULL
column IS NOT NULL
```

`LIKE` uses `%` for any number of characters and `_` for exactly one character.

## 16. SQL statements and clauses used

### `SELECT`

```sql
SELECT [DISTINCT] expression [AS alias], ...
FROM table [AS alias]
[JOIN ...]
[WHERE condition]
[GROUP BY expression, ...]
[HAVING aggregate_condition]
[ORDER BY expression ASC|DESC]
[LIMIT row_count [OFFSET offset]];
```

Logical processing is approximately FROM/JOIN → WHERE → GROUP BY → HAVING → SELECT
→ ORDER BY → LIMIT.

### `INSERT`

```sql
INSERT INTO table (column1, column2, ...)
VALUES (value1, value2, ...);
```

Example:

```sql
INSERT INTO systemlog (logID, userID, actionType, description)
VALUES (?, ?, ?, ?);
```

### `UPDATE`

```sql
UPDATE table
SET column1 = value1, column2 = value2
WHERE condition;
```

Never omit WHERE unless every row should change.

### `DELETE`

```sql
DELETE FROM table WHERE condition;
```

Your tier delete is refused when assigned users exist or it is the last tier.

### `JOIN` versus `LEFT JOIN`

```sql
SELECT ...
FROM borrowings b
JOIN assets a ON a.assetID = b.assetID;
```

`JOIN`/`INNER JOIN` returns only matching rows.

```sql
SELECT ...
FROM systemlog sl
LEFT JOIN user u ON u.userID = sl.userID;
```

`LEFT JOIN` keeps every left-side log even if its user row is missing; right-side
columns become NULL.

### `WHERE`, `GROUP BY`, and `ORDER BY`

```sql
WHERE status = 'Pending'
GROUP BY categoryID, categoryName
ORDER BY timeCreated DESC
```

- WHERE filters individual rows before grouping.
- GROUP BY forms sets used by aggregates.
- ORDER BY sorts ascending (`ASC`) or descending (`DESC`).

### `LIMIT` and `OFFSET`

```sql
LIMIT ? OFFSET ?
```

LIMIT controls page size. OFFSET skips `(page - 1) * limit` rows.

### Aliases

```sql
SELECT COUNT(*) AS total
FROM systemlog AS sl;
```

Aliases give readable result keys and shorten qualified column references.

### Placeholders and binding

```php
$sql = 'SELECT * FROM user WHERE role = ? AND status = ? LIMIT ?';
$stmt = $conn->prepare($sql);
$stmt->bind_param('ssi', $role, $status, $limit);
$stmt->execute();
```

Placeholders represent values only—not table names, column names, or SQL keywords.
That is why `adminNextIdentifier()` selects table/column names from an internal
allow-list.

### `FOR UPDATE`

```sql
SELECT ... FROM report WHERE reportID = ? FOR UPDATE;
```

Inside a transaction this locks selected rows against conflicting writes until
commit/rollback. It prevents two Admins from resolving the same Pending report at
the same time.

### `WHERE 1=1`

```sql
SELECT ... FROM report WHERE 1=1
```

This always-true starting condition simplifies dynamic query building because every
optional filter can be appended as `AND ...`. It is not a security feature.

## 17. Five syntax patterns worth memorising

Prepared SELECT:

```php
$stmt = $conn->prepare('SELECT name FROM user WHERE userID = ?');
$stmt->bind_param('s', $userID);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
```

Safe output:

```php
echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
```

Protected POST:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid request');
    }
}
```

Transactional update:

```php
$conn->begin_transaction();
try {
    // SELECT ... FOR UPDATE; UPDATE ...; INSERT audit log ...
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    error_log($e->getMessage());
}
```

Aggregate with join:

```sql
SELECT c.categoryName, COUNT(b.borrowID) AS completed
FROM borrowings b
JOIN assets a ON a.assetID = b.assetID
JOIN categories c ON c.categoryID = a.categoryID
WHERE b.borrowingStatus = 'Completed'
GROUP BY c.categoryID, c.categoryName
ORDER BY completed DESC;
```

