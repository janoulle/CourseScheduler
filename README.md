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
Use a maintained PHP runtime. The compatibility include keeps PHPMailer's
upstream PHP 5.5 minimum; this does not endorse running an unsupported PHP
version. CI exercises the mailer on PHP 8.5, not the entire legacy application.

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
