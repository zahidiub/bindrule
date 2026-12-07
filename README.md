# Bindrule

Office system for a Pakistan professional-services firm: clients, individual tax cases, discounts, invoices, employee service credit, HR, and a cashbook. It is built with Laravel 13 and MySQL.

The business rules come from `Law_Tax_Professional_Services_BRD_v1.0.docx`. Phase 1 is implemented. The system records engagements and evidence. It does not calculate tax, give legal advice, or file with FBR.

Sample service fees in the catalogue are illustrative. Replace them in **Services** before real use.

## Requirements

- PHP 8.4 (`php8.4`, not the default `php` on this machine)
- MySQL 8
- Composer
- Node.js 22, for the front-end build (Vite 8 does not run on Node 14)

## Database

Create the database and a limited user. Use the password you put in `.env`:

```sql
CREATE DATABASE bindrule CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bindrule'@'localhost' IDENTIFIED BY 'change-me';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, ALTER, INDEX, REFERENCES
    ON bindrule.* TO 'bindrule'@'localhost';
FLUSH PRIVILEGES;
```

After the schema is stable, remove `DROP` from that grant. In production, also revoke `UPDATE` and `DELETE` on `audit_logs` so application bugs cannot rewrite the audit trail.

## Install

```bash
cp .env.example .env
php8.4 artisan key:generate
php8.4 artisan bindrule:install
npm install
npm run build
```

`bindrule:install` migrates and seeds roles, the sample catalogue, discount bands, and two logins. Passwords are written to `storage/app/private/initial-credentials.txt` (mode 0600, not committed).

| Email | Role |
| --- | --- |
| partner@bindrule.local | Managing Partner |
| it@bindrule.local | IT administrator |

Both accounts must change their password, then enroll an authenticator app. The IT account can manage users and settings. It cannot approve discounts, open tax workpapers, or see confidential HR notes.

Run the app with `php8.4 artisan serve`, or point Apache at `public/` using `deploy/apache/bindrule.conf` and PHP 8.4-FPM. Add `127.0.0.1 bindrule.local` to `/etc/hosts`.

Set `APP_DEBUG=false` outside local development. Set `SESSION_SECURE_COOKIE=true` when the site is served over HTTPS.

## Security

- Argon2id password hashes, 12-character mixed passwords, and the last five passwords rejected
- Account lockout after five failures, plus request rate limits
- Required TOTP multi-factor authentication, with one-time recovery codes
- 20-minute idle sessions, encrypted session payload, regenerated session on login
- Role permissions checked on the server. Hiding a button is not the control
- Discount approvers cannot approve their own request
- Preparer and reviewer must be different people
- CNIC, phone, NTN, and tax working papers are encrypted. Audit rows store the fact of a change, not those values
- Uploads live in `storage/app/private` and are downloaded only after a permission and classification check
- Security headers, including a content security policy and clickjacking protection
- Finalized invoices, receipts, and service credit are corrected with a new record, not by deletion

## Business rules that matter

Employee credit uses the snapshotted standard fee. A client discount reduces the invoice, not the credit pool. Several people can share one case, and their percentages must total 100 unless an authorized adjustment says otherwise. Total credit cannot exceed the standard fee.

## Tests

```bash
php8.4 artisan test
```

Feature tests cover the Phase 1 acceptance cases: fee snapshot, discount versus credit, 70/20/10 allocation, a blocked 110% allocation, self-approval, partial receipts, finance blocked from tax workpapers, offboarding, lockout, and MFA.
