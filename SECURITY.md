# Security Policy

## Supported Versions

Only the latest release of codPass receives security updates. Please make sure
you are running the most recent version before reporting an issue.

## Reporting a Vulnerability

Please report security vulnerabilities **privately** before any public disclosure.

Email: lukas.parzinger@extoco.de

We will acknowledge your report and work with you on a fix and disclosure timeline.

## Security Advisories

### codPass 4.3.0

codPass 4.2.1 and older have these problems. Upgrade to 4.3.0 or later.

| Area | Problem |
|---|---|
| Host header | The application made URLs from the `Host` header of the request. The links in the password reset mail and in other mails could point to a different host (CVE-2025-25477). |
| Cross-site scripting | Names that an import wrote to the database were shown without an escape: client, category, tag and file names, the account URL, grid cells and notification fields (CVE-2025-25476, CVE-2024-42904, CVE-2022-4930, CVE-2017-9306). |
| Backup | The backup contained a `tar` command for the shell (CVE-2026-63725, CVE-2026-65711). The arguments were escaped since 4.0.4. The command is removed. |
| PHP packages | 11 packages had open advisories, for example guzzle, phpmailer, phpseclib and symfony/mime. |
| Script libraries | jQuery 3.3.1 and moment 2.16.0 had open advisories. The application uses jQuery 3.7.1 and moment 2.31.0. |

### codPass 4.2.1

codPass 4.2.0 and older have this problem. Upgrade to 4.2.1 or later.

| Area | Problem |
|---|---|
| File upload | The name of an attachment could contain control characters. A line break in the name changed the headers of the download (CVE-2025-25478). |

### codPass 4.2.0

codPass 4.1.0 and older have this problem. Upgrade to 4.2.0 or later.

| Area | Problem |
|---|---|
| Password generator | The password generator in the browser used `Math.random()`, which is not a secure random source. Change important passwords that the generator made. |

### codPass 4.1.0

codPass 4.0.8 and older have these problems. Upgrade to 4.1.0 or later.

| Area | Problem |
|---|---|
| Passwords | The web module removed tags and outer spaces from the login, master, user and API token passwords before the hash. A password such as `a<b` was the same as `a`. Passwords that were set before 4.1.0 continue to work. Set them again to use the full password. |
| LDAP | The login did not use StartTLS when the TLS setting was on. |
| API tokens | A user with the permission to manage API tokens could make a token for a different user and for each action. |
| API backup | `config/backup` and `config/export` wrote to each path that the request gave. |
| Client address | Each client could set its address for the event log and the login attempt limit with a request header. |

### codPass 4.0.8

codPass 4.0.7 and older have these problems. Upgrade to 4.0.8 or later.

| Area | Problem |
|---|---|
| Account passwords | The web form and the API `account/create` method removed tags and outer spaces from the password before the save. A password such as `a<b` was stored as `a`. Examine accounts whose password contains `<`. |
| LDAP | The StartTLS setting had no effect in the connection check and the import. |
| `task/testTask` | The action needed no login and kept a server process for 60 seconds. The action is removed. |

### codPass 4.0.7

codPass 4.0.6 and older do not check permissions in these web actions. A logged-in user can call them without the profile permission and without access to the account. Upgrade to 4.0.7 or later.

| Module | Actions | Problem |
|---|---|---|
| `account` | `saveCreate`, `saveCopy`, `saveEdit`, `saveEditPass`, `saveEditRestore`, `saveDelete` | Create, change, restore or delete accounts without permission |
| `accountManager` | `delete`, `saveBulkEdit` | Delete or bulk edit accounts without permission |
| `accountHistoryManager` | `delete`, `restore` | Delete or restore account history without permission |
| `plugin` | `enable`, `disable`, `reset` | Change the plugin state without permission |

The actions that show a password are not affected.

If untrusted users have a login, examine the event log for unexpected account changes and deletions.

### codPass 4.0.4

codPass 4.0.3 and older contain these published sysPass vulnerabilities. Upgrade to 4.0.4 or later.

| CVE | Problem |
|---|---|
| CVE-2026-129110 | Unauthenticated reinstallation of an installed instance through `install/install`, which leads to remote code execution |
| CVE-2026-65708 | Access to file attachments of accounts without permission |
| CVE-2026-65709 | Missing account permission check in the JSON-RPC API |
| CVE-2026-65710 | Public link creation for accounts without permission |
| CVE-2026-65711, CVE-2026-63725 | OS command injection through the backup path |

If you cannot upgrade immediately, block requests to `index.php?r=install/*` at the web server.

If your instance was reachable from an untrusted network, examine `app/config/config.xml` for unexpected database settings and the web root for unknown PHP files.
