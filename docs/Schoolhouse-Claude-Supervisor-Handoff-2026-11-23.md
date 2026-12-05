# Schoolhouse development status for Claude

**Snapshot dated 23 November 2026.** Claude supervises scope, implementation order, and PR review. Tahir approves product decisions and changes outside the approved brief. The builder implements one approved task at a time and reports the diff, verification, and unresolved issues.

## Repository and release status

| Item | Verified status |
| --- | --- |
| GitHub default branch | `main` at `31d406257` when checked. |
| R0 manager pack | [PR #2](https://github.com/sherbathian/school-scui/pull/2) and [PR #3](https://github.com/sherbathian/school-scui/pull/3) are both merged. R0 is complete. |
| PR verification | GitHub reported success for PHP on SQLite, PHP on MySQL, and the frontend build on both PR heads. Checks on the latest merge commit were not queried. |
| Local checkout | `r0/manager-pack-clean` at `63cb3ed`, with four modified application/test files listed below. The local checkout has not been switched to the merged `main`. |
| Repository hygiene | R0b was held pending the R0 merge. Its brief authorizes removing only the root `schoolhouse-pack-update-2.zip` and adding `*.zip` to `.gitignore`. PR #2 also brought in duplicate documentation, additional archives, and extracted demo CSVs. Report those separately for review. |

Start from [the current work order](ORDER.md), [the reporting spec](specs/spec-dashboards-reports.md), [recorded decisions](DECISIONS.md), and [the progress tracker](PROGRESS.md). The older T-series is useful for locating legacy requirements and evidence. The manager pack calls for reissuing remaining older work as focused briefs against current code.

## Published application baseline

| Area | Current capability | Review boundary |
| --- | --- | --- |
| Public TaleemFinder | Search and category, city, and area directories. Institution profiles, logos when present, saved listings, comparison, enquiries, admissions and community content. | Public visibility requires an active, verified, published listing. Management entitlements cannot control the free public listing. |
| Platform administration | Listings, claims, locations, directory taxonomy, media, programmes, courses, organisation and subscription records, roles, and permission management. Relationship tables show module, plan, subscription, and organisation names. | Keep platform actions behind Super Admin access. |
| Schoolhouse workspaces | Shared admin sign-in and role-based dashboards for Super Admin, Branch Admin, Teacher, Accountant, and Student. Branch memberships and organisation roles scope access. Student summaries use an explicit same-branch student-record link. | Existing dashboards and cards are the baseline. R1 adds a widget layer beside them. |
| Branch Operations | Academics, students, guardians, enrollments, attendance, admissions, staff, fee setup, and expenses. Student transfers and student fee discounts have platform workflows. | Branch module switches, dependencies, and authorisation continue to apply to direct requests. |
| CSV workflows | Import templates, preview and row-level errors, and CSV, Excel, JSON, and print/PDF export across supported modules. Historical finance supports configured academic years. | Finance remains a separate consolidation project. Keep existing workflows compatible. |
| Claims and organisation access | Manual claim submission and transactional Super Admin review. An approved claimant gets organisation-owner access. Verified institutes receive an organisation record. | OTP delivery and confirmation, expiry, and pending-claim behaviour still need a focused brief. |
| Entitlements | Plans, subscription grants, branch overrides, dependencies, and grace behaviour through `BranchModules`. | Organisation-wide usage quotas and enforcement remain open. |
| CMS and services | School page, theme, site settings, subscription invoice and payment administration, plus a local IFS website preview. | Live website rollout and end-to-end subscription purchase and collection need separate acceptance. |

## Local changes awaiting release

| Local change | Files | Evidence and next review |
| --- | --- | --- |
| User accounts branch membership controls | `backend/resources/js/pages/Admin/Access.jsx`, `backend/routes/web.php` | Shows branch names and status. Users can open their memberships and assign an available branch with a branch role, or remove an existing membership. Reuses the authorised membership APIs and keeps Super Admin memberships protected. The frontend build and 11 focused access and school-management tests passed. |
| Student profile monthly charge regression | `backend/app/Models/StudentFeeCharge.php`, `backend/tests/Feature/FeeStructureTest.php` | The profile returned HTTP 500 when fee history loaded a monthly charge because `schoolSession` was missing. A regression test reproduced the error before the fix. The relation now uses the existing session foreign key, and the profile returns the academic year. Twelve focused fee-structure and enrollment tests passed. |

Both changes were still uncommitted at this snapshot. Preserve them before switching branches and review them independently of R1. No migration is required for either change. No new test or build run was performed for this handoff. The previously published application baseline passed 119 local tests and the frontend build.

## Local IFS pilot

IFS is branch ID 1 in Herd MySQL. Its cancelled subscription is preserved. A separate local trial provides all eight Branch Operations modules through **20 December 2026**. The shared Silver plan was preserved. These entitlements and imported records are local data and need their own setup in other environments.

The synthetic IFS pack contains 28 CSVs, including 12 students, eight guardian households, and five staff records. The 2026–2027 sample covers academics, enrollments, attendance, admissions, fees, payments, and expenses. Fee masters, leave balances, and student fee discounts need numeric IFS IDs. Some imports were observed locally. A complete replay has not been verified. [IFS demo pack](../outputs/ifs-branch-operations-demo.zip)

## Recommended sequence for Claude

1. **Resolve the release baseline.** Preserve the two local fixes and decide whether to release them before R1 through separate PRs. Run the relevant checks on the exact commits proposed for merge.
2. **Complete the approved R0b cleanup in isolation.** Branch from merged main. Remove the one approved archive and list tracked files under `outputs/`. Review the extra tracked references from PR #2 separately.
3. **Start R1 from refreshed main.** The R0 merge prerequisite is satisfied. R1 is unimplemented. Add the server-driven widget registry and layouts alongside current cards. First widgets cover listing status, claims queue, attendance today, class strength, and a student's own monthly attendance. Require tests for direct requests, branch isolation, disabled modules, unknown keys, and student data boundaries. [R1 brief](tasks/R1-dashboard-framework.md)
4. **Follow with R2 and R3.** Extend the non-finance widgets once R1 is accepted. Deliver the report centre, exports, and multi-branch reporting behind the paid `reports` entitlement. [R2 brief](tasks/R2-non-finance-widgets.md), [R3 brief](tasks/R3-report-centre-v1.md)
5. **Reissue remaining briefs against the code.** Priorities are organisation plan limits, claim verification, sensitive-action audits, and verification of branch-scoped schema constraints. Keep billing consolidation separate and get approval for the migration and reconciliation plan.

## Decisions to carry into review

- One school row per branch. Organisation membership grants only the scope allowed by its role.
- The basic dashboard is included in every plan. Reports, report exports, and multi-branch overview are paid under the `reports` slug.
- Finance widgets and finance reports wait for billing consolidation. User control over widget arrangement and visibility is deferred.
- Confirm starter-plan limits, OTP channel, grace policy, pricing, and production deployment details when their implementation briefs need those decisions.
