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

## Operations intentionally held fail-closed

- **Emergency content:** the migration has a generic restriction-state table, but no common enforcement layer currently covers all material, attachment, audio, simplified-content, recommendation, and evaluation delivery paths. A status-only mutation would create a false sense of protection, so no restriction or restoration endpoint is exposed.
- **Emergency notification:** the current draft table has no school binding for recipient scopes and no recipient/read or cancellation lifecycle. Draft/publication/cancellation is not exposed and no real notification is sent.
- **System configuration:** the BRD says the Admin manages system configuration but defines no editable keys. No guessed setting or environment/provider secret is exposed.
- **Administrator transfer:** BRD section 17 leaves provisioning and transfer policy for later agreement. Recipient eligibility and the former Admin's role/academic transition are not fully defined; the final authority transition remains unavailable.

These are independent policy/schema/enforcement limitations, not reasons to weaken the controls already implemented.

## Deployment gate and runtime status

Migration `2026_12_11_090000_create_admin_security_tables.php` is additive but remains **Pending** on `akseskelas_db`. The recorded protected backup ACL issue remains unresolved. Do not deploy the migration until a new off-repository backup has a verified checksum and owner/SYSTEM/Administrators-only ACL. Main-database migration and actual sole-Admin MFA activation have not been performed in this continuation.

Website/Android UI and SQLite in-memory feature tests do not prove production runtime acceptance. See `SESSION_HANDOFF.md` for command-level QA, main database status, and remaining runtime limitations. No real high-impact Admin mutation was run for testing.
