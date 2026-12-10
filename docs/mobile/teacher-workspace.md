# Teacher Workspace — Android

The authenticated `teacher` role opens `TeacherWorkspacePage`. The Student and Administrator role branches remain in `main.dart` and are not routed through this shell.

## Navigation

- Bottom navigation: Ringkasan, Kelas Saya, Materi, Evaluasi.
- Lainnya sheet: Mata Pelajaran, Inclusive Content Studio, Perkembangan Siswa, Notifikasi, Profil Saya, Keluar.
- Class detail links to its scoped subject mappings, class-filtered material list, evaluations, and progress.
- Subject detail links to the related class material list and subject-filtered evaluations.

## Existing API reuse

All requests use the authenticated Sanctum bearer token already owned by the app session. `TeacherWorkspaceApi` centralizes JSON requests and distinguishes HTTP 401 session expiration from authorization and other API errors. Server policy remains authoritative for role, school, class assignment, creator, and collaborator checks.

The shell consumes `/teacher/dashboard`, `/teacher/classes`, `/teacher/material-mappings`, `/teacher/student-progress`, `/teacher/notifications`, `/teacher/profile`, `/teacher/evaluations`, and the existing material/evaluation actions. No migration or backend contract change is part of this implementation.

## Material and Studio behavior

Teacher Studio keeps its existing draft text, extraction, review, AI approval, accessibility-check, and publication flow. The material list accepts optional class and status filters, opens detail using the authorized detail API, supports draft title/description/text editing and existing publish/archive actions, and manages attachment deactivation. For draft PDF/image/video materials, Android's existing native document channel presents a MIME-filtered picker and uploads to the authorized private attachment endpoint. The server performs final file validation.

## Evaluation behavior

The mobile workspace supports server-side title search and pagination, status-filtered list, create/edit draft metadata and schedule, question creation/editing for multiple choice/true-false/short answer, draft question reorder/removal, private PNG/JPEG question image upload with required alternative text, alt-text correction and image removal, publication/archive, submission list/detail, objective-grade initialization, short-answer points and feedback, individual result publication, and explicitly confirmed bulk publication of selected attempts.

Schedule input uses local device date/time and sends the existing `Y-m-dTH:i` API format. Draft question actions use the existing question update, reorder, and private attachment routes. Published evaluation question controls are hidden in the app, with server policy remaining authoritative. The Website remains the fallback for evaluation editing features not exposed in the mobile form.

## Current limitations

- Question type is fixed after creation in the mobile edit form to avoid silently discarding answer options or keys; use the Website workflow when a draft question needs a type change.
- Material title search is not implemented because the current API list contract has no search parameter.
- Android material attachment upload is offered for draft PDF, image, and video material types. Server validation and private storage remain authoritative.
- No authenticated browser/emulator runtime acceptance was performed in this implementation checkpoint.
