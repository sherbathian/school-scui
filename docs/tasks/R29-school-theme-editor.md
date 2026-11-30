# R29 · School theme editing

Add structured homepage settings fields and validate them on save, preserving existing JSON keys. This is the first editor increment of the remaining reusable theme work.

Read and Touch:
- backend/resources/js/pages/Admin/{Directory.jsx,service-fields.js,SchoolHomepageSettings.jsx}
- backend/app/Http/Controllers/Api/AdminServicesController.php
- backend/app/Services/{SchoolHomepage,SchoolThemePalette}.php
- backend/tests/Feature/PublicSchoolSiteTest.php
- docs/PROGRESS.md
- docs/DECISIONS.md

Frontend build: yes.
