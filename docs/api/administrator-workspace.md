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
| System configuration | `GET /api/admin/system-config`; `PATCH /api/admin/system-config/schools/{school}` | Only existing school identity/contact fields (`name`, `email`, `phone`, `address`) are writable. Unknown fields are rejected. Updates require explicit confirmation and a grant bound to the canonical values; audit records contain only the reason code. Environment and provider secrets are never exposed. |
| Emergency content | `GET /api/admin/emergency/content`; `GET /api/admin/emergency/content/{material|evaluation}/{id}`; `POST .../{id}/restrict`; `POST .../{id}/restore` | Inventory and impact preview are read-only. Restrict/restore require confirmation, a reason and reason code, and a one-use grant in the same transaction as the state and audit write. Shared access checks cover student material list/detail, private attachments/audio, simplified-content/AI assistance, recommendations, dashboard/progress, and student evaluation delivery. Existing content, answers, attempts, and grades remain intact. |
| Emergency notifications | `/api/admin/emergency/notifications` | Draft create/edit, detail, recipient preview, publish, and cancellation use same-school active users. Class recipients must be members of selected active classes in the current school year with matching roles. Publication snapshots recipients; its grant is bound to a hash of the previewed school, scope, selected classes, title, and body. Duplicate publication is rejected; cancellation preserves recipient/read history. Student/Teacher notification feeds show only published notices snapshotted for that user. No external provider is used. |
| Emergency activity | `GET /api/admin/emergency/activity` | Reuses the append-only audit stream and forces emergency scope. Search, pagination, event details, actor/target, reason code, timestamp, and outcome follow the existing audit allowlist; there is no edit/delete route. |

Step-up grants expire after five minutes and are bound to the authenticated credential, action, target, and canonical parameter set. Mutations consume the grant inside their transaction and append an audit event. The configured database session store must support atomic session revocation; otherwise sensitive operations return a controlled conflict.

The Website and Flutter clients use these routes for account editing, own and user session inventory/revocation, profile name editing, audit filtering/detail, and password/MFA/recovery flows. Client controls do not substitute for API authorization.

## Explicitly unavailable operations

- **Administrator transfer:** the owner has approved the transfer policy, but the workflow is not implemented and no authority transition has occurred.
- **Production operation of security-dependent controls:** the first authorized migration failed partway on a MySQL index-name length limit. Four empty security tables remain, one of them missing two indexes; the migration is not recorded as ran and the follow-up migration was not attempted. The sole Admin has not completed real MFA enrollment/recovery readiness. A reviewed recovery plan is required before any further schema change; dependent Admin routes remain fail-closed.

The fresh protected backup and exact partial-schema state are documented in `SESSION_HANDOFF.md` and [`../security/administrator-system-and-security.md`](../security/administrator-system-and-security.md). SQLite feature tests and effective runtime-account verification do not imply production security readiness.

See [`../security/administrator-system-and-security.md`](../security/administrator-system-and-security.md) and `SESSION_HANDOFF.md` for deployment and QA status.
