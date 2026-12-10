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
| Monitoring | Student/teacher detail endpoints | Available summaries are account and current relationship data; learning activity analytics are not supplied by these endpoints. |
| Profile | `GET /api/user` | Read-only profile in the new mobile workspace. No Admin-specific profile or security-settings API exists. |

All routes must retain the `auth:sanctum`, active-account, and `role:admin` middleware in `routes/api.php`. Do not treat a hidden client control as authorization.

## Client behavior and limits

The Website keeps its existing Administrator routes and interface. Student and Teacher search now sends a debounced server-side `search` query instead of filtering only the currently loaded page. Existing pagination and account-status filter parameters remain intact.

Flutter routes the authenticated `admin` role to `AdminWorkspacePage`; student and teacher role routing is unchanged. The workspace groups dashboard, account management, academic years, classes, subjects, placements, assignments, monitoring, and profile into one mobile navigation shell. It consumes the existing APIs and does not add a second backend.

The current implementation does not expose Administrator creation, role reassignment, bulk suspension, session controls, emergency actions, MFA enrollment, account transfer, or current-year switching in the mobile client. Those security-sensitive operations remain reserved for Batch 6. The profile view is intentionally read-only because no authorized profile-edit/reverification endpoint is available.

## Verification status

See `SESSION_HANDOFF.md` for the actual targeted test and runtime results. Do not infer runtime acceptance from source inspection or a successful build. Main database changes, migrations, and seeders are outside this implementation checkpoint.
