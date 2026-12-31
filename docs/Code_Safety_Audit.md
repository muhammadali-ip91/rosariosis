# Code Safety Audit — RosarioSIS (COMP-473 CCP)

Date: 31 December 2026
Scope: upstream candidate clone at commit `5eb503245dc40c680c079457bdd7dbf2f4639718`
plus the team layer in the working copy (`classes/RosarioSIS/Core/`,
characterization tests, docs).
Question asked: is the code harmful, and if not, why does Windows Defender
alert on it?

## Verdict

**No harmful code was found.** The two files Defender flags are plain-text
malware *signature lists* belonging to a malware scanner that RosarioSIS
itself ships to scan uploaded add-ons. They contain the strings of
backdoors and web shells because that is what a scanner has to search for.
Defender matches file *content* against malware patterns; it cannot see
the *purpose* of the file, so a signature list looks exactly like the
malware it describes.

Running this code on the demo laptop is safe under normal conditions:
local web server (XAMPP/WSL2), local database, no public exposure, and
only the project folder excluded in Defender (never the whole drive or
Downloads). This is a large PHP web application, so the usual rule still
applies: do not expose the demo instance to the internet with default
passwords.

## 1. The flagged files: scr34m definitions

`classes/scr34m/` is the scr34m PHP malware scanner (its own README:
"Traversing directories for files with php extensions and testing files
against text or regexp rules, the rules based on self gathered samples
and publicly available malwares/webshells").

| File | Type | Lines | Content |
|---|---|---|---|
| `classes/scr34m/definitions/patterns_raw.txt` | ASCII text | 471 | Raw backdoor/web-shell strings, e.g. `@eval($_POST['`, `system($_GET[`, `SHELL_PASSWORD`, `HACKED BY` |
| `classes/scr34m/definitions/patterns_re.txt` | ASCII text | 167 | Regex signatures, e.g. obfuscated `eval(base64_decode(`, `chr()` chains, `$GLOBALS` injection |
| `classes/scr34m/definitions/patterns_iraw.txt` | ASCII text | 62 | Case-insensitive signature strings |

These are data files, not executable code: no PHP tags, loaded as text by
`MalwareScanner.php:138-140` (`loadPatterns(...)`) and matched against
scanned files at `MalwareScanner.php:753-755`.

How RosarioSIS uses the scanner: `AddonScanMalware()` in
`modules/School_Setup/includes/Addon.fnc.php:523-580` creates
`new scr34m\MalwareScanner` (line 533) and scans an uploaded add-on
before installation. It is called from
`modules/School_Setup/includes/Modules.inc.php:61` and
`modules/School_Setup/includes/Plugins.inc.php:103`. The docblock
(line 510) records it as a security fix: "13.1 Security fix #380
Authenticated Unrestricted Module Upload Leading to Remote Code
Execution". In other words, the flagged files exist to *prevent* the
exact attack Defender names.

Hash comparison (previous check, 31 Dec 2026): both flagged files are
byte-identical to upstream commit `5eb5032`. The team did not modify them.

## 2. Dangerous-pattern scan of the whole codebase

Searched all PHP files (excluding the scr34m definitions themselves) for
`eval(`, `shell_exec`, `exec(`, `system(`, `passthru`, `popen`,
`proc_open`, `create_function`, string `assert`, include of
`$_GET/$_POST/$_REQUEST/$_COOKIE`, `base64_decode` combinations,
`chr()` chains, long base64 blobs, and remote download-then-execute.

| Finding | Location | Classification |
|---|---|---|
| `eval("$string")` | `classes/PhpMyAdmin/MoTranslator/Translator.php:344` | Legitimate, known pattern: evaluates the gettext plural-form expression from the translation file, with `n` replaced by a validated integer (`is_int` check line 332). Vendored phpMyAdmin library code. Residual risk only if a malicious translation file is installed — not user-input driven. |
| `shell_exec(escapeshellarg(pngquant) ... escapeshellarg(file))` | `classes/ImageResizeGD.php:833` | Legitimate: PNG compression, both arguments shell-escaped, disabled-function check first. |
| `exec('mv'/'move' . escapeshellarg(...) . escapeshellarg(...))` | `modules/School_Setup/includes/Modules.inc.php:98`, `Plugins.inc.php:140` | Legitimate: fallback for moving an uploaded add-on folder across filesystems, arguments escaped. |
| `proc_open` / `exec` via mikehaertl shellcommand | `classes/mikehaertl/shellcommand/Command.php:424`, used by `functions/PDF.php:266-285` | Legitimate: runs the local `wkhtmltopdf` binary for PDF report generation. |
| `popen($sendmail, 'w')` | `classes/PHPMailer/PHPMailer/PHPMailer.php:1772,1798` | Legitimate: vendored PHPMailer sending mail through the local sendmail binary. |
| `base64_decode` (6 sites) | `ProgramFunctions/FileUpload.fnc.php:357`, `classes/ImageResizeGD.php:627`, PHPMailer, Symfony polyfills | Legitimate: decoding uploaded image data / mail / charset data. No `eval(base64_decode(...))` combination anywhere. |
| `curl_exec` wrapper | `classes/curl.php:332` | Legitimate library wrapper. Actual uses: add-on version check (`Addon.fnc.php`) and the first-login installation poll (`ProgramFunctions/FirstLogin.fnc.php:343-355`, POSTs version data to rosariosis.org when the admin opts in, fails silently). |
| `file_get_contents('https://www.rosariosis.org/installation-poll/...')` | `ProgramFunctions/FirstLogin.fnc.php:355` | Legitimate: connectivity check for the opt-in poll. Response is only tested for truthiness, never executed or included. |
| `move_uploaded_file` | `ProgramFunctions/FileUpload.fnc.php:116` | Normal file-upload handling; add-on uploads additionally pass the scr34m malware scan before installation (above). |

Not found anywhere outside the signature lists: `create_function`,
string `assert`, include/require of request data, `chr()` obfuscation
chains, long base64 blobs (300+ chars), download-and-execute of remote
code, or `$_GET/$_POST` flowing directly into code execution.

Honest caveat: this is a pattern audit of a ~97K-line legacy PHP
application, not a full penetration test. Legacy PHP of this size will
have ordinary web vulnerabilities somewhere (that is partly why it was
chosen as a reengineering subject); none of that makes the code malware,
and none of it affects a local, non-exposed demo instance.

## 3. Team layer

`classes/RosarioSIS/Core/` (12 files: 7 services, 5 value objects) and
the characterization tests were searched for `eval`, shell functions,
network calls, `base64_decode`, superglobals and `global`. **Clean** —
the only matches are the method name `evaluate()`. The services are pure
calculations, as designed; the SCR audit-trail recorder writes to the
local database only.

## 4. Provenance

Verified from the repository itself: RosarioSIS is open source under
GPL-2.0 (`LICENSE` file), package name `francoisjacquet/rosariosis`
(`composer.json`), maintained by Francois Jacquet, with public
documentation, changelog, `SECURITY.md` and a hosted demo at
rosariosis.org. The scr34m scanner is a separate open-source project
bundled by upstream. The team fork only adds docs, tests and the
`classes/RosarioSIS/Core/` services; upstream files are unchanged except
the documented adapter edits in the increment reports.

## 5. Why Defender alerts

- `Backdoor:PHP/Masqshell.E!dha` — pattern match: `patterns_raw.txt`
  literally contains web-shell strings such as `@eval($_POST['` and
  `system($_GET[`. Defender sees those strings inside the zip and
  reports a backdoor, without knowing the file is a scanner's signature
  list.
- `Trojan:Script/Wacatac.B!ml` — the `!ml` suffix means a
  machine-learning heuristic verdict, not an exact known-malware match.
  `patterns_re.txt` is full of regexes describing obfuscated eval
  payloads, which is exactly the shape the heuristic is trained to flag.

Antivirus heuristics judge content, not intent. A signature database is,
by construction, indistinguishable from the malware it catalogues when
only the bytes are examined. This is the same reason security tools and
CTF/forensics sample collections routinely trigger antivirus alerts.

## 6. Not verified

- No dynamic/runtime malware analysis was performed; this is a static
  pattern audit plus provenance and hash checks.
- Vendored libraries (PHPMailer, Symfony polyfills, etc.) were pattern-
  scanned, not line-by-line audited.
- Whether Defender flags additional files on other machines/versions
  cannot be guaranteed; only the two definition files were confirmed
  from the actual alerts on the demo laptop.
