# Administrator system and security

## Controls in source

- Admin Website and API access require an active Admin role and verified MFA binding. Missing/unavailable security schema fails closed.
- MFA secrets are encrypted, recovery codes are stored as hashes and shown once, and TOTP replay is rejected.
- A step-up grant requires the current password and a fresh TOTP. It is five-minute, single-use, and bound to one credential, action, target, and parameter set.
- Password change, authenticator replacement, recovery-code regeneration, own session/token revocation, other-credential revocation, and authorized Student/Teacher session inventory/revocation use the existing grant service.
- Authenticator replacement keeps the existing factor until the new secret is confirmed; successful replacement generates new recovery hashes and revokes prior credentials.
- Student/Teacher account creation and update require target/action-bound step-up grants. Identity/school/password changes revoke existing sessions and tokens. Account status changes keep their established protected workflow.
- Account mutation, status mutation, session revocation, credential changes, academic year switching, and audit insertion share a transaction where the backing database supports it. Unsupported session-store configuration fails closed.
- Audit is append-only through application routes. Search/detail and per-user access history expose only safe fields and allowlisted metadata, not passwords, secrets, OTP/recovery codes, raw tokens, session payloads, or student answers.
- Admin profile editing remains limited to the display name. Academic year switching remains a dedicated preview + confirmation + step-up operation; generic create/update cannot set the current flag.
- School system configuration is limited to the existing identity/contact columns (`name`, `email`, `phone`, `address`). Server validation rejects unsupported keys; the step-up grant is tied to the normalized values and mandatory audit metadata is allowlisted.
- Emergency content state is reversible and separate from academic publication. Student material/evaluation access and related private delivery paths consult the shared restriction gate; student progress, attempts, answers, and grades are retained.
- Emergency notifications are school scoped and use a server-generated recipient snapshot. Selected classes must be active in the school's current year, and members must be active with a matching student/teacher role. Publish/cancel require confirmation, reason code, step-up, a transaction, and audit. The publication grant includes the hash of the previewed destination and message configuration.
- The emergency activity page is a filtered view over the existing append-only audit stream; it does not introduce separate mutable audit storage.

## Operations intentionally held fail-closed

- **Administrator transfer:** the owner has approved the same-school active Teacher recipient policy, explicit acceptance, recipient MFA readiness, fresh current-Admin password/TOTP, reason/preview/confirmation, eligible former-Admin transition, credential revocation, one active Admin, and mandatory audit. The workflow has not been implemented or exercised; no authority transfer has occurred.

These are independent policy/schema/enforcement limitations, not reasons to weaken the controls already implemented.

## Deployment gate and runtime status

On 2026-12-12 the first authorized migration, `2026_12_11_090000_create_admin_security_tables.php`, failed on MySQL's 64-character identifier limit for the generated `admin_verified_credentials_user_id_credential_type_revoked_at_index`. It left four empty tables (`admin_mfa_factors`, `admin_mfa_recovery_codes`, `admin_auth_challenges`, and `admin_verified_credentials`) in `akseskelas_db`; the last table is missing its `credential_hash` unique index and composite user/type/revocation index. The migration was not recorded as ran, and the follow-up migration was not attempted. Existing application data remains at 228 rows with one active Admin. Do not rerun or repair this partial schema until a reviewed recovery is approved.

A fresh off-repository full dump was created at `C:\Users\USER\AppData\Local\Temp\AksesKelasBackups\phase6_final_20261212_a3ab1bd2a95b4a5ea30d6504c3a58ac1\akseskelas_db_full_20261212.sql` (141,494 bytes; SHA-256 `B5CF8D641F9D90C1458C794BEF6907C0152241B34B47F39E627FA11418146A42`) with owner/SYSTEM/Administrators-only ACL and no `CREATE DATABASE` or `USE` statement. Restore verification was not performed. Dedicated runtime and migrator accounts were created with the approved least-privilege grants and DPAPI-protected local credentials. Laravel `.env` is protected and now uses the runtime account; the effective Laravel database identity check passed. Actual sole-Admin MFA activation and authenticated Website/Android acceptance have not been performed. Security-dependent routes remain fail-closed while the required schema is incomplete.

Website/Android UI and SQLite in-memory feature tests do not prove production runtime acceptance. See `SESSION_HANDOFF.md` for command-level QA, main database status, and remaining runtime limitations. No real high-impact Admin mutation was run for testing.
