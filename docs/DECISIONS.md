# Schoolhouse decisions

| Date recorded | Decision | Options considered | Decided by |
| --- | --- | --- | --- |
| 5 Dec 2026 | R50 certificates use immutable issue snapshots, branch-scoped serial sequences, separate view and manage permissions, and private verification codes. | Deliver the storage and access foundation first within the task size limit. | Tahir |
| 5 Dec 2026 | R49 keeps verification and publishing separate, with page-scoped selection and the existing audited listing actions. | Use the public grid by default and retain the List option. | Tahir |
| 5 Dec 2026 | R33 Part 2 records organisation-level subscription reminders in subscription_reminders. Partial deliveries record the successful count and close that reminder; total failures can retry within the catch-up window. | Reuse the configured mail transport and keep branch audit records branch-scoped. | Tahir |
| 5 Dec 2026 | R48 retains the three-institution browser shortlist and uses current public listing fees by education level. Differences can be filtered through the comparison URL. | Reuse public profile data and render comparisons server-side. | Codex, within Tahir’s approved scope |
| 5 Dec 2026 | R43-C2 gives authorized branch users a read-only By teacher tab and print buttons. Teachers see only My timetable, with session choices from their own assignments. | Reuse the C1 read and print routes. | Tahir |
| 5 Dec 2026 | R43-C1 grants read-only own timetable access to teachers through active branch staff links. Class and staff print views reuse the scoped timetable data. | Print privately in A4 landscape and expose only the teacher’s own assignments. | Tahir |
| 5 Dec 2026 | R43-B2 shows the Class timetable tab before Periods and days. The editor sends only changed cells and preserves the draft after a rejected save. | Keep the existing API as the source of teacher and clash information. | Tahir |
| 5 Dec 2026 | R43-B1 stores one subject per timetable cell. Teacher assignments determine clashes and missing-teacher flags. Conflicting saves roll back, and a period with slots cannot be removed. | Lock affected periods and derive teachers from R42. | Tahir |
| 5 Dec 2026 | R43-A2 places the Periods and days tab under Branch Operations → Academics → Timetable. The workspace uses the existing setup API and shows a read-only view during grace. | Reuse the branch navigation and authorization rules. | Tahir |
| 5 Dec 2026 | R43 uses one period set per branch, Monday–Saturday by default, with chronological positions and in-place updates. Timetable depends on Academic setup and is granted to Starter, Growth, Standard, Custom and Trial. Branch Admins manage. Owners and group admins can read. | Teacher views follow in R43-C. The first version has no change audit or history. | Tahir |
| 4 Dec 2026 | R47 allows teachers with `exam_marks.view` and an active staff link to read and save only assigned subject registers. Branch Admins retain full entry and release controls. | Reuse existing permissions with assignment checks on each request. | Tahir |
| 4 Dec 2026 | R39-G2 gives guardians access from My account to the student-facing report card. View and print require a verified link, enabled Exams, a current matching enrollment and an active release. | Share the student layout and print one linked student’s card at a time. | Tahir |
| 4 Dec 2026 | R46 records guardian-link verification and revocation in the same transaction as the link change. Entries use IDs, timestamps and attestation flags, and are visible under existing branch Audit Log permissions. | Use the existing Audit Log with two action labels. | Tahir |
| 4 Dec 2026 | R42 allows one subject teacher per branch, session, grade, section and subject, and an independent optional class teacher per class section and session. Existing assignments remain flagged when staff become inactive. Branch Admins manage, owners and group admins may view. Changes have no audit or history in Part 1. | Store class teacher separately from subject assignments. | Tahir |
| 4 Dec 2026 | R44 keeps clean directory URLs indexable, marks filtered results noindex, and uses approved local profile media for sharing. The admin host sends noindex. Structured data omits review ratings and private data. | Index clean directory pages. | Tahir |
| 3 Dec 2026 | R45 reuses the overdue report’s effective allocations through its existing query, now public. Missing mapping evidence warns as unverified. Invalid evidence blocks with the preview service’s validation message. | Mandatory evidence or an explicit unverified warning. | Tahir |
| 3 Dec 2026 | R45 reads the additive unpaid invoice count from the legacy reconciliation preview. The count uses the same positive non-void balances as the collectible total. | Count in the existing pass. | Tahir |
| 19 Nov 2026 | The workbook supplied under `docs/updated` is the canonical Database Plan v4. The repository copy is `docs/Schoolhouse-Database-Plan-v4.xlsx`. | Earlier local v4 copy or updated v4 copy. | Tahir, confirmed during repository sync |
| 19 Nov 2026 | Each listing and managed branch share one `schools` row. | Shared row or separate directory and management rows. | Tahir |
| 19 Nov 2026 | MySQL is the database target for development and integration testing. Confirm the production engine before staging. | MySQL or PostgreSQL for implementation. | Tahir |
| 19 Nov 2026 | Each verified institute gets an organisation record. | Every verified institute or only multi-branch institutes. | Tahir |
| 19 Nov 2026 | Super Admin approves claims. An approved claimant gets organisation owner access across its branches. | Organisation owner access or access to the claimed branch only. | Tahir |
| 19 Nov 2026 | Only platform admins change branch module switches. | Platform admins only, or platform admins and authorised organisation owners. | Tahir |
| 19 Nov 2026 | Admin workspaces share Inertia, React 19, Tailwind CSS, and shadcn/ui. | Shared role-based admin or separate frontend stacks. | Tahir |
| 20 Nov 2026 | Finance widgets and finance reports wait until billing consolidation is done. | Build now and port later, or wait. | Tahir |
| 20 Nov 2026 | The basic dashboard is part of every plan. Reports, including the report centre, exports, and multi-branch overview, is a paid module with slug `reports`. | Reports free for all, or a paid module. | Tahir |
| 20 Nov 2026 | Letting users rearrange or hide dashboard widgets is deferred. | Now or later. | Tahir |
| 23 Nov 2026 | Deliver the dashboard framework and platform and branch widgets in R1-A. Deliver student attendance in R1-B after R1-A merges. Monthly student attendance shows the percentage and attended days out of distinct recorded days. Present and late count as attended. | One PR or separate framework and student PRs | Tahir |
| 1 Dec 2026 | Billing consolidation: v4 charges, receipts and the branch journal (R31) are the single source of truth. Legacy `amount_cents` invoices and payments become a frozen, read-only archive. | Keep two live systems, migrate legacy history, or archive legacy and use v4 only. | Tahir |
| 1 Dec 2026 | Money is stored as integer minor units with one declared currency per branch (PKR to start). Decimals appear only at import and display. Rounding is applied per allocation, and allocations must sum exactly to the payment. | Decimal columns, or integer minor units. | Tahir |
| 1 Dec 2026 | No invoice-by-invoice migration of legacy history. A school with existing dues starts from the verified opening-balance entry. Old history stays as a read-only archive. IFS keeps its confirmed fresh start. | Full migration, or opening balances plus archive. | Tahir |
| 1 Dec 2026 | Finance cutover is per branch, using the existing enablement flag. A branch on v4 finance stops writing legacy invoices and payments. Legacy stays readable. | One global cutover, or per-branch cutover. | Tahir |
| 1 Dec 2026 | Legacy billing tables are retired only after a clean month-end close and a parallel reconciliation report (R7-A) with zero unexplained variance for two to three consecutive months. | Retire immediately after cutover, or after a verification period. | Tahir |
| 1 Dec 2026 | Student discounts are applied when a charge is created. The charge stores gross, discount and net amounts, so receipts and reports agree. | Apply at creation, apply at invoice time, or leave as a separate adjustment. | Tahir |
| 1 Dec 2026 | OTP verification and phone-only registration are deferred. Email verification (R8-A) remains the claim baseline. | Build OTP now, or later. | Tahir |
| 1 Dec 2026 | A verified listing stays free permanently. Management modules are paid. New organisations get a time-limited trial with all modules, then a plan by active-student count using `max_students`. Tier sizes and trial length are placeholders until validated with pilot schools. | Fixed module bundles, or student-count tiers. | Tahir |
| 3 Dec 2026 | R34 seeds Starter (150), Growth (500), Standard (1,500), Custom (unlimited), and Trial (500 placeholder). Tiers share active non-core modules eligible for plan inclusion. New verified organisations get a configurable 30-day trial, followed by R33 grace. Existing plans and subscriptions are preserved. No prices are set. | Run the tier seeder explicitly. Until then, provisioning uses the existing default-plan fallback. | Tahir |
| 3 Dec 2026 | R38-A uses one staff attendance record per branch, employee and date. The register uses active status and joining date. Dates follow student attendance in UTC. Leave is manual. Branch Admins can save. Owners and group admins can view, with the owner permission exclusion withholding manage. An owner with a scoped Branch Admin grant can save. | Keep the existing Attendance module and R33 grace treatment. | Tahir |
| 3 Dec 2026 | R38-B shows Staff attendance under Attendance in Branch Operations. Use UTC today as the latest date, save the full register, and render API notes as React text. | Preserve R38-A API enforcement. The workspace capability is for display. | Tahir |
| 3 Dec 2026 | R39-A exams are branch and session scoped, with whole-number subject maximums. Exams depend on Academic setup. The migration entitles existing tiers. Subscription grace is read-only. | R39-B marks accept up to two decimal places. R39-A allows deletion. R39-B must block deletion once marks exist and allow archiving only. | Tahir |
| 3 Dec 2026 | R39-A Exams opens under Academics, including for teachers with exam access only in that menu. | Reuse the existing session, grade and subject APIs. The workspace capability controls display. | Tahir |
| 3 Dec 2026 | R39-B keeps scored, absent and unentered states distinct. Only Branch Admins enter marks. Eligibility uses today's enrollment dates and the exam session's academic year. | R39-C will decide how absence affects totals and grades. Teacher entry waits for R42. | Tahir |
| 4 Dec 2026 | R39-B opens one marks register from each active exam. Changing the selection or leaving with unsaved edits prompts for confirmation. | A stale roster must be reloaded before saving. | Tahir |
| 4 Dec 2026 | R39-C grades rounded percentages using half-up integer arithmetic. Absence counts as zero and fails. Unentered subjects are excluded and make totals provisional. | The default scale and 40% pass mark await pilot confirmation. Branch configuration is deferred. | Tahir |
| 4 Dec 2026 | R39-D prints internal A4 cards from saved results, including student, guardian, grades, scale and signature lines. | Marks viewers can print. Section prints are capped at 200. The provisional label stays until R39-E. | Tahir |
| 4 Dec 2026 | R39-E releases complete exam-grade-section results with an immutable hash, student list and scale snapshot. Locks follow moved students. Withdrawal records a reason, and corrections can be re-released as a new version. | Release and withdrawal are audited. Cards show the active release date and version. Future configurable grading must use the release scale snapshot. | Tahir |
| 3 Dec 2026 | R39-F gives linked students their own released subject marks, totals, grades and printable cards. | Withdrawal, unlinking or leaving the released section ends access. Student cards omit guardian and staff-only details. | Tahir |
| 3 Dec 2026 | R39-G1 uses existing active accounts. A Branch Admin with guardian-management permission records that identity and consent were verified outside Schoolhouse. | The guardian must match the student record in the branch. Revocation takes effect immediately and keeps the verification record. The results screen follows in R39-G2. | Tahir |
| 1 Dec 2026 | Pricing model is per student per month with a minimum, plus a price lock for founding schools. Rupee amounts are set later after talking to pilot schools. | Flat plan prices, or per-student pricing. | Tahir |
| 1 Dec 2026 | Grace period is 14 days. During grace, modules are read-only except attendance and fee receipting, which stay writable. Data is never deleted and the public listing is unaffected. Reminders go out 7 days before expiry, on the day, and 7 days after. | Fully read-only grace, or keep core daily operations writable. | Tahir |
| 2 Dec 2026 | R33 Part 1 uses a configurable 14-day fallback when grace has no explicit end. Legacy invoice payments and family receipts remain writable during grace on branches where R35 has not frozen legacy billing. Website owners remain read-only. Platform admins are intentionally exempt from branch grace for website writes. | Keep fee setup and accounting period changes read-only during grace. | Tahir |
| 1 Dec 2026 | Production runs on a VPS (Ubuntu 24.04) with MySQL 8.4 as the production engine, daily off-server backups with a practised restore, a staging site before the DNS cutover, a real SMTP provider, error monitoring and a scripted deploy. | Hosting laptop, shared hosting, or VPS. | Tahir |
| 1 Dec 2026 | R32 uses one approved migration to add nullable gross and zero-default discount amounts to student fee charges. The existing amount remains net, and a missing gross reads as net. Apply each matching rule once, fixed amounts first, then each percentage to the remaining balance. Round the final net half up once and derive the discount from gross minus net. | Round each discount or round the final charge once. | Tahir approved the migration. Discount calculation interpretation recorded for PR confirmation. |
| 2 Dec 2026 | Branch notices are staff-only, with view access for eligible active branch roles and management for Branch Admins. The reversible migration registers notices and grants existing roles access. Teachers and accounts inherit view for new branches. The expiry date is inclusive in the application calendar, and archived notices are retained. | Staff-only release or a broader audience. | Tahir approved scope and grants. |
| 2 Dec 2026 | R37-A computes a challan from one student, branch and billing month. It uses stored charge amounts and due dates. The reference is branch code and admission number plus month, with student ID and month as a fallback. Paid and remaining use unreversed v4 allocations on finance-enabled branches. Use configured branch currency when available, otherwise PKR. Pilot with IFS first. | Persist issuance and serials, or compute a read-only print view. | Tahir |

Open decisions include how to count excused days in student attendance, parent phone sign-up, media storage, the public fee source, free-plan modules and quotas, grace period, pricing, the marketing hostname, and the production database engine. R1-B omits excused-only dates pending a decision. Confirm only the decisions needed for the next increment.

Tahir approved counting active students across non-archived branches under the organisation-wide `max_students` cap. A subscription override takes precedence over the plan cap. An explicit null is unlimited. Commercial values are decided separately.

Tahir approved including the read-only Audit Log page in R5. Platform administrators may view all branches. Other users need an explicit branch grant of audit.view. Financial events are reserved for the billing consolidation brief.

The Audit Log sidebar and page use the same explicit branch permission check. Sidebar visibility is supplied by the server for admin pages.

Tahir approved branch-local monthly accounting periods with at most one open period per branch. Closure is final and allowed on the last local day or later. A future open period becomes eligible on its first day. The IANA timezone is fixed once the first period opens. Asia/Karachi is used in synthetic IFS scenarios.

Tahir approved separate branch-scoped receipt posting and reversal permissions for a synthetic pilot. Both require an explicit grant and the Fees write gate. Production activation and branch currency authority remain separate.

Tahir approved an explicit branch-scoped fees.period.manage grant for calendar reads and writes in the synthetic accounting-period pilot. The Fees gate applies to reads and the Fees write gate applies to changes. Default branch roles receive no grant.

Tahir approved an explicit branch-scoped fees.audit.view grant for the synthetic finance audit pilot. The Fees read gate applies and no role receives a default grant.

Tahir approved a dedicated fees.reconciliation.view permission for the parallel synthetic finance report. Fees and paid Reports read eligibility apply. The report keeps legacy and v4 sources separate.

The synthetic finance reader defaults to legacy and uses v4 only when explicitly selected in trusted configuration. The parallel comparison stays available during reader rollback, and finance write services remain independent of the switch.

Tahir confirmed a fresh start for IFS with zero opening balances. Operational v4 finance requires explicit production configuration for one PKR branch. A separate write toggle pauses receipt and period changes while preserving authorised period, audit and report access.

Listing claim approval now requires verification of the claimant’s current account email. Pending claims created before rollout also require verification. A Super Admin still reviews institutional affiliation and authority.

Listing verification, publication and suspension, and claim approvals and declines use the existing branch-scoped Audit Log. Audit payloads contain status flags and identifiers. Competing declines reference the originating approved claim.

Public school websites use the application-domain path /school-sites/{school}/{page?}. The root uses the published home slug. Public rendering requires an eligible directory listing, the Website module, enabled site settings and an active theme. A subdomain is optional for same-domain publishing. Website availability has no effect on the free directory listing.

The public domain uses the directory login and dashboard. The management hostname uses the existing Schoolhouse authorization for its short login and dashboard paths. Legacy management links on the production hosts redirect to the management portal. Directory accounts view their own submissions and claims through the existing review workflow. Production links use HTTPS because Cloudflare terminates TLS before passing requests to the laptop origin.

Schoolhouse browser pages use prefix-free paths on admin.taleemfinder.pk. Both the production and development routes load the same definitions. Old production bookmarks redirect, including report links with filters. The API retains its existing paths.

The School pages form edits headings, paragraphs, and bullet lists with plain-text controls. The editor retains the existing content format and preserves unsupported legacy blocks. Publication and menu visibility remain separate.

Active organisation owners can create, edit, publish, and delete pages and create or edit School Setting for their own branches where Website is enabled. Grace-period writes are blocked. Owners select active themes. Shared themes, module switching, and settings record deletion stay with platform admins.

School Pages uses self-hosted Tiptap for rich text. The server validates structured content and renders supported formatting from escaped text. Existing block data is preserved. Draft preview shares the public rendering template and enforces school website access.

Configured school subdomains serve the published home at / and published pages at /{page}. Hostname routing uses the same public website eligibility checks as the existing school-site path. School menu links stay on the requested school hostname.

The IFS layout is selected by the active theme slug `ifs`. The explicit, repeatable IFS theme seeder registers the catalogue entry without assigning it to a branch or replacing existing content. The public homepage uses approved branch photo uploads and existing published School Pages. The generated classroom photograph appears only in local previews without approved school photos.

The IFS reference homepage uses locally styled markup, published branch pages and approved branch photography. The optional statistics strip reads up to four school-entered label and value pairs from Homepage sections.

The Bhara Kahu IFS homepage follows the user-approved reference content and full layout. It uses approved branch photo uploads when available and locally rendered reference panels otherwise. The testimonial section uses approved branch reviews. The contact form opens a WhatsApp or email draft for the visitor to review and send.

Mehria Quality uses the supplied reference layout with precompiled local CSS, program tabs, campus filters, gallery, FAQs and WhatsApp draft actions. The public route retains the existing school eligibility checks. Approved branch photos and reviews supply the public media and parent voices. Unconfirmed example numbers and testimonial draft text are omitted.

Reusable homepages opt in per branch through School Setting. Section copy comes from published branch pages and selected media must be approved uploads belonging to that branch. The existing IFS and Mehria reference homepages remain the default for those schools during the transition.

Other branches selecting IFS receive the IFS presentation automatically, using branch content and branding. The name replaces the default Home title in the hero. An explicit hero headline in School Setting still takes precedence.

EFA is registered as a reusable school theme with a navy and red palette, a split hero, and a branch-specific news section. Branch pages and approved media provide the content. The supplied example school figures, names, dates and unconfigured inquiry form are not seeded.

The full EFA reference is scoped to the Stadium Road campus. Other applications of the EFA theme continue using the reusable renderer. The admission form opens a visitor-reviewed WhatsApp draft. Supplied editing placeholders and example notices are omitted; optional campus figures use School Setting.

The EFA About layout uses sibling grid columns for the campus image and copy. The public-site regression checks the rendered HTML structure.

R25 introduces opt-in palette presets in the existing branch homepage settings. The full reference layouts map those colors to their own CSS variables. A missing or unknown preset retains the reference palette.

The EFA reference About section accepts independent plain-text overrides in the existing branch homepage settings. Empty or missing values use the reference copy.

The shared branch homepage supports all three theme selections. Existing reference sites continue rendering their original templates by default. New About overrides are plain text and remain in the same branch settings when switching themes.

The reusable Mehria homepage uses a dedicated branded panel and adapts the collage to the approved photo count. Missing content remains optional.

The reusable Mehria homepage shares the reference assets. Only interactions with corresponding branch markup are initialized.

The School Setting editor updates homepage fields inside the existing JSON document, preserving unrelated keys and applying server validation.

Reusable Mehria academic tabs read published branch pages with the program- slug prefix. Draft and other-branch records stay out of the homepage.

R31 uses a separate journal with integer minor-unit lines and balanced debits and credits. Each source key is unique within its branch, and new entries use the existing branch accounting-period lock. The existing billing records are preserved.

A journal reversal posts the opposite lines in an open period and uses a source key tied to the original entry. Repeating the same reversal returns its existing entry.

The Finance pilot receipt form requires Cash or Bank. Receipt API calls without a deposit account retain their existing behavior and idempotency hashes. Journaled receipts reverse through the existing receipt reversal transaction.

Fee assignment journals new positive charges in the active branch accounting period when finance is enabled. Existing assignments are handled through the opening balance review.

New finance-enabled expenses post to Other Expense until expense heads can be mapped to ledger accounts. Posted expenses are protected from edits and deletion. Corrections require a journal reversal.

Opening balances use a single audited entry per branch, with verified cash, bank, receivables and payables offset to Opening Equity. The posting date must be in the current open period and on or before the first journal posting.

The Finance Overview uses the branch accounting-period permission. Balance accounts are cumulative through the end date, and income and expenses use the selected date range. An unpaid journaled expense supports one full cash or bank settlement. Reversing the expense offsets both its original posting and any recorded settlement in the current accounting period.

R40 (approved 2 Dec 2026) makes Finance and Finance posting explicit branch opt-ins. Finance requires Fees, and Finance posting requires Finance. No branch overrides are created by the migration. Active and grace subscriptions can opt in without a Finance plan entry. Grace stays read-only, and unusable subscriptions retain core access only.

Production master switches and the PKR requirement still gate access. The configured pilot keeps its existing path. Existing permissions and accounting periods still gate receipt writes. R35 will use write availability for its freeze trigger.

The standard reconciliation route keeps its current branch report. The pilot reader retains the server-wide source selector as a recovery lever.

R35 freezes legacy invoice, payment and fee item writes, including the CSV paths through those endpoints, only while v4 receipt posting is available for the branch. Read-only Finance and the server-wide writes pause leave legacy writes available. Legacy reads, exports, reconciliation and historical family receipt imports remain available.

R37-C uses current v4 charge status and charges through the cutoff billing month, plus receipt and reversal accounting dates through the as-of day. Overdue starts the day after the due date. The Fees gate and `fees.view` grant read-only access without Reports. The view uses PKR and omits guardian phones.

R37-C omits the missing-due-date count because `student_fee_charges.due_date` is required in the schema, including on SQLite.

R37-D keeps the Report Centre role and permission checks and adds active branch membership, paid Reports, Fees, fees.view and v4 Finance read access on screen, CSV and print. All formats use the same R37-C filtered rows. Totals appear on screen and print. CSV is BOM-prefixed and formula-safe. Guardian phone is omitted, and exports follow the existing Report Centre pattern without audit writes.

R37-E follows R35 receipt-posting availability for dashboard cutover. Eligible staff see overdue v4 balances and effective collections by branch-local accounting date. Linked students lose the legacy unpaid invoice card at cutover. Pausing server-wide writes restores the legacy dashboard cards.

## R45 · Marketing site and trial intake

Serve the Schoolhouse homepage from the existing Laravel deployment on `schoolhouse.pk` and link to the established management login. Store enquiries in the existing `demo_requests` table with the marketing domain as the source, with no new schema or automatic provisioning. Require a phone number to match the existing queue contract.
