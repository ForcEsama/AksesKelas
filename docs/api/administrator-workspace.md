# Administrator workspace API and platform coverage

The Administrator Website and Flutter workspace use the existing Sanctum protected `/api/admin/*` routes. The API remains authoritative for role checks, account lifecycle, school relationships, and assignment validation.

## Existing API areas

| Workflow | Existing routes / data source | Notes |
| --- | --- | --- |
| Dashboard | `GET /api/admin/dashboard` | Counts, current academic year, and current-year placement/assignment coverage. |
| Students | `/api/admin/students` | List, create, detail, update, activate, deactivate; status changes require step-up, confirmation, and a reason code. List supports `school_id`, `is_active`, `search`, `class_id`, `academic_year`, and `placement`. |
| Teachers | `/api/admin/teachers` | List, create, detail, update, activate, deactivate; status changes require step-up, confirmation, and a reason code. List supports `search`, `class_id`, `subject_id`, and `academic_year` filters. |
| Academic years | `/api/admin/academic-years` | List/create/detail/update/activate/deactivate, impact preview, and protected current-year switch. |
| Classes and placements | `/api/admin/classes` and class-scoped students/teachers/subjects routes | Membership writes remain server validated and class scoped. |
| Subjects | `/api/admin/subjects` and class-scoped subjects routes | Subject mapping changes remain server validated. |
| Monitoring | `GET /api/admin/students/{student}/monitoring`; `GET /api/admin/teachers/{teacher}/monitoring` | Current-year academic activity summaries with answer and unpublished-result privacy limits described below. |
| Profile | `GET /api/user`; `PATCH /api/admin/profile` | Admin can update only the display name. Email and security settings remain read-only/unavailable. |

### Quick Completion additions

- `GET /api/admin/students/{student}/monitoring` returns current-year active classes, published-material completion aggregates, recent material titles/types, and published evaluation attempt status. It omits answer contents and feedback; a score is returned only after `results_published_at` is set.
- `GET /api/admin/teachers/{teacher}/monitoring` returns active current-year classes, teacher-authored material/evaluation counts and recent titles, submitted attempt totals, and grading/pending short-answer counts. It does not return learner answers or feedback.
- `PATCH /api/admin/profile` accepts only `name`. Email, password, role, and account status are not writable through this endpoint.
- Academic-year create/update requests that set `is_current` remain rejected with HTTP 403. The dedicated switch operation requires the currently verified Admin credential and a single-use step-up grant.

### Protected current-year switch

- `GET /api/admin/academic-years/{id}/switch-preview` returns the target school, current year, target year, and class/membership counts. It is read-only and should be refreshed immediately before confirmation.
- `POST /api/admin/security/step-up` issues a grant for `action=academic_year.switch`, `target_type=academic_year`, the exact target ID, and `parameters={confirmed:true,reason_code:<code>}`. The caller supplies the current password and a fresh authenticator code. The grant expires after five minutes and is usable once by the same authenticated credential.
- `POST /api/admin/academic-years/{id}/switch` requires that grant, `confirmed=true`, and `NEW_ACADEMIC_PERIOD` or `CORRECT_SELECTION`. It locks the school and target year, requires an active target and school, changes the current-year flag in one transaction, preserves historical records, and records an audit event. Selecting the already-current year consumes the grant and records a no-op audit event.
- Website and Android display the impact counts and require explicit confirmation, password, and current TOTP. Server-side checks remain authoritative. Create/update requests cannot bypass this path.

### Protected account status changes

- Existing `PATCH /api/admin/students/{id}/activate|deactivate` and `PATCH /api/admin/teachers/{id}/activate|deactivate` routes remain in place for compatibility, but now require `confirmed=true`, `reason_code` (`POLICY_REVIEW` or `REQUESTED_REACTIVATION`), and a one-use grant bound to `user_access.activate|deactivate`, target user ID, and exact parameters.
- The service rechecks the expected Student/Teacher role under a row lock, consumes the grant in the status transaction, revokes the account's Sanctum tokens and supported database Website sessions, changes status, and records an allowlisted audit event. If Website sessions cannot be revoked atomically with current session configuration, the transaction returns HTTP 409 and does not change the account.
- Website and Android ask for current password and a fresh TOTP before requesting the grant. The password and code inputs are cleared when the dialog closes or the request fails.
- These grants protect status changes only. Existing Student/Teacher create and general update endpoints are not yet wired to step-up and remain a Batch 6 security gap; do not treat the status-change protection as coverage for those routes.

All routes must retain the `auth:sanctum`, active-account, and `role:admin` middleware in `routes/api.php`. Do not treat a hidden client control as authorization.

## Client behavior and limits

The Website keeps its existing Administrator routes and interface. Student and Teacher search now sends a debounced server-side `search` query instead of filtering only the currently loaded page. Existing pagination and account-status filter parameters remain intact.

Flutter routes the authenticated `admin` role to `AdminWorkspacePage`; student and teacher role routing is unchanged. The workspace groups dashboard, account management, academic years, classes, subjects, placements, assignments, monitoring, and profile into one mobile navigation shell. It consumes the existing APIs and does not add a second backend.

The security workspace adds Administrator MFA challenges during Website and Android login, MFA status, read-only security/audit/session views, and a password-and-fresh-TOTP step-up grant endpoint. The grant is connected to protected academic-year switching and Student/Teacher activation/deactivation. Emergency actions, system configuration mutations, standalone session/token revocation, MFA replacement/recovery-code regeneration, and Administrator transfer remain unavailable until policy and cross-resource enforcement are implemented.

See [`../security/administrator-system-and-security.md`](../security/administrator-system-and-security.md) for Batch 6 routes, deployment requirements, owner enrollment, and explicitly unavailable operations.

## Verification status

See `SESSION_HANDOFF.md` for the actual targeted test and runtime results. Do not infer runtime acceptance from source inspection or a successful build. Main database changes, migrations, and seeders are outside this implementation checkpoint.
