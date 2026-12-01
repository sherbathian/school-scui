# R37-B · Printable posted receipts

Status: Proposed, awaiting Tahir. Depends on R31 and receipt print policy approval. Frontend build: yes. Estimated implementation: 250–400 changed lines.

## Goal
Print an existing v4 receipt and its allocation and reversal state.

## Approved policy
Use v4 charges, posted receipts and the branch journal. Preserve existing branch, finance and module checks. Legacy cents billing is frozen.
**Proposed, awaiting Tahir:** Confirm who may print and which payment references, branch identifiers and reversal details are visible.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/Api/PostedFamilyReceiptController.php`, `backend/app/Services/PostFamilyReceipt.php`, `backend/app/Services/ReverseFamilyReceipt.php`, `backend/resources/js/pages/Admin/branch/FinancePilot.jsx`, `backend/routes/admin.php`.

## Touch

`backend/routes/admin.php`, `backend/app/Http/Controllers/V4ReceiptPrintController.php`, `backend/resources/views/admin/v4-receipt.blade.php`, `backend/resources/js/pages/Admin/branch/FinancePilot.jsx`, `backend/tests/Feature/V4ReceiptPrintTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add a read-only scoped print route and a link from the existing receipt workflow. Show approved allocation amounts and distinguish original and reversed documents.

## Tests first and acceptance
Check stored allocation and amount, reversal state, repeat print without writes, and denial for foreign, unauthenticated or ungranted users.

## Out of scope
New receipt posting paths, partial reversals and payment collection. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
