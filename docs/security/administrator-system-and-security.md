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

- **Administrator transfer:** the approved policy is implemented in the application source for same-school current-year Teacher eligibility, recipient MFA enrollment/acceptance, reason-bound impact preview, fresh current-Admin step-up, expiry/cancellation, atomic role/history transition, access revocation, single-Admin verification, and audit. The dedicated transfer schema is now deployed. No transfer row or real authority transfer exists. The API remains fail-closed if schema readiness is lost.

These are independent policy/schema/enforcement limitations, not reasons to weaken the controls already implemented.

## Deployment gate and runtime status

At the 2026-12-12 security-schema recovery checkpoint, the initial deployment attempt's MySQL 64-character identifier issue had been corrected, the four verified empty partial tables removed through the DBA connection, and both authorized security migrations applied using `akseskelas_migrator`. That checkpoint verified 41 tables, 28 migrations Ran, and one active Admin. The following 2026-12-13 record supersedes its then-pending transfer migration status.

A fresh off-repository pre-transfer dump was created at `C:\Users\USER\AppData\Local\Temp\AksesKelasBackups\phase6_transfer_20261213_5c7a06206a324a04aad3dff3da95673b\akseskelas_db_pre_transfer_migration_20261213_validated.sql` (154,809 bytes; SHA-256 `9EB4B67A23CAB09F4753C9ECEE5E289E7B58040AA3C43EFBA9FDE530EF71C00A`) with owner/SYSTEM/Administrators-only ACL, 41 table definitions, and no `CREATE DATABASE` or `USE` statement. `information_schema` contained no routines, triggers, or events, so the dump omitted these absent object classes. Restore verification was not performed. Dedicated runtime and migrator accounts remain on their approved least-privilege grants with DPAPI-protected local credentials; effective connection identity is `akseskelas_runtime@localhost`, and the migrator has only schema DDL plus migration-table read/insert privileges. The Laravel `.env` was not changed in this operation.

The separately approved `2026_12_12_090000_create_administrator_transfers_table` migration is now deployed using `akseskelas_migrator`. Main database status is 29 migrations Ran, 42 InnoDB/utf8mb4 tables, one active Administrator, one enabled MFA factor, and zero transfer rows. The transfer table has three foreign keys, one unique active-lock index, and two lookup indexes. No real authority transfer was run. Since the pre-migration snapshot, activity tables also gained audit/challenge/session records; aggregate audit review shows successful Admin MFA enrollment/verification events. These are recorded as concurrent runtime activity, not as data changes caused by the additive migration. Counts for the remaining original tables matched the captured snapshot.

Laravel `/login` returned HTTP 200. The AksesKelas_E2E AVD booted as `emulator-5554` (Android 15/API 35), the current debug APK was installed with `adb install -r`, its process remained alive, and the emulator reached host gateway `10.0.2.2`. Owner-authenticated Website and Android dashboard acceptance remains pending; installation and network reachability do not establish a successful login or feature acceptance. See `SESSION_HANDOFF.md` for commands/results and the remaining owner action.

Website/Android UI and SQLite in-memory feature tests do not prove production runtime acceptance. See `SESSION_HANDOFF.md` for command-level QA, main database status, and remaining runtime limitations. No real high-impact Admin mutation was run for testing.
