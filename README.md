# Course Picker

A historical course-planning prototype. Its browser dependencies and server
mailer have separate checks. A passing dependency check does not make the
whole historical PHP application ready for public deployment.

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
public-database advisory scan run without network access. The initial lock
candidate is generated on the disposable runner; it must be reviewed and
committed before this PR leaves draft. Routine CI must use the locked install.

## Remaining deployment work

The rest of the historical PHP server still needs a maintained-runtime port
and checks of authentication, password reset, CAPTCHA, database access, session
storage and external integrations. Its old `__autoload` functions do not work
on PHP 8. Do not deploy the server based only on the mailer tests. In particular,
Securimage 3.5.1 has a published HTML-injection advisory; that separate copied
library and its callers still need remediation. The retired reCAPTCHA v1
integration needs a provider and account decision. No data, database, credentials,
CAPTCHA account, email service or live deployment was changed by this work.

- [PHPMailer source and migration guidance](https://github.com/PHPMailer/PHPMailer)
- [PHPMailer 7.5.0 release](https://github.com/PHPMailer/PHPMailer/releases/tag/v7.5.0)
- [Securimage advisory](https://github.com/advisories/GHSA-q6v4-xjp2-8ggv)
