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

- **Administrator transfer:** BRD section 17 leaves provisioning and transfer policy for later agreement. Recipient eligibility and the former Admin's role/academic transition are not fully defined; the final authority transition remains unavailable.

These are independent policy/schema/enforcement limitations, not reasons to weaken the controls already implemented.

## Deployment gate and runtime status

Migrations `2026_12_11_090000_create_admin_security_tables.php` and `2026_12_11_100000_extend_admin_emergency_notifications.php` are not deployed on `akseskelas_db`. The protected backup ACL issue remains unresolved, and the current application connection is overprivileged. Do not deploy until a fresh off-repository backup has verified checksum and owner/SYSTEM/Administrators-only ACL, and an authorized least-privilege migration connection is in place. Actual sole-Admin MFA activation has not been performed.

Website/Android UI and SQLite in-memory feature tests do not prove production runtime acceptance. See `SESSION_HANDOFF.md` for command-level QA, main database status, and remaining runtime limitations. No real high-impact Admin mutation was run for testing.
