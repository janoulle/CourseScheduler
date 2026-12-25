# CourseScheduler

This historical PHP application builds and shares course schedules. The security
work updates its browser dependencies in source. It does not restore the legacy
backend or deploy the application.

## Browser security and compatibility

Use Node 26.15.1 and npm 11.21.3 on a disposable runner. The browser libraries
are jQuery 3.8.0, Bootstrap 5.3.9 and Fabric 7.4.0, all MIT licensed. The older
Fabric 5.5.2 branch was considered, but current advisories affect it. The patched
7.4.0 browser distribution is verified against its public npm tarball integrity.
Its browser-only inventory is recorded in a standard CycloneDX bill of materials.
Node-only optional Canvas/JSDOM packages are not installed or used by this app.

The old page layout stylesheet stays in place. Bootstrap's own supported Sass
partials supply the updated dialog, dropdown and popover styles. Control data
attributes use the current Bootstrap API. Fabric custom rectangles use standard
ES classes. Explicit left/top origins preserve the old schedule coordinates.
The two former copies of the rectangle implementation now share one source.

Sources checked before these choices:
- [Bootstrap migration](https://getbootstrap.com/docs/5.3/migration/) and
  [supported Sass partials](https://getbootstrap.com/docs/5.3/customize/sass/).
- [Fabric 6 migration](https://fabricjs.com/docs/upgrading/upgrading-to-fabric-60/)
  and [Fabric 7 migration](https://fabricjs.com/docs/upgrading/upgrading-to-fabric-70/).

The tracked lock and generated component stylesheet must be checked after
updates. Run `npm ci --ignore-scripts --no-audit --no-fund`,
`npm run check:vendor`, and `npm run build:controls`; the stylesheet must not drift.
All execution for this sweep occurs on disposable hosted runners. No real
account, credential, schedule, PHP database or live API is used in validation.

## Operational limits

The historical apps.janeullah.com backend hostname is unavailable. Source-only
checks do not establish server readiness, current PHP compatibility, provider
authorization, authenticated workflows or deployment. Legacy PHP code and copied
server libraries still require separate review. Existing source data and history
are preserved. No deployment, DNS change, credential or service operation is
included in this change.

Bootstrap 5.3.9 uses color functions removed in Sass 2. The hosted compile
exposed this incompatibility. Use the current Sass 1.109.0 branch, which has no
matching current advisory in the exact-version GitHub check. Do not patch the
vendor compiler, suppress the build failure or force the incompatible major.
Revisit this pin when Bootstrap supports the newer Sass API.

Client analytics calls and the remote analytics include were removed. One old
download path sent the rendered schedule image to client analytics. The source
fix stops that path; no real schedule was used to test or reproduce it. Existing
server-side integrations remain a separate review surface.

The flow under test is: actual canvas consumer initializes a synthetic course
-> rectangle retains its coordinates and data -> pointer drag and PNG output
work. Both coursepicker.js and share.js run unchanged in hosted sandboxed
Firefox at desktop and mobile viewports. The separate control story exercises
production dialog markup and tour content: collapse -> login dialog -> tab ->
Escape -> popover -> tour next/close. All external requests and WebSockets are
blocked. Screenshots contain synthetic fixtures only. Browser plugin not
available; hosted Playwright preserves the owner-host execution boundary.
This does not test PHP, real course search, account access, storage or deployment.

The rendered checks also found that the Tour button only initialized a tour
whose default is not to start. The caller now uses the plugin's existing
restart API after initialization. Repeated starts reuse the existing tips.
The shared-schedule canvas remains read-only; only the editor permits dragging.

Screenshot review found overlapping weekday headings on the hosted platform.
The canvas now uses an available generic sans-serif font and smaller weekday
headings. A rendered-width check prevents headings from crossing a column.
Dialog, popover and tour screenshots also support control-state review.

The retained Bootstrap 3 layout sets opacity/display on the base fade and
collapse classes. Bootstrap 5's component partials do not reset those values
for its show state. A small state stylesheet now makes open controls visible.
Tests wait for completed collapse transitions and actual dialog/popover opacity,
rather than treating an invisible-but-present element as a rendered success.

Visual review also found that legacy tab links lacked the current nav-link
identity. The links and panels now use Bootstrap's tab roles, selection state
and labels. The check requires exactly one active pane and an invisible old
pane. Dialog close buttons have an accessible name and remain at the right of
the header. Tour screenshots wait until the previous popover is gone and the
tour has finished fading in.

## Server mailer maintenance

PHPMailer is owned by `composer.json` and `composer.lock`. The old include path
`includes/phpmailer/PHPMailerAutoload.php` loads Composer and keeps the existing
`PHPMailer` class name. Remove no data to update this library. The copied 5.2.7
implementation and unused bundled helpers are removed from the current source;
Git history preserves them. Do not restore them as a fallback.

On a disposable environment, install the locked package with Composer using
`composer install --no-plugins --no-scripts --no-interaction --prefer-dist`.
Use a maintained PHP runtime. The repository requires PHP 8.4 or later and pins PHP 8.5.14 for maintenance
and hosted tests. This does not establish that every historical endpoint
works on that runtime. CI exercises these components, not the entire server.

Run `php tests/php-mailer.php` in the isolated test environment. It constructs
three synthetic messages with the real library and validates MIME headers,
plain-text/HTML bodies, SMTP selection and TLS settings. It never connects to
an SMTP server or sends an email. Restore no credentials to run that test.

The hosted workflow pins the official PHP and Composer container digests.
Dependency setup disables Composer plugins and scripts. Tests and the whole
public-database advisory scan run without network access. The committed lock was generated and reviewed from a disposable runner.
Routine CI installs that lock; it never updates dependencies. The existing
offline audit covers both npm and Composer packages using their whole public
advisory databases. Copied libraries without package metadata still require
separate source review.

## Remaining deployment work

The rest of the historical PHP server still needs a maintained-runtime port
and checks of authentication, password reset, CAPTCHA, database access, session
storage and external integrations. Its old `__autoload` functions do not work
on PHP 8. Do not deploy the server based only on the mailer tests. In particular,
Securimage is now pinned to the 3.6.8 branch that patches its published
HTML-injection advisory. Version 4.0.2 was inspected but changes the CAPTCHA-ID
and storage APIs; it is not a compatible drop-in replacement for these callers.
Neither branch has a recent release. Packagist explicitly marks the package
abandoned. This is an interim advisory patch. Replace it as part of the
maintained-runtime and authentication work before public deployment. The retired reCAPTCHA v1
integration needs a provider and account decision. No data, database, credentials,
CAPTCHA account, email service or live deployment was changed by this work.

- [PHPMailer source and migration guidance](https://github.com/PHPMailer/PHPMailer)
- [PHPMailer 7.5.0 release](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.5.0)
- [Securimage advisory](https://github.com/advisories/GHSA-q6v4-xjp2-8ggv)

## CAPTCHA maintenance

Composer owns Securimage 3.6.8. The existing include paths load the package.
Its default session storage stays in use. No existing CAPTCHA database, audio,
font or raw source input is opened or changed by CI. Executable vendor examples
are removed from the served source, including a page that displayed answers.
Failure responses no longer echo CAPTCHA answers or session verification tokens.

The hosted PHP image adds the GD extension required by the upstream package.
Synthetic tests use a fresh temporary session and no database. They check a
wrong answer, a correct answer, one-time use, escaped input labels and actual
PNG rendering. They do not generate or play audio. Whole-server PHP 8
compatibility, real account/reset flows and deployment are still unverified.

- [Pinned Securimage 3.6.8 source](https://github.com/dapphp/securimage/tree/5fc5953c4ffba1eb214cc83100672f238c184ca4)
- [Patched HTML-injection advisory](https://github.com/advisories/GHSA-q6v4-xjp2-8ggv)

The upstream CAPTCHA source emits PHP 8.5 deprecation notices. The synthetic
session starts before loading it. Tests use normal server-style error logging:
notices stay visible on standard error and cannot corrupt image bytes. They
are not suppressed or treated as proof of full PHP 8.5 compatibility. The
legacy library and whole-server migration remain maintenance limits.

## Secure report downloads

Maintenance uses the PHP version in `.php-version` and native cURL/DOM APIs.
Downloads require HTTPS, peer/hostname validation and TLS 1.2 or later. Errors,
redirects and empty responses fail before replacing the previous cache. The
complete response replaces the cache atomically with owner-only permissions.
The copied HTML parser is removed. Only safe `course_offering*.csv` names can
become output paths; an empty or changed report layout stops the job.

The three maintenance entrypoints now reject web requests before reading any
configuration or accessing a database. The shell recipe requires an explicit
managed PHP executable and the existing `CP_PATH` working directory through
`COURSEPICKER_PHP` and `COURSEPICKER_WORKDIR`. It stops on failures and no longer
deletes the raw CSV directory. Existing private configuration and database
setup still need secure restoration and review; no real configuration was read.

Do not treat this as a verified database import or whole-server PHP port. The
legacy importer still rebuilds the derived course catalog with `TRUNCATE`;
review its schema, backup/recovery and configuration before any live full-job
execution. Source changes do not run or deploy that job. The public provider's
current endpoint and report format remain unverified.

Hosted tests use an isolated loopback TLS server and a fresh synthetic
certificate. The default trust store rejects it. A test-process-only CA setting
accepts its matching hostname and still rejects a mismatched hostname. Failed
downloads preserve synthetic prior cache bytes. No trust store, certificate
check, real provider, saved data, database, cron service or owner-Mac runtime is
changed or used.

- [PHP cURL options](https://www.php.net/manual/en/function.curl-setopt.php)
- [Standard TLS fixture server](https://docs.openssl.org/3.0/man1/openssl-s_server/)

The full legacy import is contained by default. `COURSEPICKER_IMPORT_ENABLED`
must be explicitly set to `1` after the operator reviews schema, backup and
recovery. The default CLI import exits before reading credentials or connecting.
This control does not repair the legacy database import or authorize its use.
A transactional importer and live database validation remain separate work.

## Legacy OAuth trust handling

The copied tmhOAuth 0.8.3 client no longer overrides cURL with a CA bundle dated
December 2012. It now uses the runtime's maintained CA store. Peer and hostname
checks remain enabled. Transfers require HTTPS and TLS 1.2 or later. Update the
runtime's CA store through its normal package maintenance; do not restore the
old bundle or disable certificate checks to resolve a connection failure.

The hosted, network-disabled fixture checks the actual copied client against a
synthetic loopback TLS server. It requires rejection of an untrusted CA, success
with a process-only trusted CA and exact response bytes, rejection of a wrong
hostname, and rejection of plain HTTP. It uses no real credentials, OAuth
signing, provider calls or accounts. Existing private configuration is not read.

This is a narrow transport patch. It does not make the old library maintained,
restore retired Twitter endpoints, or verify the complete login/posting flow.
The two real entrypoints still load the same external credential file before
constructing the client. Loading the library alone no longer reads credentials;
the fixture supplies synthetic constants. Migration of the legacy authentication
and analytics callers remains separate.
No server deployment or owner-Mac runtime is changed.

- [cURL's default CA store](https://curl.se/libcurl/c/CURLOPT_CAINFO.html)
- [Original tmhOAuth configuration](https://github.com/themattharris/tmhOAuth)


Section-result headings use browser text nodes for the entered course value.
Markup-like input stays visible as text. The badge, collapse/expand control and
empty-result behavior stay available. The hosted Firefox regression exercises
normal and markup-like input at desktop and mobile sizes. It uses synthetic
sections and blocks all external requests; it does not test a live course API.


Firefox reports bounding-box repairs for the unchanged legacy Glyphicons font.
The rendered checks limit that known warning to the exact reviewed font hash.
All other console warnings and errors still fail. The checks require a loaded,
visible collapse icon and wait for its section animation before screenshots.

## Offline PHP security analysis

The security analysis reads every tracked PHP file, including copied libraries
and the analysis wrapper. It never runs the application or its autoloader.
The existing component tests and whole-server deployment limits still apply.

| Option | Fit and limit |
| --- | --- |
| Existing CodeQL setup | Keep its workflow, C, JavaScript and Python checks. It does not support PHP. |
| Semgrep Community Edition | Supports PHP patterns, but its single-function scope is narrower for this legacy application's helper calls. |
| Psalm 7.51.1 | Selected for PHP analysis across functions, native expected-finding fixtures and its MIT license. Run only the pinned public PHAR in an isolated container. |

The workflow reuses the existing PHP 8.5.14 image recipe. It verifies the
analyzer's published SHA-256 before execution. This hash is an integrity pin;
it is not a build attestation or proof that the publisher was never compromised.
The exact upstream source revision is
79679b225750c38143608851553b83814227a74c.

Only tracked, regular PHP files enter the analyzer. Git blob hashes bind the
export to the checkout. The controlled configuration lives outside the source
tree. It loads no project Composer autoloader, library plugin, baseline or
effective source-supplied security suppression. Native Psalm fixtures must detect unsafe HTML
and SQL flows across functions, accept escaped HTML and prepared SQL, and
leave application/autoloader sentinels untouched before real analysis starts.
Psalm owns the security-suppression policy; source annotations that redefine
taint behavior are rejected using PHP's standard comment tokenizer.

Analysis runs without networking, as a non-root user, with read-only source,
no capabilities, a protected /tmp and bounded runtime/memory/processes.
No provider, database, mail account, real schedule or owner credential is used.
All reported issues remain failures; no finding is dismissed for a green job.

A clean checkout needs no global analyzer installation. Open the GitHub Actions
PHP security workflow at the reviewed revision. Verify its tool hash, controls,
source SHA/tree, file inventory and actual analysis result. A missing receipt,
crash, invalid report or changed input is incomplete coverage.

Only projected type/path/line metadata enters the existing run logs and summary.
The application report omits source excerpts, raw messages and trace bodies.
Synthetic control failures may show their fixture diagnostics. Raw temporary
tool output remains on the disposable runner until provider cleanup; it is not
a preserved full report. The workflow creates no extra artifact/cache storage
and changes no existing retention setting. Standard public Linux runner
compute is free under GitHub's current billing rules.

Sources checked for this choice:
[CodeQL languages](https://codeql.github.com/docs/codeql-overview/supported-languages-and-frameworks/),
[Semgrep CE limits](https://docs.semgrep.dev/semgrep-ce-languages),
[Psalm fixture format](https://github.com/vimeo/psalm/blob/79679b225750c38143608851553b83814227a74c/docs/running_psalm/command_line_usage.md),
[Psalm autoloader behavior](https://github.com/vimeo/psalm/blob/79679b225750c38143608851553b83814227a74c/src/Psalm/Internal/CliUtils.php),
[Psalm release](https://github.com/vimeo/psalm/releases/tag/7.51.1),
[Psalm license](https://github.com/vimeo/psalm/blob/79679b225750c38143608851553b83814227a74c/LICENSE),
[GitHub runner and storage billing](https://docs.github.com/en/billing/concepts/product-billing/github-actions).

## Cookie and session maintenance

The cookie helper now uses PHP's maintained options API. Set and delete headers
keep Secure, HttpOnly and SameSite=Lax. The default cookie is limited to its host;
an explicitly supplied domain remains supported. Values, expiry handling and the
helper's in-request set/delete behavior stay available.

The session helper keeps its existing name, data namespace, storage path and
24-hour lifetime. It requires strict session IDs, cookies-only transport and
disabled URL session IDs. Cookies are host-only, Secure, HttpOnly and SameSite=Lax.
An incompatible already-active session or failed configuration/storage stops
initialization. HTTPS and the existing private session directory are required
for any eventual deployment; this change does not restore the old server.

The hosted regression uses actual Set-Cookie headers and temporary synthetic
session storage. It requires the fixed, hash-verified old cookie helper to fail
specifically for its missing Secure attribute. The changed helpers must pass
set/delete, explicit-domain compatibility, existing-session persistence,
rejection of an uninitialized client ID and rejection of URL-only session IDs.
The loopback fixture is inside the network-disabled validation container. No
real account, credential, saved session, database or external provider is used.

[PHP session settings](https://www.php.net/manual/en/session.security.ini.php),
[session cookie options](https://www.php.net/manual/en/function.session-set-cookie-params.php).

## PHP view output

The view helper uses PHP's maintained encoders. HTML text and quoted attributes
use `htmlspecialchars` with quote encoding and invalid-character replacement.
Inline JavaScript values use `json_encode` with HTML-sensitive characters encoded.
This keeps existing JSON strings as strings. Account image and schedule-preview
links permit validated HTTP/HTTPS URLs; other schemes become a harmless link.
This URL check does not authorize a server-side download.

The hosted PHP view regression reads exact source fragments from the main,
about, help, saved/shared schedule, activation/reset and shared navigation/dialog
templates. It renders synthetic account values using PHP8.5.14. It does not run
the full entrypoints, private configuration, authentication, database or provider
integrations. Fixed public baseline files are hash-verified. The old fragments
must reproduce markup/script insertion or an unsafe link scheme; the changed
fragments must preserve text, JSON data and native menu/dialog behavior.

Firefox uses the existing Playwright1.66.1 lock with its matching official
Microsoft image pinned by digest. The job mounts the verified Node26.15.1
installation and overrides the image's bundled Node. Rendering and browser
regressions run in separate disposable, non-root, read-only containers without
networking, capabilities or production credentials. Browser routing provides
only synthetic documents, repository assets and placeholder images.

The Browser plugin is not available in this task; the existing hosted
Playwright path supplies rendered validation. The tests cover desktop1280x900
and mobile390x844 and record structured actions and viewport screenshots.
These checks do not establish whole-server readiness or actual account flows.
No complete tab video is recorded by this hosted recipe.

Sources:
[PHP HTML encoding](https://www.php.net/manual/en/function.htmlspecialchars.php),
[PHP JSON encoding](https://www.php.net/manual/en/function.json-encode.php),
[OWASP output contexts](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html),
[official Playwright container](https://playwright.dev/docs/docker).
