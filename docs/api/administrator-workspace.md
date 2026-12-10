# Administrator workspace API and platform coverage

The Administrator Website and Flutter workspace use the existing Sanctum protected `/api/admin/*` routes. The API remains authoritative for role checks, account lifecycle, school relationships, and assignment validation.

## Existing API areas

| Workflow | Existing routes / data source | Notes |
| --- | --- | --- |
| Dashboard | `GET /api/admin/dashboard` | Counts, current academic year, and current-year placement/assignment coverage. |
| Students | `/api/admin/students` | List, create, detail, update, activate, deactivate; list supports `school_id`, `is_active`, `search`, `class_id`, `academic_year`, and `placement`. |
| Teachers | `/api/admin/teachers` | List, create, detail, update, activate, deactivate; list supports `search`, `class_id`, `subject_id`, and `academic_year` filters. |
| Academic years | `/api/admin/academic-years` | List/create/detail/update/activate/deactivate. Current-year changes are high impact and require security review. |
| Classes and placements | `/api/admin/classes` and class-scoped students/teachers/subjects routes | Membership writes remain server validated and class scoped. |
| Subjects | `/api/admin/subjects` and class-scoped subjects routes | Subject mapping changes remain server validated. |
| Monitoring | `GET /api/admin/students/{student}/monitoring`; `GET /api/admin/teachers/{teacher}/monitoring` | Current-year academic activity summaries with answer and unpublished-result privacy limits described below. |
| Profile | `GET /api/user`; `PATCH /api/admin/profile` | Admin can update only the display name. Email and security settings remain read-only/unavailable. |

### Quick Completion additions

- `GET /api/admin/students/{student}/monitoring` returns current-year active classes, published-material completion aggregates, recent material titles/types, and published evaluation attempt status. It omits answer contents and feedback; a score is returned only after `results_published_at` is set.
- `GET /api/admin/teachers/{teacher}/monitoring` returns active current-year classes, teacher-authored material/evaluation counts and recent titles, submitted attempt totals, and grading/pending short-answer counts. It does not return learner answers or feedback.
- `PATCH /api/admin/profile` accepts only `name`. Email, password, role, and account status are not writable through this endpoint.
- Academic-year create/update requests that set `is_current` are rejected with HTTP 403 while `config('admin_security.allow_current_academic_year_switch')` is false. This configuration is hardcoded closed; it cannot be enabled through `.env`. The Website no longer presents a current-year switch control.

All routes must retain the `auth:sanctum`, active-account, and `role:admin` middleware in `routes/api.php`. Do not treat a hidden client control as authorization.

## Client behavior and limits

The Website keeps its existing Administrator routes and interface. Student and Teacher search now sends a debounced server-side `search` query instead of filtering only the currently loaded page. Existing pagination and account-status filter parameters remain intact.

Flutter routes the authenticated `admin` role to `AdminWorkspacePage`; student and teacher role routing is unchanged. The workspace groups dashboard, account management, academic years, classes, subjects, placements, assignments, monitoring, and profile into one mobile navigation shell. It consumes the existing APIs and does not add a second backend.

The security workspace adds Administrator MFA challenges during Website and Android login, MFA status, read-only security/audit/session views, a password-and-fresh-TOTP step-up grant endpoint, and name-only profile editing. The grant consumer is a server-side foundation and is not yet connected to mutation workflows. Emergency actions, system configuration mutations, access restrictions, session/token revocation, MFA replacement/recovery-code regeneration, Administrator transfer, and current-year switching remain unavailable. A hidden or disabled client control is never the authorization boundary.

See [`../security/administrator-system-and-security.md`](../security/administrator-system-and-security.md) for Batch 6 routes, deployment requirements, owner enrollment, and explicitly unavailable operations.

## Verification status

See `SESSION_HANDOFF.md` for the actual targeted test and runtime results. Do not infer runtime acceptance from source inspection or a successful build. Main database changes, migrations, and seeders are outside this implementation checkpoint.
