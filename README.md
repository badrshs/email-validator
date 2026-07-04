# Email Validator

[![tests](https://github.com/badrshs/email-validator/actions/workflows/tests.yml/badge.svg)](https://github.com/badrshs/email-validator/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/badrshs/email-validator.svg)](https://packagist.org/packages/badrshs/email-validator)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

Deep email validation for PHP - Syntax, DNS, MX, and SMTP - as a standalone package with optional Laravel integration. Give it an email, get back a structured result: overall valid/invalid/inconclusive, plus a pass/fail breakdown for each step.

This is a PHP port of a Python/FastAPI reference implementation (same pipeline, same short-circuit behavior, same status rules). See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) for how it's built internally, including the raw-socket SMTP protocol implementation and the testing strategy.

## Requirements

- PHP 8.1+
- Laravel is entirely optional; the core class has no framework dependency

## Install

```bash
composer require badrshs/email-validator
```

## Quick start (plain PHP)

```php
use Badrshs\EmailValidator\EmailValidator;

$result = (new EmailValidator())->validate('user@example.com');

$result->isValid;   // bool
$result->status;    // ValidationStatus::Valid | Invalid | Inconclusive
$result->steps;     // list<StepResult> - syntax, dns, mx, smtp (only the ones that ran)
$result->toArray(); // plain array / JSON-serializable
```

Each step in `$result->steps` has `step`, `passed`, `message`, and `details`. The pipeline short-circuits: if syntax fails, DNS/MX/SMTP never run; if DNS fails, MX/SMTP never run; and so on.

## Quick start (Laravel)

The package auto-registers its service provider and `EmailValidator` facade.

```php
use Badrshs\EmailValidator\Facades\EmailValidator;

$result = EmailValidator::validate('user@example.com');
```

Publish the config if you want to change the defaults:

```bash
php artisan vendor:publish --tag=email-validator-config
```

## Bulk / numeric ranges

```php
$bulk = (new EmailValidator())->validateRange('user@example.com', start: 1, end: 5, placement: 'append');
// validates user1@example.com ... user5@example.com sequentially

$bulk->results;       // list<ValidationResult>
$bulk->total;
$bulk->valid;
$bulk->invalid;
$bulk->inconclusive;
```

`validateMany(array $emails)` works the same way for an arbitrary list. Bulk validation is strictly sequential - one email at a time, no concurrency.

## Pipeline

```
Syntax  →  DNS  →  MX  →  SMTP
```

- **Syntax** - RFC-format validation via `egulias/email-validator` (no DNS lookup at this stage).
- **DNS** - confirms the domain resolves (A, falling back to AAAA).
- **MX** - resolves mail exchanger records, sorted by priority.
- **SMTP** - connects to each MX host in turn and issues a real `RCPT TO` probe (stopping short of actually sending a message) to check whether the mailbox exists. Also probes a random address first to detect **catch-all domains**, which accept everything and therefore can't confirm any individual mailbox (`status: inconclusive`).

## Result reference

**`StepResult`**: `step` (`syntax|dns|mx|smtp`), `passed` (bool), `message` (string), `details` (nullable array).

**`ValidationResult`**: `email`, `isValid` (bool), `status` (`valid|invalid|inconclusive`), `steps` (list of `StepResult`), `error` (always `null` today, reserved for future use).

**`BulkResult`**: `results` (list of `ValidationResult`), `total`, `valid`, `invalid`, `inconclusive`.

Status rules: any failed step → `invalid`. SMTP passes but the domain is a catch-all, or returns a greylisting/can't-verify code (`252`, `450`, `451`) → `inconclusive`. Otherwise → `valid`.

## Configuration

| Env var | Config key | Default |
|---|---|---|
| `EMAIL_VALIDATOR_SMTP_TIMEOUT` | `smtp_timeout` | `10` |
| `EMAIL_VALIDATOR_DUMMY_SENDER` | `dummy_sender` | `verify@emailchecker.local` |
| `EMAIL_VALIDATOR_SMTP_PORT` | `smtp_port` | `25` |

Outside Laravel, pass a `ValidatorConfig` directly: `new EmailValidator(new ValidatorConfig(smtpTimeout: 5))`.

## Important notes

- **Port 25**: many ISPs and cloud providers block outbound port 25. SMTP checks will fail or time out in those environments - this is a network limitation, not a bug. Works reliably from a VPS or dedicated server.
- **Rate limiting**: some mail servers may temporarily block or greylist your IP if you send too many probes. Use responsibly.
- **Catch-all domains**: servers that accept all addresses can't be used to verify an individual mailbox - results will show `inconclusive`.

## Porting notes (parity with the Python original)

- DNS/MX failure messages are best-effort. PHP's DNS functions don't distinguish NXDOMAIN / no-answer / timeout / no-nameservers the way the Python original's exceptions do, so these collapse into fewer, more generic failure messages.
- The syntax step's `normalized` value is a minimal shim (trim + lowercase domain). `egulias/email-validator` has no IDNA/NFC normalization API equivalent to the Python original.
- Bulk validation is strictly sequential - there is no concurrency-limit setting.
- If an EHLO/MAIL FROM/RSET command gets a negative response mid-probe, the result is interpreted immediately with `catch_all` forced to `false`, even if a catch-all was already detected earlier in that same attempt. This is an intentionally preserved quirk from the original implementation, not a bug.

## Testing

```bash
composer test
```

Runs the Pest suite. Syntax and SMTP tests are fully isolated (no network). DNS/MX tests hit real DNS against `gmail.com` and a nonexistent domain, same as the original test suite. CI runs the same suite on PHP 8.1 through 8.4.

## Contributing

Issues and PRs are welcome. See [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) first for the reasoning behind the current structure, especially the SMTP subsystem's connector interface and the two known parity gaps — both have a documented path to closing them if you want to take one on.

## License

MIT - see [LICENSE](LICENSE).
