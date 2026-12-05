# R43-C · Teacher timetable and printing

Status: Approved by Tahir. C1 covers API access and print routes. C2 adds the screens and print buttons.

- Teachers with an active staff link and enabled Timetable can read only their own slots for a branch session. The API includes their assigned active sessions for the session picker. Teachers receive no generic timetable permission or write access.
- Branch Admins, owners and group admins with timetable permission can read staff choices for a session and print a class or teacher timetable. Teachers can print only their own timetable.
- Print pages use A4 landscape, escaped text, and private no-store responses. They do not write data.
- C1 requires no migration or frontend build.
