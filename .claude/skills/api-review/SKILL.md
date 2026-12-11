---
name: api-review
description: Lists what to check when reviewing a backend change in this repo (local edits, staged changes, a diff, a branch or a PR). Use with the global `review-changes` skill when asked to review changes or judge whether a change is safe to merge: this skill adds the repo's high-risk areas, `review-changes` gives the steps and the report. Not for frontend changes (the frontend's `feature-review`).
---

# API Review

Review the changed files first. Read further only as far as the affected boundaries need. Skip style that Pint already enforces.

## Workflow

1. Confirm the intended behavior (ticket, commit message or the user's ask).
2. Run `composer lint:check`, `composer analyse` and `php artisan test --compact`, and note the results.
3. Check the repo's high-risk areas:
   - A changed response field, status code or message code that the frontend reads. Grep `MovieBrowser3_frontend/src` for each one.
   - A flow listed in `docs/HOW_IT_WORKS.md` whose guarantee changed, without an update to that page.
   - A new migration that can't roll back, or that loses data on rollback.
   - A new `env()` key missing from `.env.example`, or from `deploy/.env.production` when production should set it.
   - A write route outside the `['auth:sanctum', 'admin']` group in `routes/api.php`, or a controller method without the policy check its siblings have.
   - Work that moves or deletes video files without a test that uses the test video folder.
4. Check what the rules don't cover, each found in a past review:
   - **Untyped outside answers**: a private method that returns an outside answer as an array, which its caller maps to a DTO at once. It returns the DTO. #108's `CinemetaService::getMeta` did this.
   - **Loose reads**: `data_get`, `is_numeric`, `isset` chains or `Arr::get` on data whose shape is known. Read the DTO's typed properties.
   - **Option bags**: an options array as a parameter. Use named parameters or a DTO.
5. Report findings, most severe first, each with a concrete scenario, file reference and fix. Without `review-changes`, use the same order and say what could not be checked.

## Done when

- Every finding has a scenario and a file reference, or the report says plainly that nothing was found and what wasn't checked.
