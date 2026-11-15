# Security Policy

## Supported versions

Security fixes are provided for the latest `3.9.x` release line. Older tags and
unmaintained forks do not receive backports.

## Reporting a vulnerability

Please do not open a public issue for suspected vulnerabilities. Use the
repository's **GitHub Security Advisories** ("Report a vulnerability") so the
report can be triaged privately, or contact the maintainers through the
repository's GitHub profile.

Include:

* affected version/tag and PHP version;
* a minimal reproduction or proof of concept;
* impact assessment (confidentiality/integrity/availability);
* any suggested fix or mitigation.

We aim to acknowledge reports within 7 days and to publish an advisory once a
fix is available and users have had time to upgrade.

## Security-relevant defaults

* `Web::request()` verifies TLS peers and hostnames by default. Disable only
  for controlled testing via `verify_peer => false` / `verify_host => false`;
  custom trust stores can be supplied with `cafile` / `capath`.
* Session CSRF tokens are derived from `SEED` plus `random_bytes(16)`.
* CAPTCHA seeds use `random_bytes()`; `uniqid()`/`mt_rand()` are not used for
  secrets.
* `Base::mutex()` has a bounded wait (`MUTEX_TTL`, default 300 s) and always
  releases the lock, including when the callback throws.
* `Base::clear()` no longer uses `eval()`; hive keys are unset through a
  validated path walker.
* `Base::unserialize()` accepts an optional `$allowed_classes` argument; pass
  `false` or an allow-list when deserializing untrusted cache/session data.
* `Base::hash()` is a truncated SHA-1 (64-bit, non-cryptographic). Never use it
  for passwords, signatures or session secrets; use `password_hash()` and
  `random_bytes()` instead.

## Hardening checklist for deployments

* Keep `TEMP` outside the document root and restrict it to the application
  user; compiled Preview templates and locks live there.
* Serve the application over HTTPS and keep `verify_peer` enabled for outbound
  requests.
* Install only the optional extensions you need (see `suggest` in
  `composer.json`).
* Run `composer audit` and keep dependencies up to date.
