# Administrator System and Security — Batch 6

## Delivered in the current source checkpoint

- Administrator Website and API requests are guarded by the `admin.mfa` server middleware after the additive security migration is present. A credential must have a non-revoked server-side verification binding for the current Website session or Sanctum token.
- When the required security tables are absent or cannot be checked, Administrator login, MFA endpoints, and protected routes fail closed with a controlled unavailable response. They do not issue an Administrator token or keep a password-authenticated Website session.
- Password authentication creates a five-minute, single-use enrollment or login challenge. An API token is issued only after MFA verification and keeps the existing 30-day per-token expiry. Enrollment secrets are encrypted; recovery codes are shown once and stored as hashes. TOTP verification uses a monotonic step to reject code replay. Challenge verification is rate limited.
- `POST /api/admin/security/step-up` and `POST /admin/security/step-up` require the current password and a fresh, non-replayed TOTP code. They issue a five-minute random grant bound to the current credential, action, target, and canonicalized parameter hash. The server-side consumer is single-use and should be called inside the same outer database transaction as the protected mutation.
- Website enrollment uses a locally rendered QR. Android receives the same challenge contract and can enter the enrollment secret manually. Neither client persists challenge data or MFA codes in ordinary preferences.
- The read-only security overview, own-account session/token inventory, and paginated audit list use server data. Audit metadata is allowlisted; free-form reasons are discarded unless they are short reason codes. Ordinary application interfaces have no audit edit/delete operation.
- Existing Administrator profile editing remains name-only. Academic-year switching remains server-side fail-closed (`config/admin_security.php` is false and current-year create/update attempts are rejected).

## Routes and client sections

- Web MFA: `GET/POST /admin/mfa`.
- API challenge: `POST /api/login/mfa/enrollment`, `POST /api/login/mfa/verify`.
- API security: `GET /api/admin/security/overview`, `GET /api/admin/audit-events`, `GET /api/admin/sessions`.
- Website sections: `/admin/security`, `/admin/audit-log`, `/admin/sessions`.
- Flutter exposes matching security overview, audit list, and own sessions sections; login handles the MFA challenge before storing an Administrator token.

## Explicitly unavailable; not implemented as working security operations

The step-up grant foundation is not yet wired to mutation workflows. Therefore MFA/recovery-code replacement, session/token revocation, system configuration changes, User Access Control mutations, academic-year switching, emergency content restrictions, emergency notification publication/cancellation, and Administrator transfer remain unavailable. Their visible sections explain the blocker and do not submit mutations. Do not treat confirmation dialogs or navigation as authorization.

Recovery-code regeneration and authenticator replacement need an owner-approved recovery/identity policy. Administrator recipient eligibility and post-transfer role policy are also unresolved. Emergency content enforcement must be applied consistently to material, attachment, audio, simplified-content, recommendation, and evaluation access before controls can be enabled.

## Database and deployment gate

Migration `2026_12_11_090000_create_admin_security_tables.php` is additive and covers MFA factors, hashed recovery codes, challenges, verified credentials, step-up grant storage, audit events, emergency restriction state, and emergency notification drafts. It has **not** been applied to `akseskelas_db`; automated tests run the migration against an explicitly constructed SQLite in-memory schema. MySQL 8.4 behavior, migration deployment, and rollback have not been independently verified in this checkpoint.

Do not deploy this code against the main database until a new backup outside the repository and public web root has a verified checksum and owner/SYSTEM/Administrators-only ACL. A previously recorded TEMP backup ACL attempt was denied by Windows. No backup was created or ACL changed by this checkpoint. The migration and route middleware must be deployed together; until migration, routes depending on the new tables are unavailable.

## Sole Administrator enrollment and activation

No real Administrator was enrolled or automatically activated. After the backup and migration deployment is separately cleared, the sole Administrator must use the ordinary Website login, complete the enrollment challenge at `/admin/mfa` with an authenticator application, and store the one-time recovery codes securely. Android enrollment may enter the secret manually. Do not send the secret or codes in chat, logs, screenshots, or repository evidence. Verify Website and Android MFA login and recovery readiness before relying on enforcement. If enrollment fails, stop and use the owner-controlled recovery policy; there is no bypass endpoint or master credential.

## Verification boundaries

- Targeted Laravel tests use SQLite `:memory:` and cover enrollment-before-token, verified API token access, denial of unverified tokens, challenge replay denial, fail-closed behavior when the security schema is absent, and step-up action binding and one-time consumption.
- Website/Android live MFA enrollment, real sole-Administrator activation, recovery use, and security runtime acceptance have not been run.
- No main database query or write, migration, seeder, account edit, session revocation, emergency action, transfer, or push is part of this checkpoint.
- Application-level audit rows are append-only through the exposed interfaces; this is not a cryptographic tamper-proof log.
