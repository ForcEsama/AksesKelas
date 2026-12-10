# Administrator System and Security — Batch 6

## Delivered in the current source checkpoint

- Administrator Website and API requests are guarded by the `admin.mfa` server middleware after the additive security migration is present. A credential must have a non-revoked server-side verification binding for the current Website session or Sanctum token.
- When the required security tables are absent or cannot be checked, Administrator login, MFA endpoints, and protected routes fail closed with a controlled unavailable response. They do not issue an Administrator token or keep a password-authenticated Website session.
- Password authentication creates a five-minute, single-use enrollment or login challenge. An API token is issued only after MFA verification and keeps the existing 30-day per-token expiry. Enrollment secrets are encrypted; recovery codes are shown once and stored as hashes. TOTP verification uses a monotonic step to reject code replay. Challenge verification is rate limited.
- `POST /api/admin/security/step-up` and `POST /admin/security/step-up` require the current password and a fresh, non-replayed TOTP code. They issue a five-minute random grant bound to the current credential, action, target, and canonicalized parameter hash. The server-side consumer is single-use and should be called inside the same outer database transaction as the protected mutation.
- Website enrollment uses a locally rendered QR. Android receives the same challenge contract and can enter the enrollment secret manually. Neither client persists challenge data or MFA codes in ordinary preferences.
- The read-only security overview, own-account session/token inventory, and paginated audit list use server data. Audit metadata is allowlisted; free-form reasons are discarded unless they are short reason codes. Ordinary application interfaces have no audit edit/delete operation.
- Existing Administrator profile editing remains name-only. Protected academic-year switching and Student/Teacher activation/deactivation are now connected to the step-up grant consumer, but they remain operationally unavailable on the main database until its pending security migration is safely deployed and an Administrator completes MFA enrollment.

## Routes and client sections

- Web MFA: `GET/POST /admin/mfa`.
- API challenge: `POST /api/login/mfa/enrollment`, `POST /api/login/mfa/verify`.
- API security: `GET /api/admin/security/overview`, `GET /api/admin/audit-events`, `GET /api/admin/sessions`.
- Website sections: `/admin/security`, `/admin/audit-log`, `/admin/sessions`.
- Flutter exposes matching security overview, audit list, and own sessions sections; login handles the MFA challenge before storing an Administrator token.

## Implemented protected operations and remaining unavailable workflows

- Student/Teacher activation and deactivation consume a credential-bound, single-use step-up grant inside the status transaction, revoke Sanctum tokens and supported database sessions, and write an audit event. If the configured session store cannot be revoked atomically, the operation fails closed. Existing Student/Teacher create/update endpoints still need equivalent step-up coverage before this area can be considered complete.
- Academic-year switching has a dedicated preview and mutation endpoint. The mutation consumes the grant inside a transaction, locks the school and target year, preserves academic records, and records an audit event. Ordinary create/update endpoints reject attempts to set `is_current` regardless of the legacy config flag.
- System configuration mutations, emergency content restriction/restoration, emergency notification draft/publication/cancellation, independent session/token revocation, password change, MFA authenticator replacement, recovery-code regeneration, and Administrator transfer are not implemented as working operations. Existing read-only sections do not count as completion.

Recovery-code regeneration and authenticator replacement still need an owner-approved recovery/identity policy. Administrator recipient eligibility and post-transfer role policy are unresolved. Emergency content enforcement must be applied consistently to material, attachment, audio, simplified-content, recommendation, and evaluation access before controls can be enabled. Notification recipient scope and read/cancel behavior must be defined before sending or withdrawing notifications.

## Database and deployment gate

Migration `2026_12_11_090000_create_admin_security_tables.php` is additive and covers MFA factors, hashed recovery codes, challenges, verified credentials, step-up grant storage, audit events, emergency restriction state, and emergency notification drafts. It has **not** been applied to `akseskelas_db`; automated tests run the migration against an explicitly constructed SQLite in-memory schema. MySQL 8.4 behavior, migration deployment, and rollback have not been independently verified in this checkpoint.

Do not deploy this code against the main database until a new backup outside the repository and public web root has a verified checksum and owner/SYSTEM/Administrators-only ACL. A previously recorded TEMP backup ACL attempt was denied by Windows. No backup was created or ACL changed by this checkpoint. The migration and route middleware must be deployed together; until migration, routes depending on the new tables are unavailable.

## Sole Administrator enrollment and activation

No real Administrator was enrolled or automatically activated. After the backup and migration deployment is separately cleared, the sole Administrator must use the ordinary Website login, complete the enrollment challenge at `/admin/mfa` with an authenticator application, and store the one-time recovery codes securely. Android enrollment may enter the secret manually. Do not send the secret or codes in chat, logs, screenshots, or repository evidence. Verify Website and Android MFA login and recovery readiness before relying on enforcement. If enrollment fails, stop and use the owner-controlled recovery policy; there is no bypass endpoint or master credential.

## Verification boundaries

- Targeted Laravel tests use SQLite `:memory:` and cover enrollment-before-token, verified API token access, denial of unverified tokens, challenge replay denial, fail-closed behavior when the security schema is absent, step-up action binding and one-time consumption, protected year switching, and protected Student/Teacher deactivation and revocation.
- Website/Android live MFA enrollment, real sole-Administrator activation, recovery use, and security runtime acceptance have not been run.
- The latest focused main-database inspection was read-only: runtime identity resolved to `akseskelas_db` / MySQL 8.4.3 / `root@localhost`, and the aggregate active Administrator assignment count was 1. No user identity or account data was displayed. The security migration remains pending; no main-database write, seeder, account edit, session revocation, emergency action, transfer, or push was performed.
- Application-level audit rows are append-only through the exposed interfaces; this is not a cryptographic tamper-proof log.
