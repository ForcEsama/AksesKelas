# Student AI Learning

## Rekomendasi belajar

`GET /api/student/recommendations` uses the authenticated student's validated active class and current academic year through `StudentMyClassData`. The query includes only active class-subject mappings and published materials from the same school. An optional `subject_id` only narrows that set. Materials are assigned to the first matching category in this order: continue learning, bookmarked, teacher-approved simplified version, review completed material, recently published (published in the last 30 days), and recommended. An ID is emitted once, with a reason based on the progress, bookmark, publication, or approved revision record that caused the match. This is deterministic application logic, not AI-generated prediction.

The endpoint returns `subjects` and `sections` (`continue_learning`, `recommended`, `recently_published`, `review`, `simplified`, and `bookmarked`). Empty sections are arrays. Each material item contains its ID, title, subject, format, publication timestamp, completion state, simplified availability, category, and reason. Website and Android use this endpoint for dashboard previews and the full recommendation page.

No recommendations are persisted. There is no confidence score or sensitive-profile classification. The student can still open any material authorized by the existing material policy.

## Approved simplified content

Student detail continues to receive only a teacher-approved revision whose source hash matches the current material body and whose material is published and authorized. Recommendation availability uses the same current-source hash check. Unapproved, rejected, stale, or missing revisions are never described as available.

## AI explanations and privacy

`POST /api/student/materials/{material}/explain` accepts `selected_text` (1–500 characters), `mode` (`term` or `passage`), and `external_processing_approved` (`true`). The server rechecks the existing material view policy and confirms the exact selected text occurs in the original body or a current teacher-approved simplified version. The allowlist must contain the SHA-256 of the exact representation selected (original or simplified), so approval of one does not authorize sending the other. Only then may it build a prompt with the selected text, subject name, and a bounded nearby excerpt. It sends no account, student profile, progress, accessibility, or evaluation data.

External student processing is denied by default. In addition to a student's explicit per-request consent, the exact current source revision hash must be allowlisted by the owner in the server environment:

- `INCLUSIVE_STUDIO_AI_ENABLED`
- `INCLUSIVE_STUDIO_AI_ENDPOINT`
- `INCLUSIVE_STUDIO_AI_API_KEY`
- `INCLUSIVE_STUDIO_AI_MODEL`
- `INCLUSIVE_STUDIO_AI_TIMEOUT`
- `INCLUSIVE_STUDIO_AI_MAX_CHARACTERS`
- `INCLUSIVE_STUDIO_AI_RPM`
- `INCLUSIVE_STUDIO_AI_APPROVED_REVISION_HASHES` (comma-separated SHA-256 hashes; empty by default)

The final key is separate from the Edge TTS material allowlist and from the Teacher's one-request simplification consent. Do not populate it automatically and do not use a material ID-wide approval. A changed source body or simplified representation has a new hash and therefore needs separate owner approval. The student must affirm consent for each selected passage; selecting text alone never sends a request.

Provider credentials remain server-side. The shared `AiProviderClient` normalizes upstream failures and never returns raw provider bodies. Explanation responses are plain text and clients insert them as text, not HTML. Per-student rate limiting, endpoint throttling, same-revision response caching, and cache locking reduce repeated calls. AI responses are labeled and include a notice that they may be wrong. AI may not answer evaluation questions or disclose answer keys.

`GET /api/student/ai-learning/availability` reports provider state without exposing endpoint or credential values. Deterministic recommendations remain available when the provider is disabled. When there is no provider configuration or an approved revision hash, explanation generation is unavailable; ordinary material reading and Local TTS continue to work.

## Runtime status

Automated behavior is covered by the targeted tests recorded in `SESSION_HANDOFF.md`. External provider generation and audible/browser/device acceptance require separately approved revision hashes and an available, owner-approved provider configuration. No existing material is sent during tests or page load.
