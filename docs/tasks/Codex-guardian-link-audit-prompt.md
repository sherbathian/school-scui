# Codex prompt: audit entries for guardian result links

Paste everything below the line into Codex. This is a new small task with no brief file yet; you create the brief as part of the work. Sending this is Tahir's approval of the policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Tahir approves the following task on 5 Dec 2026.

## Goal

Linking or revoking a guardian account's access to a child's released exam results (R39-G1) is a sensitive access change, but it is not in the branch audit log, while releases and withdrawals are. Add audit entries for it. No behaviour change otherwise.

## Approved policy

- **Two new audit actions:** add 'guardian_link.verified' and 'guardian_link.revoked' to BranchAuditLog::ACTIONS (both under the 40-character column limit).
- **Where:** in GuardianResultAccess::verify() and GuardianResultAccess::revoke(), inside the existing database transaction, so the link change and its audit entry commit or roll back together. Use BranchAuditLog::record($actor, $school, $action, $linkId, $before, $after) like ExamResultReleaseController does. Inject BranchAuditLog through the constructor (the class is already resolved by the container; check every place that constructs it, including tests, and tell me what you changed).
- **Payloads, no personal data:** for verified: before null, after = link id, guardian id, student id, guardian account user id, identity_verified true, consent_confirmed true. For revoked: before = link id, guardian id, student id, guardian account user id and verified_at; after = revoked true and revoked_at. Never include names, emails, phone numbers or any free text. target_id is the link id.
- **No entry on failure:** a verify that fails (404, 409 duplicate active link, 422 invalid account) or a revoke that fails (404, 409 already revoked) writes no audit entry and changes no data.
- **Idempotence:** revoking an already revoked link stays a 409 with no new entry.
- **Visibility:** entries appear in the existing branch audit log for users who already hold audit.view in that branch, with the existing action filter. Do not change who can see the log, the log screen or its JavaScript. If the audit screen needs a JavaScript or label change to display the new actions, stop and tell me instead of changing it.
- **Everything else unchanged:** who may link or revoke (Branch Admin with guardians.manage), the exams module rule on linking, revocation working when exams is off or during grace, the link table, the guardian and student access checks, and all existing responses.
- **Out of scope:** the guardian results screen (R39-G2), restricting which accounts can be linked, new permissions, migrations, config, packages, UI changes, legacy finance changes, OTP and phone-only registration.

## Approved files

- backend/app/Services/BranchAuditLog.php: only the two new ACTIONS
- backend/app/Services/GuardianResultAccess.php: constructor injection and the two audit calls
- backend/tests/Feature/GuardianResultAccessTest.php (or the existing G1 test file) and any test that constructs GuardianResultAccess directly: update only what the constructor change requires; keep every assertion exact (no loosening, no deletion, no skips) and say which tests you changed
- docs/tasks/R46-guardian-link-audit.md (new brief recording this approved policy, Status "Approved by Tahir")
- docs/PROGRESS.md: add the R46 row; and, after verifying against main with git log, set the R44 row to merged (PR #113) and the R45 row to merged (PR #106) if they still say "in review"; change nothing else
- docs/DECISIONS.md
If you need any other file, a migration, a config or a package, stop and ask me.

## Do this

1. Read only GuardianResultAccess, GuardianResultAccessController, BranchAuditLog, ExamResultReleaseController (as the pattern) and the G1 tests. Use grep -n and sed ranges.
2. Branch from current main: r46/guardian-link-audit.
3. Test first. Failing tests for: a successful verify writes one guardian_link.verified entry with the right school, actor, target id and payload, in the same transaction; a successful revoke writes one guardian_link.revoked entry with before and after as above; failed verifies (student not in the branch or guardian, inactive or missing account, duplicate active link) and failed revokes (unknown link, already revoked) write no entry and leave the link table unchanged; a second revoke gives 409 and no new entry; payloads contain no names, emails or phone numbers (assert the exact key set); the new actions are in BranchAuditLog::ACTIONS and appear in the audit log action filter; a user with audit.view in the branch can see the entries and a user in another branch cannot; if the audit insert is forced to fail, the link is not created or revoked (transaction rollback); all existing G1 behaviour tests still pass unchanged.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
6. Update the docs as above.
7. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs no migration and no frontend rebuild, and that any account can still be linked by a Branch Admin on their attestation (unchanged by this task).

Do not start any other task. No OTP work.
