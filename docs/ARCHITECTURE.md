# Architecture

This document explains how the package is put together and why, for anyone extending it or comparing it against the Python reference implementation it was ported from.

## Design goals

1. **One call in, one structured result out.** `EmailValidator::validate(string $email): ValidationResult` is the only thing most consumers need. No HTTP layer, no queues, no framework requirement.
2. **Works with zero configuration, zero container.** `new EmailValidator()` is valid in a plain PHP script. Laravel's ServiceProvider/Facade are a convenience wrapper around the same class, not a requirement.
3. **Each pipeline step is independently testable.** No step reaches into another step's internals; they communicate only through `StepResult` objects and plain arrays/strings.
4. **The SMTP step (the only one that talks to the network in a way that can't be mocked with a normal HTTP client) is behind an interface**, so its protocol logic can be fully unit tested without a real mail server.

## The pipeline

```
Syntax  →  DNS  →  MX  →  SMTP
```

`EmailValidator::validate()` runs each step in order and stops at the first failure:

```php
$syntax = $this->syntaxChecker->check($email);
if (!$syntax->passed) return invalid([$syntax]);

$dns = $this->dnsChecker->check($domain);
if (!$dns->passed) return invalid([$syntax, $dns]);

$mx = $this->mxChecker->check($domain);
if (!$mx->passed) return invalid([$syntax, $dns, $mx]);

$smtp = $this->smtpChecker->check($email, $mxHosts);
return finalStatus($smtp, [$syntax, $dns, $mx, $smtp]);
```

This mirrors the Python original's `validate_email_deep` generator exactly, including which steps run and which are skipped in every failure scenario (covered in `tests/Feature/EmailValidatorPipelineTest.php`).

### Final status derivation

| Condition | `isValid` | `status` |
|---|---|---|
| syntax / dns / mx failed | `false` | `invalid` |
| smtp failed | `false` | `invalid` |
| smtp passed, catch-all domain detected | `true` | `inconclusive` |
| smtp passed, code is `252`, `450`, or `451` | `true` | `inconclusive` |
| smtp passed, anything else | `true` | `valid` |

This lives in `EmailValidator::deriveFinalStatus()` and is the single source of truth for the status rules — the individual step checkers never decide `inconclusive` themselves, they only report `passed`/`failed` plus enough `details` for the orchestrator to decide.

## Class map

```
src/
├── EmailValidator.php            orchestrator — the main entry point
├── EmailValidatorServiceProvider.php   Laravel wiring (optional)
├── Config/ValidatorConfig.php    plain value object: smtpTimeout, dummySender, smtpPort
├── DTO/                          StepResult, ValidationResult, BulkResult — data only, no behavior
├── Enums/                        StepName, ValidationStatus, Placement — backed string enums
├── Steps/                        one class per pipeline stage
│   ├── SyntaxChecker.php         wraps egulias/email-validator
│   ├── DnsChecker.php            wraps dns_get_record()/checkdnsrr()
│   ├── MxChecker.php             wraps dns_get_record(DNS_MX)
│   └── SmtpChecker.php           orchestrates the SMTP subsystem below
├── Smtp/                         the SMTP protocol implementation
│   ├── SmtpConnector.php         interface: open/writeLine/readResponse/close
│   ├── SocketSmtpConnector.php   real implementation (stream_socket_client)
│   ├── SmtpConversation.php      the actual conversation for one MX host
│   ├── SmtpResponse.php          {code, message, lines}
│   └── SmtpProbeOutcome.php      {code, message, mxHost, isCatchAll}
├── Exceptions/
│   ├── SmtpConnectionException.php        socket-level failure → try next MX host
│   └── SmtpNegativeResponseException.php  EHLO/MAIL/RSET rejected → stop, interpret now
├── Support/
│   ├── EmailRangeGenerator.php   bulk numeric range generation (user1@…userN@…)
│   └── SuppressesDnsWarnings.php trait: swallow PHP's DNS warnings reliably
└── Facades/EmailValidator.php    Laravel facade (optional)
```

## Why the SMTP step needed its own subsystem

PHP has no equivalent to Python's `aiosmtplib`. Verifying a mailbox means speaking raw SMTP over a TCP socket: connect, read the greeting, `EHLO`, `MAIL FROM`, a catch-all probe, `RSET`, `MAIL FROM` again, the real `RCPT TO`, then `QUIT`.

```
Client                          MX host
  |--- (connect) -------------->|
  |<-- 220 ... ready -----------|
  |--- EHLO ------------------->|
  |<-- 250 ... ----------------|
  |--- MAIL FROM:<dummy> ------>|
  |<-- 250 OK ------------------|
  |--- RCPT TO:<random@domain>->|   catch-all probe
  |<-- 250 (catch-all) or 550 --|
  |--- RSET -------------------->|
  |<-- 250 OK ------------------|
  |--- MAIL FROM:<dummy> ------>|
  |<-- 250 OK ------------------|
  |--- RCPT TO:<real email> --->|   the actual check
  |<-- 250 / 550 / 450 / ... ---|
  |--- QUIT -------------------->|
```

`SocketSmtpConnector` is the only class that touches a real socket (`stream_socket_client`, `fgets`, `stream_set_timeout`). It correctly parses **multiline** SMTP responses — a response line is not final until its 4th character is a space rather than a hyphen (`250-` continues, `250 ` ends), which matters because most servers return a multiline capability list on `EHLO`.

`SmtpConversation` drives the protocol steps above against whatever `SmtpConnector` it's given. Because it depends on the *interface*, not the socket implementation, tests substitute `tests/Fakes/FakeSmtpConnector.php` — a connector that returns a scripted queue of responses and never touches a network.

### Two failure modes, two exceptions

The Python original's behavior around failures is worth preserving exactly rather than "fixing," since consumers may depend on it:

- **`SmtpConnectionException`** — the socket itself failed (refused, timed out, bad banner). `SmtpChecker` catches this and moves on to the **next MX host**.
- **`SmtpNegativeResponseException`** — the server responded, but rejected `EHLO`, `MAIL FROM`, or `RSET` (code ≥ 400). `SmtpChecker` catches this and interprets the result **immediately, on this host, with `catch_all` forced to `false`** — even if a catch-all was already detected earlier in the same attempt. This is a quirk carried over faithfully from the Python source's exception handling, not a bug introduced during the port.

This distinction is what lets `SmtpChecker::check()` correctly decide "try another server" vs. "we have our answer" without the two cases being conflated into one generic exception.

## Why DTOs are dumb and enums are used for fixed vocabularies

`StepResult`, `ValidationResult`, and `BulkResult` are `final readonly` classes with no logic beyond `toArray()`/`jsonSerialize()`. All the decision-making happens in the checkers and the orchestrator; the DTOs are just the shape of the answer. This keeps them trivial to construct in tests and impossible to get into an inconsistent state after creation.

`StepName`, `ValidationStatus`, and `Placement` are backed string enums rather than raw strings so that:
- invalid values are rejected at the type level (`Placement::from('sideways')` throws instead of silently misbehaving), and
- the string values (`"syntax"`, `"valid"`, `"append"`, …) still match the Python contract exactly, since `->value` is used anywhere the string form is needed (serialization, comparisons against the original API contract).

## Config: works with or without Laravel

`ValidatorConfig` is a plain constructor-promoted value object with defaults baked in (`smtpTimeout: 10`, `dummySender: 'verify@emailchecker.local'`, `smtpPort: 25`). It has no knowledge of Laravel. `EmailValidatorServiceProvider` builds one from `config('email-validator')` and binds `EmailValidator` as a singleton — that binding is the *only* place Laravel-specific code exists in the request path. Nothing in `src/Steps`, `src/Smtp`, or `src/DTO` imports anything from `illuminate/*`.

## Testing strategy

- **`tests/Unit/`** — instantiate plain classes directly, no Laravel bootstrap. `SyntaxCheckerTest` and `EmailRangeGeneratorTest` need no network at all. `DnsCheckerTest`/`MxCheckerTest` intentionally hit real DNS against `gmail.com` and a nonexistent domain (same approach as the Python test suite) rather than mocking PHP's DNS functions, since a fake DNS layer would just re-test the fake. `SmtpCheckerTest` is fully offline via `FakeSmtpConnector`, covering every SMTP response-code branch, MX-host fallback, and the negative-response quirk described above.
- **`tests/Feature/`** — `EmailValidatorPipelineTest` mirrors the Python `test_validator.py` scenario-by-scenario (short-circuit on bad syntax, short-circuit on bad DNS, full pipeline with a faked SMTP layer for valid/reject/catch-all/greylist outcomes). `ServiceProviderTest` is the only place that actually needs `Orchestra\Testbench` — it proves the container binding, config merge, and facade work.

## Known parity gaps (and how to close them)

These are documented in the README's "Porting notes," and here's the technical reason for each plus what it would take to close them:

1. **DNS failure messages are less specific than the Python original.** `dns_get_record()`/`checkdnsrr()` call the OS resolver and only return `false`/empty on any failure — they don't expose *why* (NXDOMAIN vs. timeout vs. no nameservers), unlike `dnspython`'s distinct exception types. Closing this means replacing PHP's built-in DNS functions with a userland DNS client that parses the raw response code itself, e.g. `pear/net_dns2` (the closest PHP equivalent to `dnspython`) or `reactphp/dns`. `DnsChecker`/`MxChecker` would query through that library's resolver instead and catch its typed exceptions.
2. **Syntax normalization is a lowercase-domain shim, not full IDNA/Unicode normalization.** `egulias/email-validator` doesn't expose a normalization API equivalent to Python's `email-validator`. Closing this doesn't need a new dependency — PHP's `ext-intl` extension already ships `idn_to_ascii()` (IDNA/UTS46 domain normalization) and `Normalizer::normalize()` (Unicode NFC), which `SyntaxChecker::normalize()` could call directly.

Neither gap affects the `valid`/`invalid`/`inconclusive` outcome — only message wording (#1) and the one edge case of internationalized domain names (#2).
