# Configuration

codPass stores its configuration in a single XML file:

```
app/config/config.xml
```

This file is **created by the web installer** the first time you set up the
application (see [INSTALL.md](INSTALL.md)). You normally do not edit it by hand
— most settings are managed from the web UI under the configuration/admin
section, which rewrites `config.xml` for you. Treat the file as sensitive: it
contains connection details and secrets.

## Main configurable areas

The following areas exist in codPass and are configurable after installation:

### Authentication

- **MySQL** — built-in user accounts stored in the application database.
- **LDAP / OpenLDAP** — authenticate against an LDAP directory (server, base
  DN, bind details, optional group filtering).
- **Active Directory** — LDAP-based authentication against Microsoft AD.

These backends can be combined so users authenticate against the directory
while accounts and permissions are managed in codPass.

### Reverse proxy

codPass uses the address of the direct client for the event log and for the
login attempt limit. If codPass runs behind a reverse proxy, that address is
the proxy. To use the `Forwarded`, `X-Forwarded-For`, `X-Forwarded-Host` and
`X-Forwarded-Proto` headers instead, add the addresses of your proxies to
`app/config/config.xml`:

```xml
<trustedProxies>127.0.0.1,10.0.0.5</trustedProxies>
```

Headers from other addresses are ignored, because each client can send them.

### Password generator symbols

The password generator in the browser uses letters, numbers and symbols.
The administrator sets the symbols in **Configuration > Accounts > Password generator symbols**.
codPass keeps only ASCII symbols and removes symbols that occur more than one time.
The administrator also sets the default length and the default use of uppercase letters, numbers and symbols.
Each user can change these settings in the browser for the current page.
An empty symbols field sets the default symbols:

```
!"\@|#$~%&/()=?'^*[];,_-{}
```

### Mail

SMTP settings used for email notifications and account-related requests:
enable/disable mail, SMTP server and port, optional SMTP authentication, and
the "from" address.

### Backup

Application backup of the database and configuration. Backups are written under
`app/backup/` and protected by a generated hash so they cannot be downloaded by
guessing the filename.

### Encryption

codPass encrypts stored account passwords. The master password is set during
installation and is used to derive the encryption used for secret data; there
is also a session-encryption option. Changing the master password re-encrypts
the stored secrets.

---

For installation and requirements, see [INSTALL.md](INSTALL.md). For an index
of all documentation, see [README.md](README.md).
