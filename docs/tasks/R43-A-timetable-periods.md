# R43-A · Timetable periods and school days

Status: Approved by Tahir. Part 1 covers data, API and permissions. Frontend build: no.

- Each branch has one period set for all classes and a configurable list of school days. The default is Monday–Saturday and can be read without persisting a settings row.
- A saved set has 1–12 chronological, non-overlapping periods with unique names, at least one teaching period and 24-hour HH:MM times. Breaks hold no subject. Existing period IDs survive reordering, renaming and time changes.
- GET and PUT `/api/schools/{school}/timetable/setup` read and replace the setup. Saves are atomic and identical submissions perform no writes. Removing a period in use returns 409. The model hook will check slot usage when R43-B adds slots.
- Timetable depends on Academic setup and defaults on where entitled. Starter, Growth, Standard, Custom and Trial receive the module. Other subscription plans require a plan entitlement or an active subscription grant. Grace allows reads only.
- Branch Admins manage. Owners and group admins can view, with writes available to an owner who also holds the Branch Admin role. Other roles have no setup access. Setup has no audit or history.

Part 2 adds the setup screen. R43-B adds class slots and clash checks. R43-C adds teacher timetable and printing.
