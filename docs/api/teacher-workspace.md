# Teacher Workspace API usage

This note documents the existing API surface reused by the Android Teacher workspace. Routes remain protected by `auth:sanctum`, active-account middleware, and `role:teacher`; resource policies/services continue to enforce school, active assignment, ownership, collaborator, and lifecycle restrictions.

| Workflow | Existing endpoints used |
|---|---|
| Overview and academic scope | `GET /api/teacher/dashboard`, `GET /api/teacher/classes`, `GET /api/teacher/material-mappings` |
| Materials and Studio | `GET/POST /api/teacher/materials`, `GET/PATCH /api/teacher/materials/{material}`, publish/archive, attachment add/remove, extraction, simplification save/approve, accessibility check |
| Evaluations | `GET/POST /api/teacher/evaluations`, `GET/PATCH /api/teacher/evaluations/{evaluation}`, publish/archive |
| Questions | `POST /questions`, `PATCH /questions/{question}`, `DELETE /questions/{question}`, reorder, and private image attachment endpoints under the evaluation |
| Submissions and grading | `GET /submissions`, `GET /submissions/{attempt}`, grade answer, initialize objective grades, publish one or selected results |
| Engagement and account | `GET /student-progress`, `GET /notifications`, `POST /notifications/read`, `GET /profile`, `PATCH /profile/password` |

Material list supports existing optional `class_id`, `class_subject_id`, `status`, and `per_page` filters. Evaluation list supports existing `class_id`, `class_subject_id`, `status`, `search`, `per_page`, and `page` filters. Android currently sends class/status filters where relevant and does not invent unsupported material search.

Evaluation search and pagination are server-side: `search` matches the title, `page` selects the requested page, and `per_page` is bounded by the existing API validator. The Teacher password endpoint checks `current_password` against the authenticated API user hash, so a Bearer-token request does not depend on an active Website session.

The response envelope and validation rules are unchanged. HTTP 401 ends the local app session using the existing session owner; HTTP 403 and other failures are surfaced to the user without treating authorization denial as an expired login.

Private material/question files are sent as multipart uploads to authenticated endpoints. No storage path or public URL is used by this workspace.
