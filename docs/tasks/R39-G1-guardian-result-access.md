# R39-G1 · Verified guardian access for results

Status: Approved by Tahir. Merged in PR #103. Depends on R39-E and guardian identity approval. Frontend build: no. Estimated implementation: 300–470 changed lines.

## Goal
Establish verified account-to-guardian access for the approved branch and student.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve identity verification, consent, authorised linking and revocation roles, and use of the existing account system. If new authentication is required, stop and request a separate brief.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Models/Guardian.php`, `backend/app/Models/User.php`, `backend/app/Http/Controllers/Api/GuardianController.php`, `backend/routes/api.php`, `backend/tests/Feature/SchoolAccessSchemaTest.php`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/GuardianResultAccessController.php`, `backend/database/migrations/<dated>_create_verified_guardian_account_links.php`, `backend/app/Services/GuardianResultAccess.php`, `backend/tests/Feature/GuardianResultAccessTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Implement only the approved verified branch-scoped access link and its revoke operation. Reuse existing authentication and reject unverified or foreign links.

## Tests first and acceptance
Prove verified link and revocation, deny foreign guardian and student links, reject unauthorised actors and duplicate requests, and check direct endpoint access.

## Out of scope
Result presentation, new sign-in mechanisms and notifications. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
