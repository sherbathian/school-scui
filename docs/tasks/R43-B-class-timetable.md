# R43-B · Class timetable

Status: Approved by Tahir. B1 covers the slot migration and API. B2 adds the editor.

- Each slot holds one subject for a branch, session, grade, section, school day and teaching period. The database enforces one slot per cell and branch-matched references.
- Teacher names and conflicts derive from current teaching assignments. A teacher clash across classes returns 409 and rolls back the save. Reads flag clashes or missing active teachers introduced by assignment changes.
- Saves update only submitted cells. Null clears a cell. The writer locks the branch and affected period rows. An unchanged cell performs no write.
- A period with slots can be re-timed. Removing it returns 409.
- Branch Admins can save. Owners and group admins can read. The existing module and grace rules apply. Teachers gain own-timetable access in R43-C.
- Deploy B1 with `php artisan migrate --force`. No frontend build is required.
