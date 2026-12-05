# R42 · Teacher assignments

Status: Approved by Tahir. Merged in PRs #118, #119 and #120. Frontend build: no.

## Approved policy

- Assign one staff member to a subject per branch, session, grade and section. An independent class teacher is optional for each branch, session, grade and section. A staff member can serve in multiple classes.
- Use branch-scoped academic links and active sessions, grades and sections. New and changed assignments require active staff. Existing assignments remain visible and flagged when staff become inactive or are soft-deleted.
- The Academics module gates both class and staff views. Branch Admins can manage, and organisation owners and group admins can view. Writes are blocked in subscription grace.
- On save, omitted subjects and class teacher remain as recorded. Explicit null clears the corresponding assignment. Duplicate or invalid entries reject the whole request. Identical saves preserve timestamps.
- Part 2 adds the screen. Restricting marks and attendance, timetable integration, copying assignments, audit and assignment history are separate work.

## Deployment

Run the teaching assignments migration. There is no frontend rebuild for Part 1.
