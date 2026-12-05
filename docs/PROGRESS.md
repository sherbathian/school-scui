# Schoolhouse progress and Claude handoff

**Snapshot: 20 November 2026.** This section reflects the local checkout. The historical milestone notes below record earlier checks and decisions at the time they were written.

## How to use this handoff

Schoolhouse combines the TaleemFinder public education directory with a role-based school management workspace. Laravel and MySQL back the application. The admin uses Inertia, React 19, Tailwind CSS, and shadcn/ui. The public directory uses Blade and shared CSS.

Tahir approved updating this Markdown handoff. Ask for his approval before changing application code, schema, project configuration, dependencies, other documents, or GitHub state. Treat the instructions and defaults in [the manager pack](files.zip) as proposed workflow and task briefs. Reconcile them with [recorded decisions](DECISIONS.md) and current code before issuing a build brief.

## Repository and verification status

- The previous published baseline is GitHub main commit `c6ebc42` (*Complete role dashboards, CSV workflows and public directory polish*). This increment contains the follow-up platform and Branch Operations fixes documented below.
- The [CI workflow](../.github/workflows/ci.yml) runs PHPUnit on SQLite and MySQL 8.4 and builds the frontend. This increment passed **119 tests and 1,396 assertions locally**, and the production frontend build succeeded. Hosted CI results for this increment still need confirmation.
- The student-account linkage migration was previously applied to local Herd MySQL. See [schema gaps](SCHEMA-GAP-v4.md) and [the MySQL audit](Schoolhouse-MySQL-Schema-Audit.md) for earlier database evidence. This increment adds no migration.
- The manager-pack ZIP and extracted reference folder remain local. Treat them as planning inputs if Tahir shares them separately.

## R10 · TaleemFinder and Schoolhouse production entry points

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r10/two-host-routing` | Public directory login and listing dashboard on `taleemfinder.pk`. Schoolhouse login and dashboard on `admin.taleemfinder.pk`. | Application change ready for review. Hosting laptop deployment and public DNS cutover pending. |

## R11 · Prefix-free Schoolhouse pages

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r11/prefix-free-admin` | Schoolhouse browser pages use prefix-free paths on the admin hostname. Legacy bookmarks redirect with query parameters. | Ready for review. Ubuntu deployment requires rebuilding the frontend assets. |

## R12 · School page content editor

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r12/school-page-editor` | Staff can add, edit, reorder, and remove headings, paragraphs, and bullet lists in the School pages form. | Ready for review. Hosting deployment requires rebuilding the frontend assets. |

## R13 · School Owner website access

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r13/owner-school-websites` | School Pages and School Setting sit under School Management. Active organisation owners manage their enabled branches’ pages and settings. | Ready for review. Deploy and rebuild the frontend before production acceptance. |

## R14 · Rich-text School Pages

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r14/tiptap-school-pages` | Tiptap editor provides rich text, legacy content compatibility, and an unsaved preview with the branch’s site settings. | Ready for review. Install frontend dependencies and rebuild on deployment. |

## Latest increment · Platform administration and IFS Branch Operations

| Area | Shipped behaviour |
| --- | --- |
| Platform relationship lists | Module dependencies shows module and prerequisite names. Plan modules shows plan and module names. School subscriptions shows organisation, plan, and status. Subscription modules shows subscription, module, and grant source. Labels use the existing options API. |
| Branch Operations layout | Each selected operation has its own page heading. Tables use smaller text and tighter rows. Guardian IDs stay on one line. Shared CSV toolbars now identify the dataset, including the separate Students and Enrollments imports. |
| Student roster and enrollment | Fixed roster column alignment and added a Student list caption. Grade, Section, and the academic year have dedicated space in the inline form. Save requires both Grade and Section. After saving, the roster refreshes in place and retains search and pagination. |
| Expenses | Expense heads combines search, add, CSV and the table in one card. Add expenses opens a blank entry form directly and hides the Branch modules shortcut. Saving clears the form. Expenses list owns filtering, CSV, edit and delete. |

### Local IFS demo

- IFS is branch ID 1 in the local environment. The prior subscription was cancelled. A separate local trial enables all eight Branch Operations modules through 20 December 2026. The cancelled record and shared Silver plan were preserved. This is local database state and is not provisioned by the GitHub commit.
- The [IFS demo CSV pack](../outputs/ifs-branch-operations-demo.zip) contains 28 synthetic CSVs and an import-order guide. It uses academic year 2026–2027. The pack includes 12 students, eight guardian households and five staff records. Fee masters, staff leave balances and student fee discounts require IFS-specific numeric IDs.
- Local screenshots confirmed sample grades, guardians, students and expenses in IFS. The complete pack was not replayed end to end during this increment.

## What exists now

| Area | Implementation and boundaries |
| --- | --- |
| Public TaleemFinder | Homepage, category and locality directories, search and filters, institution profiles, shortlist and comparison, registration and sign-in, admissions enquiries, events, guides, books, courses and study resources. Public visibility requires an active, verified, published listing. The homepage uses published campus data and displays available school logos with initials as fallback. |
| Platform administration | Listings, Cities and Areas, directory taxonomies and assignments, media, programmes and courses, claims, user and permission management, subscription records, community records and school-site settings. Laravel infrastructure tables are application-managed. |
| Role-based Schoolhouse | Super Admin, Branch Admin, Teacher, Accountant, and Student use the shared admin sign-in. Branch roles operate within authorised branches. Dashboard summaries cover role-relevant activity and student summaries use an explicit same-branch admission-record link. Branch Roles shows assigned users' names, sign-in emails and access status within the permitted scope. |
| Branch operations | Academics, students, guardians, admissions, attendance, staff, fees and expenses use the existing branch endpoints. Student transfers and student fee discounts have platform workflows within Branch Operations. A populated local demo campus exists for validation. |
| CSV tools | Existing branch tools were reused and extended to standalone enrollments, listings, locations, catalogues, courses, programmes and student discounts. Tools provide templates, preview and row-level import errors, with CSV, Excel, JSON and print/PDF export. Attendance imports use one loaded class/year/date. Enrollment imports use the current year. Historical finance imports use configured years, existing student enrollments, and duplicate receipt-reference checks. |
| Organisation and claims | One `schools` record represents a branch and its public listing. Verification provisions an organisation. Super Admin claim approval is transactional and grants organisation-owner access across its branches. Current claim verification is manual. |
| Entitlements | Plans, grants, dependencies, branch overrides, and subscription grace behaviour are implemented through `BranchModules` and middleware. Platform admins control branch switches. The free listing is independent of management switches. Plan and subscription limit records exist. |
| Websites and billing | Admin records exist for site pages, themes, settings, subscription invoices and payments. A local IFS site preview exists. Live website rollout and subscription purchase/collection flows need separate confirmation. School fees still use legacy billing components alongside v4 fee setup. |

## Manager pack task reconciliation

| Task | Working-tree status | Remaining acceptance work |
| --- | --- | --- |
| T00 Baseline | CI configuration and historical test evidence exist | Agree which local changes form the baseline, then verify current SQLite, MySQL and frontend results on that exact revision. |
| T01 Schema-gap command | Open | Reuse the existing audit and the pack's schema JSON. Confirm that the JSON matches the canonical workbook and intended schema exceptions before automating the comparison. |
| T02 Admin shell and sign-in | Implemented in substance | Check pack-specific UI acceptance items individually, including theme switching, field feedback and shell details. Preserve existing role entry points. |
| T03 Listings pages | Implemented in substance | Index, create, edit and details screens exist. Verify against the pack's UI contract before proposing structural changes. |
| T04 Cities and Areas | Implemented in substance | Separate CRUD screens and CSV tools exist. Check remaining UI acceptance details. |
| T05 Organisations and branches | Implemented in substance | Verify owner access across new branches and the remaining database-level relationship guarantees. |
| T06 Entitlement data | Implemented in substance | Tables and admin workflows exist. Confirm starter bundle and limits before treating pack defaults as product policy. |
| T07 Module access | Implemented in substance | Extend or verify `BranchModules` against pack edge cases using focused contract tests. |
| T08 Route enforcement | Implemented in substance | Audit route coverage, direct API access, disabled modules, and grace-period writes. |
| T09 Module switches | Implemented in substance | Verify platform-only access, resets and dependency behaviour. |
| T10 Claims data | Partially complete | Claim and OTP tables exist. Confirm outstanding state transitions and expiry rules. |
| T11 Public accounts | Implemented in substance | Email/password registration and sign-in exist. Phone-only registration remains a product decision. |
| T12 Claim submission and OTP | Partially complete | Claim submission exists. End-to-end OTP delivery and confirmation, rate limits, expiry, and the pending-claim rule require review. |
| T13 Claim review and approval | Implemented in substance | Review queue and transactional approval exist. Verify concurrency and align any new OTP prerequisite with the approved claim policy. |
| T14 Organisation plan limits | Open for enforcement | Limit records exist. Verify organisation-wide usage counting and enforcement at creation and import entry points. |
| T15 Sensitive action audit | Open for dedicated coverage | Review existing claim history and establish what still needs actor/time/action logging for listings, claims and module switches. |

## Recommended next brief

1. **Reconcile the pack with this checkout.** Keep confirmed decisions, mark task status from evidence, and agree which uncommitted changes belong in the next baseline. Review any pack installation, file replacement, GitHub settings or branch action separately with Tahir.
2. **Propose T01 as the first implementation task.** Keep the scope to comparing the migrated schema with the agreed v4 target, reporting discrepancies reproducibly, and verifying that the command leaves data untouched. Reuse the prior audit instead of repeating a manual inventory.
3. **Prioritise verified gaps after T01.** Agree the next single brief for claim verification, organisation limits, or sensitive-action audit. Update the pack based on what the current code already provides.
4. **Keep billing consolidation separate.** Approve the money representation, migration and reconciliation plan before replacing cents-based invoices or retiring legacy fee items, family receipts, and snapshots. Existing CSV and historical finance workflows need compatibility checks.

Preserve the recorded decisions on branch identity, MySQL, organisation provisioning for verified institutes, Super Admin claim approval, organisation-owner access, and platform-only module switching. Confirm starter-plan limits, OTP channel, grace-period policy, pricing, production deployment details, and billing retirement only when the corresponding brief needs them.

## Reporting and dashboards

| Task | Status | Evidence and remaining work |
| --- | --- | --- |
| R0 · Install the manager pack | done | Reporting spec and briefs added. Product decisions recorded. |
| R1 · Dashboard framework | done | The framework, four platform and branch widgets, and the student's monthly attendance are on main. |
| R2 · Non-finance widgets | done | All role widgets are on main, including effective module adoption. |
| R3 · Report centre v1 | done | All planned reports and the browser page registration fix are on main. |
| R32 · Student discounts at charge creation | merged | Applies student discounts when charges are created. Merged in PR #72. |
| R33 · Grace-period policy | Part 1 merged in PR #87, Part 2 in review | Adds scheduled owner reminders, an organisation-level delivery record and email branding. |
| R34 · Plan tiers and trial | merged | Seeds five editable plans and starts a configurable trial for newly provisioned verified organisations. Merged in PR #88. |
| R35 · Per-branch legacy billing freeze | merged | Guards legacy invoice, payment and fee item writes while v4 posting is available. Merged in PR #78. |
| R36 · Branch notices | merged | Adds branch staff notices and server-enforced publishing. See the [MVP gap audit](MVP-GAP-AUDIT.md) for remaining proposals. Merged in PR #74. |
| R37-A · Printable v4 challans | merged | Adds a read-only student and billing-month print view from existing v4 charge amounts. Pilot with IFS first. Merged in PRs #75 and #86. |
| R37-C · V4 overdue balances | merged | Adds overdue student balances to Finance with an as-of date, age filters and paging. Merged in PR #79. |
| R37-D · Paid v4 overdue report | merged | Adds branch totals, student rows, CSV export and A4 print to Reports. Merged in PR #80. |
| R37-E · Dashboard v4 cards | merged | Replaces legacy fee summaries when branch v4 posting is available. Merged in PR #83. |
| R38-A · Staff attendance records and API | merged | Branch-scoped register with transactional saves and distinct read/write permissions. Merged in PR #89. |
| R38-B · Staff attendance register | merged | Adds the Branch Operations register, view-only access, UTC date selection and full-register saving. Merged in PRs #90 and #91. |
| R39-A · Exam setup | merged | Exam setup API and workspace shipped. The list-first layout and shared sidebar link followed in PR #94. Merged in PRs #92 and #93. |
| R39-B · Exam marks entry | merged | Marks API and workspace support entry, read-only viewing, and stale-register recovery. Merged in PRs #95 and #96. |
| R39-C · Exam grading preview | merged | Grades from saved marks, examiner register preview, and read-only exam results. Merged in PR #97. |
| R39-D · Internal printable report cards | merged | Saved results render as provisional A4 cards for individual students or sections. Merged in PR #99. |
| R39-E · Audited result release | merged | The release API and workspace support release status and withdrawal controls. Merged in PRs #100 and #101. |
| R39-F · Released student results | merged | Linked students can view and print their own active releases while currently enrolled in the released section. Merged in PR #102. |
| R39-G1 · Verified guardian result access | merged | Branch Admins attest verification and consent, and can link and revoke an existing guardian account. Merged in PR #103. |
| R39-G2 · Released guardian report cards | merged | Verified guardians can view and print linked students’ released results from My account. Merged in PR #122. |
| R40 · Per-branch Finance enablement | merged | Adds separate opt-in Finance and Finance posting switches. The configured pilot stays available under existing server settings. Merged in PR #77. |
| R42 · Teacher assignments | merged | Branch-scoped subject and class teacher assignments under Branch Operations → Academics, with Branch Admin editing and organisation owner and group admin read-only access. Merged in PRs #118, #119 and #120. |
| R43-A · Timetable periods and school days, Part 1 | merged | Adds branch timetable settings, chronological periods, API access and tier entitlements. Merged in PR #125. |
| R43-A · Timetable setup screen, Part 2 | merged | Adds the Periods and days tab with branch-scoped viewing, validation and saving. Merged in PR #126. |
| R43-B1 · Class timetable slots and API | merged | Adds class slot saves, teacher clash enforcement, and conflict flags derived from teaching assignments. Merged in PR #127. |
| R43-B2 · Class timetable editor | merged | Adds a branch-scoped grid with partial saves, teacher labels, and visible conflict messages. Merged in PR #128. |
| R43-C1 · Teacher timetable and printing | merged | Adds linked-teacher read access and branch-scoped class and teacher print views. Merged in PR #129. |
| R43-C2 · Teacher timetable screens and print buttons | in review | Adds By teacher, My timetable, and class and teacher print buttons. |
| R44 · SEO and sharing basics | merged | Canonicals, share metadata, structured data, sitemap and host-aware robots controls for the public directory. Merged in PR #113. |
| R45 · Finance cutover check | merged | Read-only branch readiness, legacy overlap and unjournaled receivables checks. Merged in PR #106. |
| R46 · Guardian-link audit | merged | Records verification and revocation atomically and exposes both actions through the branch Audit Log. Merged in PR #121. |
| R47 · Teacher marks entry | merged | Teachers can enter marks for their assigned subjects and sections. Branch Admins retain release and withdrawal controls. Merged in PR #123. |
| R48 · Institution comparison | in review | Adds profile headers, grouped public listing and fee details, a differences filter, and a horizontally scrollable mobile comparison. |
| R49 · Directory grid and bulk listing actions | in review | Public directory defaults to Grid. Admins can verify or publish selected listings on the current page. |
| R50 P1 · Certificate schema and permissions | in review | Registers branch-scoped certificate records, settings, serial counters and access. Settings and issuance API follow in P1. |
| R4 · Organisation student limits | merged | Enforces configured active-student caps on creation, activation and rejoin across an organisation. Commercial plan values remain unset. |
| R5 · Administrative audit log | merged | Records membership, role and branch module changes. Adds a read-only page and explicit branch permission. |
| R5 follow-up · Audit Log navigation | merged | Shows the Audit Log sidebar link for users who can open the page. |
| R6 · Billing consolidation assessment | merged | Maps finance write paths and defines reconciliation, audit events and manual acceptance scenarios. |
| R6 follow-up · Billing source inventory | merged | Verifies finance writers, report sources and schema constraints, and proposes a read-only reconciliation preview. |
| R6-A · Billing reconciliation preview | merged | Read-only branch and cutoff preview with separate source totals and discrepancy counts. |
| R6-B · MySQL reconciliation verification | merged | Independent SQL matched all preview totals and exceptions on synthetic data across two branches and cutoff dates. |
| R6-C · Historical billing reconciliation | verified locally | Independent SQL matched all six preview sources on the approved sanitised IFS copy. |
| R6-D · Billing obligation mapping preview | merged | Optional operator-supplied evidence assesses invoice-to-charge matches and possible receipt allocations without posting. |
| R6-E · Cumulative receipt allocations | merged | Flags all receipts contributing to a charge over-allocation in the read-only preview. |
| R6-F · Receipt posting and reversal rules | merged | Defines posting, remaining balances, idempotency, reversals, finance audit and manual acceptance. |
| R6-G · Internal family receipt posting | merged | Adds atomic v4 posting, exact remaining-balance checks, replay and finance events. Synthetic MySQL concurrency verified. |
| R6-H · Internal full receipt reversal | merged | Restores v4 charge balances once, preserves original receipt records, and audits the reversal atomically. |
| R6-I · Accounting-period authority | merged | Proposes monthly branch periods, business dates, shared locks, period audit and manual finance acceptance. |
| R6-J · Internal branch accounting periods | merged | Adds timezone settings, audited monthly open and close operations, and an internal business date resolver. |
| R6-K · Receipt accounting-period integration | merged | Derives accounting context under the branch lock and preserves replay after closure. |
| R6-L · Authenticated receipt endpoints | merged | Adds explicitly granted posting and reversal APIs restricted to a configured synthetic PKR branch in the testing environment. |
| R6-M · Accounting-period administration APIs | merged | Adds explicitly granted calendar reads and audited writes for the configured synthetic branch. |
| R6-N · Branch finance audit API | merged | Exposes scoped, read-only receipt and period events for the configured synthetic branch. |
| R6-O · Branch finance pilot workspace | merged | Adds synthetic receipt, reversal, accounting-period and finance audit screens under Branch Operations. |
| R6-P · Finance pilot acceptance | merged | Verifies synthetic role access, posting, retry, reversal, month-end and independent control totals. |
| R6-Q · Reconciled reporting and cutover review | merged | Compares legacy and v4 results with independent synthetic controls and documents rollout and recovery gates. |
| R7-A · Parallel finance reconciliation report | merged | Adds a synthetic branch report with independent legacy and v4 measures by month and cutoff. |
| R7-B · Pilot finance reader and rollback rehearsal | merged | Adds a configurable synthetic reader and verifies rollback preserves postings, reversals and audit history. |
| R7-C · IFS fresh-start finance readiness | merged | Adds explicit branch enablement and a separate write pause. Deployment is pending. |
| R8-A · Listing claim email verification | merged | Adds claim-bound email codes and requires mailbox verification before approval. |
| R8-B · Listing and claim audit | merged | Records listing transitions and claim reviews, including competing declines. |
| R9-A · School website admin acceptance | merged | Verifies website CRUD and local previews. Public school-site rendering and rollout remain pending. |
| R9-B · Public school-site publishing | merged | Adds same-domain rendering for enabled branch sites and published pages. Production rollout remains pending. Merged in PR #48. |
| Phase 1 gap audit | merged | Audits Phase 1 gaps and proposes task briefs. Merged in PR #73. No task brief. |
| Report Centre navigation | merged | Shows Report Centre in authorized sidebars and retains branch navigation on report pages. Merged in PRs #81 and #82. No task brief. |
| Admin branch navigation and filters | merged | Retains branch navigation across screens and compacts the branch selector. Merged in PRs #84 and #85. No task brief. |
| TaleemFinder mobile | merged | Compacts mobile navigation and homepage search. Merged in PR #98. No task brief. |
| TaleemFinder header | merged | Dismisses and aligns header dropdowns. Merged in PR #104. No task brief. |
| TaleemFinder favicon and banner | merged | Adds a favicon and polishes the homepage banner. Merged in PR #107. No task brief. |
| TaleemFinder account actions | merged | Makes account actions easier to find. Merged in PR #108. No task brief. |
| Directory listing changes | merged | Moderates owner updates, makes the form responsive and moves reviews into Schoolhouse admin. Merged in PRs #109, #110 and #111. No task brief. |
| Institution profile logos | merged | Shows published logos on institution profiles. Merged in PR #112. No task brief. |
| Institution gallery viewer | merged | Opens profile photos in a gallery viewer. Merged in PR #114. No task brief. |
| Directory sitemap compatibility | merged | Compiles the sitemap with PHP short tags enabled. Merged in PR #115. No task brief. |
| TaleemFinder homepage polish | merged | Simplifies the homepage header and featured cards. Merged in PR #116. No task brief. |
| Institution card polish | merged | Aligns institution cards and actions. Merged in PR #117. No task brief. |

---

## Historical progress notes

Updated 19 November 2026. The latest source documents are the Database Plan v4 workbook, Planning Document, and Package Selection Guide in this directory. The prompt pack describes the development workflow. This file records the current implementation where the older handoff and prompt describe an earlier snapshot.

| Milestone | Status | Evidence and remaining work |
| --- | --- | --- |
| 0 · Database and test baseline | In progress | GitHub Actions workflow at [`c152ef1`](https://github.com/sherbathian/school-scui/commit/c152ef1). [MySQL audit](Schoolhouse-MySQL-Schema-Audit.md) and the earlier-schema upgrade rehearsal are complete against the prior v4 workbook. See the [v4 schema gap report](SCHEMA-GAP-v4.md). The first branch-integrity increment hardens lifecycle-event and expense references. Disposable MySQL verified preflight, upgrade, rollback and reapply. The next increment is same-branch admissions links and their nullable deletion behaviour. Hosted CI still needs confirmation. |
| 1 · Foundation and directory | In progress | Public directory and admin listing/location workflows are on [`main`](https://github.com/sherbathian/school-scui/commit/1f8d2d1). Staging acceptance and backup/restore rehearsal remain. |
| 2 · Registration, claims, and entitlement | In progress | Institute registration, new listing intake, manual claim review, organisation ownership, and platform-admin branch switches work locally. OTP, plans, add-ons, trials, quotas, and expiry remain. Current management modules default to enabled until plan-based entitlement is implemented. |
| 3 · School workflows and pilot | Not started | The imported backend provides a starting point. The branch dashboard, v4 fee transition, and pilot acceptance remain. |
| 4 · Results, timetable, notices, and portal | Not started | Confirm grading, release, and family visibility rules when this milestone starts. |
| 5 · Websites, marketing, and billing | Not started | Confirm the marketing hostname and billing decisions before implementation. |
| 6 · Shared mobile access | Not started | Confirm the PWA and native rollout. |
| 7 · Additional institute types and community | Not started | Confirm programme sequencing and moderation rules. |

## Local Milestone 2 entry points

- Public institute registration and submissions at `/institute/register` and `/institute/new`.
- Claim an existing active, verified, published listing from its profile.
- Super Admin reviews requests at `/admin/claims`.
- A branch's **Modules** action opens its switches. Fees depend on Students. The free listing remains independent of management switches.

Before starting another increment, read [DECISIONS.md](DECISIONS.md) and check the confirmed and open items in the current workbook.

## Database Plan v4 · School access

Implemented the added columns for the three **School access** rows in the Table Plan. Branch codes are unique within an organisation. Memberships can record a primary contact through the authorised school-user API. Account phone and verification metadata are private, and successful sign-in updates the last-login timestamp. The admin listing form exposes the new branch and profile fields. The media, fee, rating, and featured fields await their respective workflows.

The full suite passed 84 tests on SQLite and MySQL. The disposable MySQL upgrade, rollback, and reapply preserved the existing branch, account, and membership records. The migration was applied to local Herd MySQL and the health endpoint passed.

## Platform admin · School access and permissions

Added sidebar pages for platform user accounts, branch memberships, branch roles, and the permissions catalogue. Platform admins can create and edit accounts, deactivate accounts, and delete eligible accounts. Branch membership screens manage role assignments, primary contacts, and direct permissions. Branch roles can be created, edited, and deleted subject to built-in role and assignment protections. The listings table links to branch access screens and supports archiving a branch.

The permissions catalogue shows application-defined abilities. Changes to access go through branch roles and memberships. Laravel's cache, locks, queue storage, migration history, reset tokens, and sessions require no admin CRUD for these workflows.

## Platform admin · Branch operations and requested v4 tables

Open **Branch operations** in the platform admin sidebar or use **Operations** on a branch in Directory listings. Select the branch and a section. The workspace uses the existing branch endpoints and respects module switches.

| Tables | Admin workflow | v4 status |
| --- | --- | --- |
| `school_user`, `schools`, `users` | Memberships, listing and branch details, and platform accounts. Removal uses archive or deactivation where the workflow requires it. | v4 column names are present. The directory catalogue migration aligned the school area and organisation delete rules with v4. |
| `grades`, `sections`, `subjects`, `school_sessions` | Academic setup lists and maintains grades, sections, subjects and academic years. | v4 column names and relationship endpoints are present. |
| `grade_section`, `grade_subject` | Assign or unassign sections and subjects through academic setup. | v4 column names and relationship endpoints are present. |
| `students`, `guardians`, `enrollments`, `student_lifecycle_events` | Student and guardian records, enrollment, withdrawal, rejoin and history. | v4 column names and relationship endpoints are present. |
| `attendance_records` | Daily register, recording and correction by date and class. | v4 column names and relationship endpoints are present. |
| `student_inquiries` | List, create, edit, delete and start admission. | Missing `listing_lead_id` and its parent relationship. Grade and student are validated per branch by the API, while their database keys still reference IDs individually. |
| `departments`, `designations`, `leave_types`, `staff`, `staff_leave_balances` | Staff directory, lookup forms and per-staff leave balances. | v4 column names and relationship endpoints are present. Direct database writes can still bypass branch agreement on leave balances. |
| `fee_types`, `fee_discounts`, `fee_groups`, `fee_group_grade`, `fee_masters` | Maintain fee setup, linked grades and fee master pricing. | v4 column names and relationship endpoints are present. The grade assignment pivot now requires the group and grade to belong to its branch. |
| `student_fee_charges` | Assign and list student charges through fee masters. | Master, session and student references require matching branches. Charges created by fee assignment now store gross, discount and net amounts. The v4 invoice link remains pending. |
| `fee_invoices`, `fee_payments` | Legacy invoice issue, list and eligible void, plus payment posting and history. | The v4 monthly invoice, decimal totals, payment method and session relationship remain pending. |
| `expense_heads`, `expenses` | Category and expense management. | v4 column names and relationship endpoints are present. |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Branch roles, membership assignments, direct permissions and a read-only capability catalogue. | v4 column names and relationship endpoints are present. Database-level role and team agreement remains a separate hardening item. |
| `cache`, `cache_locks`, `failed_jobs`, `job_batches`, `jobs`, `migrations`, `password_reset_tokens`, `sessions` | Laravel-managed infrastructure. | v4 column names are present. |

The schema comparison used the workbook's **Columns** and **Relationships** sheets and a clean migrated SQLite database. It checked column names, foreign-key endpoints and delete actions. Type, default and index parity have not been exhaustively verified. The change passed 92 tests on SQLite and disposable MySQL and the production frontend build.

## Platform admin · Directory management

The left panel provides Cities and Areas under **Locations**. **Directory management** provides CRUD for Boards and Curricula, Education Levels, Facilities, School Groups, Listing Fees, School Media, Course Categories, Courses, and Programs. **Listing Assignments** manages the three branch taxonomy pivots. School Groups can attach an unassigned branch. Media accepts uploads and external links. Admin deletion checks protect locations and organisations in use.

The schema comparison matched the workbook's 119 columns and 19 foreign keys across the 14 requested tables and the existing school links. The directory catalogue migration ran on local MySQL.

## Platform admin · Plans, claims, and subscriptions

**Platform management** provides full-page record views and forms for organisation members, modules and dependencies, plans and their module bundles and limits, subscriptions, grants and limits, and demo requests. It also provides an OTP activity screen with invalidation and a notification inbox with sending, read state, and removal. Listing claims have a review workflow and history. **Branch modules** supports switching and resetting a branch override. Platform-admin-only module switching remains the access rule.

Subscribed organisations use the plan and active grants together with branch switches and dependency checks. During grace, enabled management modules are read-only with exceptions for attendance and fee receipting. Organisations without a subscription retain the previous module behaviour. Newly provisioned verified organisations receive a time-limited trial when the Trial plan exists. Before the tier seeder runs, provisioning uses the configured default plan. Limit records can be maintained in admin. Cross-branch usage counting and quota enforcement are pending. Claims currently use manual verification. OTP delivery and marketing-site demo request intake remain pending.

The workbook comparison matched 124 columns and 22 foreign keys across the 14 requested tables. All 100 tests passed on SQLite and disposable MySQL. The frontend build passed and the migration ran on local MySQL.

## R15 · Public school hostnames

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r15/school-site-hostnames` | Serve published school pages directly on the configured TaleemFinder subdomain. | Ready for review. Verify the Ubuntu origin before disabling the Cloudflare redirect. |

## R16 · Islamic Foundation School website theme

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r16/ifs-school-theme` | IFS theme with homepage, published page navigation, admissions links, and approved branch photos. | Ready for review. After deploying, run `php artisan db:seed --class=IfsSiteThemeSeeder --force` in the application container and select **IFS** in School Setting for the Islamic Foundation School branch. |

## R17 · IFS reference homepage

The IFS homepage is arranged as one page with anchored sections populated from published School Pages. Direct page URLs are available. To show the optional statistics strip, enter approved values under **School Setting → Homepage sections (JSON)** using the shape `{"statistics":[{"value":"<verified figure>","label":"<label>"}]}`.

## R18 · Full IFS reference homepage

The IFS theme uses the supplied responsive homepage for the Islamic Foundation School branch. The branch keeps its published individual page URLs. For deployment, pull merged main and clear Laravel caches. The homepage CSS and JavaScript are checked in and require no asset build.

## R19 · Mehria Quality website

The reference-based homepage is ready for review. After deploying merged main, run `php artisan db:seed --class=MehriaSiteThemeSeeder --force` in the PHP container. In Schoolhouse, use the verified, published Mehria branch, enable its Website module, publish a School Pages record with slug `home`, and select **Mehria Quality** in School Setting with subdomain `mehria-quality` and Enable site checked. Verify the origin with the new Host header before adding the exact public hostname to the existing Cloudflare Tunnel, using the same origin service as IFS.

## R20 · Reusable school homepages

The first stage adds an opt-in homepage for IFS and Mehria themes on any eligible branch. In **School Setting → Homepage sections (JSON)** an authorized administrator can set `use_reusable_layout` to `true`. Publish the `home` record for the hero introduction and publish records with slugs `about`, `academics`, `admissions`, `facilities`, `gallery`, and `contact` for the sections that should appear.

Set `hero_headline` for the main heading, `hero_image_id` and `about_image_id` for individual photo slots, and `gallery_image_ids` to a list of up to 12 approved School Media IDs in display order. `hidden_sections` accepts section slugs. `statistics` accepts up to four objects with a `label` and a `value`. Set Primary color and Secondary color in the same form to customize the palette.

Existing reference homepages retain their current presentation unless a branch opts in. The dedicated editor, image picker, draft preview and transfer of the existing reference content are pending.

## R21 · IFS layout for other schools

Selecting **IFS** for another school renders the responsive green and amber IFS presentation with branch-specific content. The published Home page supplies the headline (Title) and introduction (Page content). Branch pages supply the linked homepage sections. Approved uploads populate the photo slots in order unless explicit slots are configured. The current IFS reference homepage keeps its existing copy.

## R22 · EFA school theme

After deploying merged main, register the theme with `php artisan db:seed --class=EfaSiteThemeSeeder --force`. On the verified and published EFA Stadium Road Campus branch, enable Website, publish the `home` page, select **EFA** in School Setting and enter the subdomain `efa`. Use School Pages for About, Academics, Admissions, Facilities, Gallery, News and Contact. Verify the response for the EFA Host header before connecting `efa.taleemfinder.pk` to the existing public school tunnel.

## R23 · Full EFA Stadium Road homepage

The EFA campus hostname uses the supplied responsive reference layout, retaining the published Home title and body. It includes academics, admissions, campus life, gallery, news and contact. Deploy merged main and clear Laravel caches. The committed frontend assets require no build.

## R24 · EFA About section layout

The campus image and About copy render as separate grid columns on desktop and stack on mobile.

## R25 · Reusable school themes, palette presets

The three full reference homepages support an optional `color_scheme` key in School Setting → Homepage sections (JSON). Set it to `navy-red`, `green-amber`, or `blue-orange`. Keep the other keys in the record when editing. Remove the key to restore the theme default.

Full layout assignment across schools, content migration, custom colors and preview are pending.

## R26 · Editable EFA About content

In School Setting → Homepage sections (JSON), add `about_heading`, `about_intro`, `vision`, or `mission` as plain text. Retain existing keys. Removing an override restores the reference copy.

Any eligible branch selecting EFA, IFS, or Mehria now gets a branch-owned homepage. The Mehria variant adds the STEAM section and a collage of up to three approved photos. Published School Pages supply copy, and palette presets are independent of layout. The original sites continue to use their reference templates by default. The branch-owned variants share section markup, so the original reference components and content migration are pending.

## R27 · Mehria layout for other schools

The reusable Mehria homepage uses a branded panel with no photos, a single image with one, and a collage with two or three. Publish the school’s own pages and approve its School Media photos to populate the layout.

## R28 · Mehria reference presentation on other branches

The reusable Mehria layout loads the reference assets and uses its dark-mode and mobile-menu controls. Empty heroes retain the three-card arrangement using branded panels. Published branch pages and approved photos populate the homepage.

## R29 · School theme editing

School Setting exposes color presets and About, Vision and Mission fields with the existing JSON available for advanced edits. The server validates these fields on save.

## R30 · Reusable Mehria academic program tabs

Publish one School Pages record per program with a slug beginning with `program-` (for example `program-primary`). Its title labels the tab and its content fills the panel. Set Sort order to control tab order. An optional published `academics` page introduces the section.

## R31 · Double-entry accounting

The branch journal supports balanced posting and branch-scoped reversals. New receipts posted through the Finance pilot form include a deposit account and produce journal entries and offsets. New fee charges for finance-enabled branches post to receivables and fee income. New expenses for finance-enabled branches post with Cash, Bank, or Supplier Payables as the credit. Opening balances can be posted through Accounting periods. Existing branch finance permissions gate the Finance Overview with date-filtered totals and journal details. Posted expenses support full supplier settlement and reversal through Expenses list.

## R32 · Student discounts at charge creation

New v4 charges apply matching student discounts once at assignment. Existing charges keep their stored amounts, and finance-enabled branches journal the net for new charges.

R35 legacy billing retirement checklist (a separate task)

- [ ] Complete a clean month-end close.
- [ ] Run the R7-A parallel reconciliation report and confirm zero unexplained variance for two to three consecutive months.

## R45 · Schoolhouse marketing

| Branch | Behaviour | Status |
| --- | --- | --- |
| `r45/schoolhouse-marketing` | Marketing homepage and public trial intake on `schoolhouse.pk`, with existing Schoolhouse sign-in and Demo Requests review. | Application ready for review. Production domain setup and acceptance pending. |
