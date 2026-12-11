# Administrator workspace API

The Website and Flutter Admin workspaces use the same authenticated `/api/admin/*` routes. The server remains authoritative for role, active-account, school, relationship, and step-up checks.

## Supported workflows

| Workflow | Routes / data source | Security behavior |
| --- | --- | --- |
| Dashboard and academic data | `GET /api/admin/dashboard`; schools, academic years, classes, subjects | Admin role and active account; mutations retain existing relationship validation. |
| Students and teachers | `/api/admin/students`, `/api/admin/teachers` | Create/update require a one-use action-bound step-up grant. Status activation/deactivation also requires confirmation and a reason code; access revocation and audit are transactional. |
| Monitoring | `GET /api/admin/students/{student}/monitoring`; `GET /api/admin/teachers/{teacher}/monitoring` | Uses actual current-year learning/evaluation activity and omits private answer content and unpublished results. |
| Profile | `GET /api/user`; `PATCH /api/admin/profile` | Only the display name is editable; email, role, password, and status are excluded. |
| Academic year | `/api/admin/academic-years` | Current-year changes are only permitted through the dedicated impact-preview and step-up switch workflow. Ordinary create/update cannot set `is_current`. |
| Audit | `GET /api/admin/audit-events`; `GET /api/admin/audit-events/{event}` | Search by action/target/reason/correlation ID; filter by outcome or emergency action; detail exposes allowlisted metadata only. No edit/delete route exists. |
| Own credentials | `GET /api/admin/sessions`; `POST /api/admin/sessions/revoke-others`; `DELETE /api/admin/sessions/{web|tokens}/…` | Individual and bulk revocation require a grant bound to the exact target. Current credential is protected from individual revocation. Raw session IDs, payloads, and token values are never returned. |
| User credential inventory | `GET /api/admin/users/{user}/sessions`; `GET /api/admin/users/{user}/access-history`; `DELETE /api/admin/users/{user}/sessions/{web|tokens}/…` | Only Student/Teacher targets; session references are HMACs; revocation requires a target-bound grant and audit. Access history contains only administrative lifecycle summaries. |
| Password and MFA | `POST /api/admin/security/password`; `POST /api/admin/security/mfa/replacement`; `POST /api/admin/security/mfa/replacement/confirm`; `POST /api/admin/security/mfa/recovery-codes/regenerate` | Fresh password/TOTP issues the single-use grant. Replacement MFA is confirmed before the old factor changes. Recovery codes are hashed and displayed once. Successful credential rotation revokes prior sessions/tokens. |

Step-up grants expire after five minutes and are bound to the authenticated credential, action, target, and canonical parameter set. Mutations consume the grant inside their transaction and append an audit event. The configured database session store must support atomic session revocation; otherwise sensitive operations return a controlled conflict.

The Website and Flutter clients use these routes for account editing, own and user session inventory/revocation, profile name editing, audit filtering/detail, and password/MFA/recovery flows. Client controls do not substitute for API authorization.

## Explicitly unavailable operations

- **Emergency content restriction:** the current generic state table is not enforced consistently across material, private attachment, audio, simplified content, recommendation, and evaluation delivery. No restriction mutation is exposed until a shared enforcement gate covers every relevant path.
- **Emergency notifications:** the available schema cannot bind a school to the supported recipient scopes or represent recipient read/cancellation lifecycle. No draft or publication mutation is exposed; real user notification delivery is not tested.
- **System configuration:** the BRD requires configuration management but does not define which setting keys are editable. No guessed fields or environment secrets are exposed.
- **Administrator transfer:** the BRD states that provisioning/transfer policy remains to be finalized. Eligible recipient and former-Admin role/academic relationship rules therefore remain unresolved; transfer execution stays fail-closed.

The additive security migration `2026_12_11_090000_create_admin_security_tables` is still pending on `akseskelas_db`. Routes that depend on its tables remain unavailable on that database until a separately approved deployment passes the protected-backup gate and the sole Admin completes MFA enrollment. No production runtime acceptance is implied by source tests.

See [`../security/administrator-system-and-security.md`](../security/administrator-system-and-security.md) and `SESSION_HANDOFF.md` for deployment and QA status.
