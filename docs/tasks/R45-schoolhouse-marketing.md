# R45 · Schoolhouse marketing website

Tahir approved direct implementation and asked for a written handoff to Claude. The supplied Schoolhouse HTML and screenshot are the design reference.

## Read and touch

- Read the supplied design, public routes, admin platform request handling, and the existing demo-request schema.
- Touch the public web routes, production portal middleware, marketing request controller, marketing Blade/CSS, marketing feature tests, and these progress and decision notes.
- Frontend build: no. The public page ships its own CSS.

## Implementation and Claude handoff

- The Laravel marketing homepage is bound to `schoolhouse.pk`. Sign in links to the existing `admin.taleemfinder.pk` login. The public TaleemFinder directory retains its existing homepage.
- Trial, walkthrough, and general enquiries enter the existing platform Demo Requests queue with status `new` and source `schoolhouse.pk`. The form requires phone because the existing admin and database require it. Platform staff review requests manually.
- The page uses clearly labelled synthetic illustrations. Replace them with approved demo screenshots if supplied. Add public email or WhatsApp details only after the contact information is confirmed.
- Configure the production web server to send `schoolhouse.pk` to the same Laravel public directory, serve it over HTTPS, and redirect `www.schoolhouse.pk` to the apex domain. Keep existing domain virtual hosts and the app URL in place. Use host-only session cookies for the marketing host.
- After deployment, verify the marketing homepage on mobile, submit a synthetic trial request, find it in Platform Management → Demo Requests, and verify both TaleemFinder and Schoolhouse sign-in on their respective hosts.
