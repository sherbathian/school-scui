# R46 · Guardian-link audit

Status: Approved by Tahir. Merged in PR #121.

Record successful guardian result-link verification and revocation in the existing branch Audit Log. Save the audit entry in the same transaction as the link change. The link ID is the audit target.

- `guardian_link.verified` records a null before value and the link, guardian, student and account IDs plus the two true attestation flags.
- `guardian_link.revoked` records those IDs and the original verification timestamp before, and the revoked flag and timestamp after.
- Failed operations, including duplicate verification and repeat revocation, leave the link and audit log unchanged. Repeated revocation returns 409.
- Audit payloads contain no names, contact details or free text. Existing branch access and Audit Log permissions apply. The two actions have labels in the existing filter and table.
- Existing link eligibility, module rules, responses and result access continue to apply.

## Touch

- `backend/app/Services/BranchAuditLog.php`
- `backend/app/Services/GuardianResultAccess.php`
- `backend/resources/js/pages/Admin/AuditLog.jsx` (two labels)
- `backend/tests/Feature/GuardianResultAccessTest.php`
- This brief, `docs/PROGRESS.md` and `docs/DECISIONS.md`
