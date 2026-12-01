# R37-A · Printable v4 challans

Status: Proposed, awaiting Tahir. Depends on R31, R32 and challan policy approval. Frontend build: yes. Estimated implementation: 250–420 changed lines.

## Goal
Provide an authorized printable challan for approved v4 charges.

## Approved policy
Use v4 charges, posted receipts and the branch journal. Preserve existing branch, finance and module checks. Legacy cents billing is frozen.
**Proposed, awaiting Tahir:** Confirm charge selection, due-date and outstanding presentation, reference and required print fields. Start with a computed print view if formal issuance is deferred.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Models/StudentFeeCharge.php`, `backend/app/Http/Controllers/Api/FeeMasterController.php`, `backend/app/Services/PostFamilyReceipt.php`, `backend/routes/admin.php`, `backend/resources/js/pages/Admin/branch/FeeSetup.jsx`.

## Touch

`backend/routes/admin.php`, `backend/app/Http/Controllers/V4ChallanController.php`, `backend/resources/views/admin/v4-challan.blade.php`, `backend/resources/js/pages/Admin/branch/FeeSetup.jsx`, `backend/tests/Feature/V4ChallanTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add a named GET and branch-scoped Blade print view. Use net charge and approved allocation balance where displayed. Link from the existing fee assignment view. Durable issuance needs its own approved scope.

## Tests first and acceptance
Prove correct student, charge, amounts and dates, escaping, no side effects on repeat print, denial for foreign charge and disabled module.

## Out of scope
Bank integration, persisted issuance, serials and bulk batch printing. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
