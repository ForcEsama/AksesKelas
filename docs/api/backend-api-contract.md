# Backend API contract — Fase 3

API routes use the `/api` prefix. Protected routes require Sanctum authentication and an active account. Admin, teacher, and student routes also require the matching server-side role; a role supplied by a client is never used as authorization.

## Response envelope

New and normalized responses use this base shape:

```json
{
  "message": "Request completed.",
  "data": {}
}
```

An empty successful result uses `data: null`; an empty collection uses `data: []`. Validation failures return HTTP 422 and include field errors:

```json
{
  "message": "The given data was invalid.",
  "data": null,
  "errors": {
    "field": ["A validation message."]
  }
}
```

Authentication failures use 401, authorization failures use 403, missing resources use 404, conflicts use 409, throttling uses 429 with `Retry-After`, and unexpected API errors use a generic 500 message. Errors have `data: null`; unexpected errors do not expose exception details.

Login and profile keep their pre-existing root `user`, `token`, and `token_type` fields for current clients. The canonical login payload is also available at `data` (including `data.user.role`, `data.token`, and `data.token_type`); profile is available at `data.user`. The root aliases are compatibility fields, not separate sources of authority. Login's `user.role` is the active role resolved by Laravel.

## Authentication and user

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| POST | `/api/login` | Public, rate limited | Issue a 30-day Sanctum bearer token after credential and account checks. |
| POST | `/api/logout` | Sanctum, active | Revoke the current bearer token; stateful cookie requests cannot revoke a bearer token and receive a clear client error. |
| GET | `/api/user` | Sanctum, active | Return authenticated user's profile and active role. |

Website sign-in/out remains on Laravel web session routes; API bearer tokens are for API clients.

## Dashboard, student and teacher

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| GET | `/api/admin/dashboard` | Admin | Global school, user, student, teacher, class and academic-year counts. |
| GET | `/api/teacher/dashboard` | Teacher | Current-year assigned-class and student summary for the authenticated teacher. |
| GET | `/api/teacher/classes` | Teacher | Active current-year classes assigned to the authenticated teacher. |
| GET | `/api/student/dashboard` | Student | Dashboard summary using the same current-class selection as My Class. |
| GET | `/api/student/my-class` | Student | Active current-year class, same-school subjects, roster count, school and available homeroom/learning summary data. |
| GET | `/api/student/progress` | Student | Current-class learning summary, published evaluation results, and up to 50 server-confirmed material access records. |
| GET | `/api/student/accessibility-preferences` | Active Student | Read effective preferences for the authenticated student; defaults are returned without creating a record. |
| PATCH | `/api/student/accessibility-preferences` | Active Student | Partially update allowlisted preferences for the authenticated student. |
| POST | `/api/student/accessibility-preferences/reset` | Active Student | Persist the approved defaults for the authenticated student. |

### Student accessibility preferences

All three endpoints require `auth:sanctum`, the existing active-account middleware, and the student role. The authenticated principal determines ownership; request fields such as `user_id`, `id`, and `role` are rejected. Responses use the standard `{message, data}` envelope, and validation failures use HTTP 422 with field errors.

`GET` returns every effective preference. When no row exists, it returns the defaults below without inserting a row. `PATCH` accepts one or more preference fields, preserves omitted values, rejects empty payloads, unknown fields, nulls, arrays, and invalid values, and saves all fields atomically. `POST .../reset` writes the defaults to the current student's row; it rejects request parameters/payloads and repeated resets have the same result.

| Field | Allowed values | Default |
| --- | --- | --- |
| `font_size` | `default`, `large`, `larger` | `default` |
| `font_family` | `poppins`, `system` | `poppins` |
| `contrast_mode` | `standard`, `high` | `standard` |
| `line_spacing` | `normal`, `relaxed`, `wide` | `normal` |
| `paragraph_spacing` | `normal`, `relaxed`, `wide` | `normal` |
| `preferred_material_format` | `automatic`, `text`, `audio`, `visual`, `simplified` | `automatic` |
| `audio_playback_speed` | `0.75`, `1.00`, `1.25`, `1.50`, `1.75`, `2.00` (JSON number) | `1.00` |

The Website and Flutter student reading views apply the stored font, contrast, line-spacing, paragraph-spacing, preferred-format, and audio-speed preferences. `audio` selects local device/browser speech where supported; it does not invoke external speech generation. `simplified` only selects original simplified content when that content is actually present and does not trigger AI generation. `automatic` leaves format choice to existing material availability. Account deactivation retains the preference row; the foreign key follows the project's restrictive account-history deletion policy.

### Student learning history

`GET /api/student/progress` includes `data.material_history` as a backward-compatible field. It contains up to 50 most recently accessed published materials from the authenticated student's active current class and active class-subject mappings. Each item includes `material_id`, `title`, `subject_name`, `class_name`, `last_accessed_at`, `is_completed`, and `completed_at`. The list is sourced from the student's existing `student_material_progress` rows; it does not infer completion from opening or listening. When the student has no current class or no history, the field is an empty array. The existing progress ownership, class authorization, and published-material filters apply.

#### Smart Reading audio

`GET /api/student/materials/{material}/audio?voice=female|male` generates or streams full-material MP3 only after the existing Sanctum, active-account, student-role, and material-view authorization checks. `POST` to the same path accepts `{ "voice": "female", "text": "..." }` for a selected passage or section; the server verifies the normalized text occurs in that authorized material before any external provider call. Arbitrary text is rejected with HTTP 422. Both methods are limited by the `student-material-audio` per-user-and-IP limiter and return private `audio/mpeg` with `no-store`; the private cache path is never returned.

External processing is disabled by default. An operator must explicitly set `LEARNING_MATERIAL_AUDIO_EDGE_ENABLED=true`, list consented material IDs in `LEARNING_MATERIAL_AUDIO_EDGE_ALLOWED_IDS` (comma-separated), and pin each approved revision in `LEARNING_MATERIAL_AUDIO_EDGE_APPROVED_REVISIONS` as comma-separated `id:sha256` pairs. A revision fingerprint covers the current title, description, and body; any edit invalidates approval until the new revision is reviewed and explicitly approved. Authorization to read a material alone is not consent. The server uses the Indonesian Gadis/Ardi voice map, a bounded generation timeout/input/output size, private cache under the configured local private disk, and the existing `scripts/tts_synthesize.py`. Its project-managed dependency is pinned in `scripts/requirements-tts.txt`; install it inside a dedicated virtual environment rather than globally. `LEARNING_MATERIAL_AUDIO_PYTHON_BINARY` can select that environment's Python executable; `LEARNING_MATERIAL_AUDIO_EDGE_TIMEOUT`, `LEARNING_MATERIAL_AUDIO_MAX_CHARACTERS`, `LEARNING_MATERIAL_AUDIO_MAX_BYTES`, and `LEARNING_MATERIAL_AUDIO_RATE_LIMIT` configure bounds. Apply configuration through the normal Laravel deployment configuration process and rebuild config cache as appropriate; do not add credentials to source.

When Edge TTS is disabled, unapproved for the specific material, unavailable, or fails, Website and Flutter attempt local Indonesian speech. The Website accepts only browser voices marked local; Android's existing local-speech bridge filters out voices requiring network access. HTTP 401/403/404/409/422 are not converted into local playback, so clients cannot bypass session or material authorization. Binary audio is delivered only after authorization on each request. PDF/video/image bytes are not extracted for speech.

Example partial update:

```json
{
  "font_size": "large",
  "contrast_mode": "high",
  "line_spacing": "relaxed"
}
```

Example success response (`GET`, `PATCH`, or reset):

```json
{
  "message": "Preferensi aksesibilitas berhasil disimpan.",
  "data": {
    "font_size": "large",
    "font_family": "poppins",
    "contrast_mode": "high",
    "line_spacing": "relaxed",
    "paragraph_spacing": "normal",
    "preferred_material_format": "automatic",
    "audio_playback_speed": 1.0
  }
}
```

Dashboard year selection uses the school's explicit current academic-year marker and active state. It does not infer the current year by sorting year labels. A missing or contradictory current-year setup fails closed rather than returning a potentially incorrect class.

## Admin academic management

The admin is a global administrator, constrained to the single active admin account. The school is explicit in create/list filters; nested class/subject/year relationships are checked server-side for the same school.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/admin/academic-years?school_id={id}` | List academic years; optional school filter. |
| POST | `/api/admin/academic-years` | Create a year for a school. |
| GET | `/api/admin/academic-years/{academicYear}` | Read one year. |
| PATCH | `/api/admin/academic-years/{academicYear}` | Update year fields; setting `is_current: true` activates it and atomically clears the former current year for that school. |
| PATCH | `/api/admin/academic-years/{academicYear}/activate` | Activate a year without making it current. |
| PATCH | `/api/admin/academic-years/{academicYear}/deactivate` | Deactivate a non-current year. The current year cannot be deactivated. |
| GET | `/api/admin/subjects?school_id={id}` | List subjects; optional school filter. |
| POST | `/api/admin/subjects` | Create a school subject. |
| PATCH | `/api/admin/subjects/{subject}` | Update a subject. |
| PATCH | `/api/admin/subjects/{subject}/activate` | Activate a subject. |
| PATCH | `/api/admin/subjects/{subject}/deactivate` | Deactivate a subject while retaining its history. |
| GET | `/api/admin/classes/{class}/subjects` | List class subject mappings. |
| POST | `/api/admin/classes/{class}/subjects` | Assign a same-school active subject to a class. |
| DELETE | `/api/admin/classes/{class}/subjects/{subject}` | Soft-disable the mapping and retain its history. |

Academic-year changes lock the school row in a transaction to serialize selection of the current year. Assignment operations validate school relationships and retain mapping history. Database uniqueness remains the final guard against duplicate records.

## Admin classes, assignments and accounts

These existing endpoints retain their paths and are protected by `auth:sanctum`, active-account middleware, and admin role middleware:

| Method | Path |
| --- | --- |
| GET, POST | `/api/admin/classes` |
| GET, PUT, DELETE | `/api/admin/classes/{class}` |
| GET, POST | `/api/admin/classes/{class}/students` |
| POST | `/api/admin/students/{student}/transfer-class` |
| GET, POST | `/api/admin/classes/{class}/teachers` |
| DELETE | `/api/admin/classes/{class}/teachers/{teacher}` |
| GET, POST | `/api/admin/students` |
| GET, PUT | `/api/admin/students/{student}` |
| PATCH | `/api/admin/students/{student}/activate` |
| PATCH | `/api/admin/students/{student}/deactivate` |
| GET, POST | `/api/admin/teachers` |
| GET, PUT | `/api/admin/teachers/{teacher}` |
| PATCH | `/api/admin/teachers/{teacher}/activate` |
| PATCH | `/api/admin/teachers/{teacher}/deactivate` |
| PATCH | `/api/admin/users/{user}/role` |

Class assignment endpoints validate account role, active status, school and academic year on the server. Deactivation revokes the account's Sanctum tokens and database-backed website sessions in the same transaction; if atomic session invalidation is unavailable, the change fails closed.

## Compatibility notes

- Successful endpoints that previously returned a JSON object keep their existing keys; the normalizer adds `data` if it was absent. Existing list `data` values remain lists and are not wrapped a second time.
- Login/profile aliases are intentionally retained until both website and Android consumers have migrated and compatibility can be retired separately.
- Admin dashboard counts are global because the product decision defines one global administrator. Teacher and student data are scoped to the authenticated user's school and identity.
- No endpoint trusts `user_id` from the request to choose student data.

## Teacher evaluations (Phase 7 Batch 2)

All evaluation API routes require an authenticated, active teacher. Reads are scoped to the teacher's active assignments for the current academic year and school. The creator may mutate their own draft and control its publication/archive lifecycle; assigned collaborators may read but cannot mutate another teacher's evaluation. Errors use the existing `{ message, data, errors? }` response convention.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/teacher/evaluations` | Paginated list; optional `class_id`, `class_subject_id`, `status`, `search`, `page`, `per_page`; includes only authorized mappings. |
| GET | `/api/teacher/evaluations/{evaluation}/submissions` | Paginated submitted attempts for an active authorized Teacher; optional `grading_status=pending|complete`, `publication_status=published|unpublished`, `search`, `page`, `per_page`; includes per-evaluation grading/publication counts. |
| GET | `/api/teacher/evaluations/{evaluation}/submissions/{attempt}` | Read one submitted attempt and its responses, objective outcomes, per-question maximum, and grading metadata within the Teacher's active class-subject assignment. Correct-option flags are Teacher-only. |
| PATCH | `/api/teacher/evaluations/{evaluation}/submissions/{attempt}/answers/{question}` | Grade one short-answer response. Body: `points` decimal string (0 through maximum, up to two decimals), optional `feedback` (max 5000 chars). Objective scores cannot be overridden; published submissions are immutable. |
| POST | `/api/teacher/evaluations/{evaluation}/submissions/{attempt}/initialize-objective-grades` | Idempotently initialize missing objective scores for one specifically requested historical submission; never bulk-runs. Requires active assignment and unpublished result. |
| POST | `/api/teacher/evaluations/{evaluation}/submissions/{attempt}/publish` | Creator-only publication of one fully graded submission. Body: `{"confirmed":true}`. Repeated publication returns the existing timestamp. |
| POST | `/api/teacher/evaluations/{evaluation}/results/publish` | Creator-only atomic bulk publication. Body: `{"confirmed":true,"attempt_ids":[...]}`. All selected attempts must be submitted and fully graded; otherwise the request fails without publishing any. |
| POST | `/api/teacher/evaluations` | Create a draft on an authorized `class_subject_id`; optional `title`, `instructions`, and `opens_at`/`closes_at` in WIB `Y-m-d\TH:i`. |
| GET | `/api/teacher/evaluations/{evaluation}` | Read an evaluation within current assignment scope. |
| PATCH | `/api/teacher/evaluations/{evaluation}` | Update own draft fields and schedule. |
| POST | `/api/teacher/evaluations/{evaluation}/publish` | Validate and publish own draft. |
| POST | `/api/teacher/evaluations/{evaluation}/archive` | Archive an authorized evaluation outside its active participation window. |
| POST | `/api/teacher/evaluations/{evaluation}/questions` | Add an objective or short-answer draft question. |
| PATCH | `/api/teacher/evaluations/{evaluation}/questions/reorder` | Reorder all active questions by their IDs. |
| PATCH, DELETE | `/api/teacher/evaluations/{evaluation}/questions/{question}` | Update or deactivate a question in an owned draft. |
| POST | `/api/teacher/evaluations/{evaluation}/questions/{question}/attachments` | Add a private JPEG/PNG image with required alternative text. |
| PATCH, DELETE, GET | `/api/teacher/evaluations/{evaluation}/questions/{question}/attachments/{attachment}` | Update alt text, deactivate, or fetch an authorized private image. |

Schedule input is interpreted in `Asia/Jakarta`, persisted in UTC, and serialized as ISO-8601 UTC timestamps. The opening boundary is inclusive and closing boundary exclusive; server time controls availability. Publication validates title, schedule, question prompts and positive fixed-precision points, objective answer keys, and image alt text. Published assessment content and schedules are immutable. The list response's `data` contains `items`, `pagination`, `filters`, and authorized `mappings`; detail responses contain evaluation, questions, options, and attachments. Internal storage paths are never serialized.

Admin evaluation mutation remains outside the current scope. Teacher grading and result-publication routes are documented above; Website grading routes are session-protected and reuse the same server-side authorization rules.

Submission grading filters compare completed scores against the evaluation's current question count, so historical submitted attempts with missing answer rows remain pending rather than appearing complete. Historical objective initialization is an explicit single-submission action; it creates missing objective answer rows as zero when no option was selected. Missing short-answer rows stay pending until the Teacher records a manual grade. Grading transactions lock evaluation, attempt, question, and answer in that order; bulk publication locks selected attempts in ascending ID order.

## Student evaluations (Phase 7 Batch 3)

These endpoints require `auth:sanctum`, an active account, and the `student` role. The authenticated student is always taken from the server session or bearer token; clients cannot select a `user_id`. Evaluation access is limited to published or archived evaluations mapped to the student's active class for the school's explicit current academic year. Drafts, other classes, other schools, inactive mappings, and inactive subjects are excluded. A current-class configuration conflict returns HTTP 409 using the standard API envelope; unauthorized or unknown evaluation details return 404 to avoid disclosing resource existence.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/student/evaluations` | Paginated list for the authenticated student's active class, plus archived evaluations with the student's own submitted attempt for historical result access. Optional `status`, `page`, and `per_page` (1–50). |
| GET | `/api/student/evaluations/{evaluation}` | Authorized evaluation overview and schedule; does not return question answer keys. |
| GET | `/api/student/evaluations/{evaluation}/attempt` | Return the authenticated student's existing attempt or `null`. |
| POST | `/api/student/evaluations/{evaluation}/attempt` | Start once or resume the cross-platform attempt while the published evaluation is open. |
| PUT | `/api/student/evaluations/{evaluation}/attempts/{attempt}/answers/{question}` | Upsert one answer; accepts `selected_option_id` or `answer_text`, validated against the question type and option ownership. |
| POST | `/api/student/evaluations/{evaluation}/attempts/{attempt}/submit` | Validate required responses, freeze objective scores server-side, leave short answers pending manual grading, and submit idempotently. Submission never publishes results. |
| GET | `/api/student/evaluations/{evaluation}/result` | Return `{available:false,status}` until the authenticated student's own submitted result has been published; afterward return an allowlisted result with earned/maximum points, percentage, timestamps, feedback, and per-question scores. |
| GET | `/api/student/evaluations/{evaluation}/questions/{question}/attachments/{attachment}` | Stream an authorized private question image; no storage path is returned. |

Success responses use `{ message, data }`. List `data` contains `items`, `pagination`, and `filters`. A start/resume response has `data.attempt`; its questions include prompt, options without `is_correct`, the student's own answer, and authorized private image URLs. Answer upsert returns question ID, the student's answer fields, `saved_at`, and derived attempt status. Submit returns attempt ID, status, start/submission timestamps, and evaluation metadata only; it never returns scores. Student result responses are explicitly allowlisted and omit option identifiers, correctness flags, answer keys, and unpublished scores. Teacher grading responses may contain objective correctness data only inside the authorized Teacher role.

Statuses are derived from server schedule and attempt state: `upcoming`, `available`, `in_progress`, `submitted`, `closed`, `expired` (an in-progress attempt after its close time), and `archived`. Opening time is inclusive and closing time is exclusive, evaluated in UTC from persisted timestamps. Answer writes lock the evaluation and the student's own attempt in a transaction; unique constraints remain the final duplicate guard. On first successful submit, multiple-choice and true/false scores are frozen from the immutable correct option at the question maximum (or zero); short-answer scores remain null for manual grading. Repeated submit does not score twice. Manual points use exact hundredths, may be partial, and cannot change after publication. Publication is creator-only, explicit, and atomic for selected attempts; each selected submission must already be fully graded. Existing columns `points_awarded`, `teacher_feedback`, `graded_by`, `graded_at`, and `results_published_at` support this behavior, so Batch 4 introduces no schema migration. Website and Flutter read the same result endpoint.
