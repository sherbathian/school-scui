# R37-A · Printable v4 challans

Status: Approved by Tahir on 2 Dec 2026. Merged in PRs #75 and #86. Depends on R31 and R32. Frontend build: yes. Estimated implementation: 250–420 changed lines.

## Goal
Provide an authorized printable challan for approved v4 charges.

## Approved policy
- Compute the challan from existing v4 charges for one student, branch and billing month. Exclude void and cancelled charges. Previous dues, stored challans, serials, and new permissions are out of scope.
- Print school and branch, student and admission number, class and section, guardian, computed reference, print date, fee type, gross, discount, net and total net, with a signature and stamp area. Use the stored due date when present.
- Use branch code and admission number followed by the billing month as YYYYMM. Use student ID and month if either component is missing.
- Show paid and remaining only where BranchFinanceAvailability enables v4 finance. Use effective posted allocations and exclude reversed receipts. Show configured branch currency where available, otherwise PKR.
- Require active access, the Fees module and fees.view. Exclude student accounts. Pilot with IFS first. No bulk print, two-copy layout, or bank and payment references.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Models/StudentFeeCharge.php`, `backend/app/Http/Controllers/Api/FeeMasterController.php`, `backend/app/Services/PostFamilyReceipt.php`, `backend/routes/admin.php`, `backend/resources/js/pages/Admin/branch/FeeSetup.jsx`.

## Touch

`backend/routes/admin.php`, `backend/app/Http/Controllers/V4ChallanController.php`, `backend/resources/views/admin/v4-challan.blade.php`, `backend/resources/js/pages/Admin/branch/FeeSetup.jsx`, `backend/tests/Feature/V4ChallanTest.php`. This brief is also approved for editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add a named GET and branch-scoped Blade print view. Use net charge and approved allocation balance where displayed. Link from the existing fee assignment view. Durable issuance needs its own approved scope.

## Tests first and acceptance
Prove correct student, charge, amounts and dates, escaping, no side effects on repeat print, denial for foreign charge and disabled module.

## Out of scope
Bank integration, persisted issuance, serials and bulk batch printing. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
