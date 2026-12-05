# Codex prompt: R44 SEO and sharing basics

Paste everything below the line into Codex. This is a new task with no brief file yet; you create the brief as part of the work (see Approved files). Sending this is Tahir's approval of the policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Tahir approves the following task on 5 Dec 2026. It covers the public TaleemFinder directory site only (taleemfinder.pk). It is Blade templates, one controller, one middleware and tests: no migration, no new package, no JavaScript, no frontend build.

## Goal

Make directory pages easy for search engines to understand and good-looking when shared on WhatsApp, Facebook and X, without exposing private pages or personal data. Today the layout has only a title, a description and a robots slot: no canonical links, no Open Graph or Twitter tags, no structured data, a robots.txt with no sitemap line, a sitemap with no dates and no city or area pages, and search or filter pages that look indexable.

## Approved policy

**Canonical links**
- Every public directory page outputs one <link rel="canonical"> with an absolute https URL on the host taleemfinder.pk. In production (use the same host rule as ConfigureProductionPortals) always build it on https://taleemfinder.pk regardless of the request host; in other environments use the current host. Build it with route() or a small helper, never from raw user input.
- The canonical URL is the clean path without query parameters. Exception: a page-number parameter for pages 2 and up is kept (self-referencing canonical, for example /schools/islamabad?page=2).
- A page that has any filter or search parameter (q, city, area, sort, view, board, level, has_fees) canonicalises to the clean path (with no page parameter).

**robots meta**
- Directory index and category pages that have any of the filter or search parameters above, or a page-number parameter combined with them, output <meta name="robots" content="noindex, follow">. Clean category, city and area pages (including ?page=N on their own) stay indexable. Pages that already declare noindex keep it. Do not change the 404 behaviour.

**Open Graph and Twitter**
- Every public directory page outputs og:type (website), og:site_name (TaleemFinder), og:title, og:description, og:url (the canonical URL), og:locale (en_PK), and twitter:card, twitter:title and twitter:description. Titles and descriptions equal the page's title and meta description.
- og:image and twitter:image: only when an image exists. For a listing profile use the first approved gallery image (route directory.media), else the logo (route directory.logo), as an absolute URL. Use twitter:card summary_large_image for a gallery image and summary for a logo. Pages without an image get no og:image tag and the card is summary. Do not create or add a default image, and do not hotlink anything external.

**Titles and descriptions**
- Keep seo_title and seo_description overrides exactly as they are. Improve only the fallbacks: a listing profile with no seo_title gets "<name> · <category> in <area or city>" (skip empty parts); with no seo_description use the tagline if present, else a trimmed plain-text slice of the description, else a generic line, all limited to 160 characters with HTML stripped. Index, category, city and area pages get a specific description such as "<n> verified <category> in <location>. Compare fees, boards, facilities and reviews." using the real total, and their title gets " · page N" for page 2 and up. Home, about and contact keep their current titles.

**Structured data (JSON-LD), escaped safely**
- Output each block as <script type="application/ld+json"> with json_encode flags that include JSON_HEX_TAG, JSON_HEX_AMP, JSON_HEX_APOS, JSON_HEX_QUOT, JSON_UNESCAPED_SLASHES and JSON_UNESCAPED_UNICODE, so a name containing </script> cannot break out.
- Listing profile: one School, CollegeOrUniversity or EducationalOrganization object (School for institute_type school, CollegeOrUniversity for college and university types, EducationalOrganization otherwise): name, url (canonical), description (tagline), logo and image (absolute URLs, only if they exist), address as a PostalAddress (streetAddress from address_line, addressLocality from area or city, addressCountry PK) only when an address is displayed on the page, telephone only if the phone is displayed on the page, sameAs with the official website_url only if it is displayed, foundingDate from established_year if present. Never include the email address, enquiry data, reviewer names or anything not visible on the page. Do NOT output aggregateRating or Review markup (the page shows individual reviews but no visible average).
- BreadcrumbList on listing profiles and on index and category pages, matching the visible breadcrumb.
- Home: one Organization object for TaleemFinder (name, url, and logo only if a logo asset exists).
- No other structured data types.

**Sitemap (/sitemap.xml)**
- Keep home, directory, about and contact, and the category pages. Add: the for-schools page, the policy pages, the resource index pages in PublicResourcesController::PAGES, and the city and area category pages (for example /schools/islamabad and /schools/islamabad/<area>) only for combinations that have at least one published listing. Do not add filter, search, saved, compare, account, claim or submission URLs.
- Add <lastmod> (W3C date) for each listing from its updated_at (or published_at if updated_at is unavailable) and for nothing else. Only listings returned by School::publicDirectory() appear; unpublished or hidden listings must never appear. Keep using a cursor so memory stays flat. If the URL count could exceed 50,000, note it under Risks; do not build a sitemap index.

**robots.txt**
- Replace the static public/robots.txt with a host-aware route GET /robots.txt in routes/web.php: on taleemfinder.pk, allow everything and add the line Sitemap: https://taleemfinder.pk/sitemap.xml; on admin.taleemfinder.pk, Disallow: /; on any other host (school subdomains and custom school hostnames), allow everything with no sitemap line. Content type text/plain. Delete public/robots.txt in the same change (a static file would override the route). Do not add Disallow rules for private pages: they rely on noindex, and blocking crawling would hide the noindex tag.

**Admin host**
- In ConfigureProductionPortals, for requests to admin.taleemfinder.pk add the response header X-Robots-Tag: noindex, nofollow. Do not change any other behaviour in that middleware.

**Out of scope:** school website pages and school subdomain pages, creating images or logos, analytics, Search Console setup, hreflang and Urdu pages, AMP, performance work, pagination rel links, review rich snippets, redirects, any change to listings, search behaviour or ranking, migrations, config, packages, JavaScript, legacy finance changes, OTP and phone-only registration.

## Approved files

- backend/resources/views/directory/layout.blade.php (head only: canonical, robots, Open Graph, Twitter, structured-data slots)
- backend/resources/views/directory/seo.blade.php (new partial, optional)
- backend/resources/views/directory/profile.blade.php, index.blade.php and home.blade.php (SEO sections and JSON-LD only; no visual changes)
- backend/resources/views/directory/sitemap.blade.php
- backend/app/Http/Controllers/PublicDirectoryController.php (SEO variables for index and show, sitemap data; no change to queries that decide which listings appear or how they are ordered)
- backend/app/Http/Middleware/ConfigureProductionPortals.php (the header only)
- backend/routes/web.php (the robots route only)
- backend/public/robots.txt (delete)
- backend/tests/Feature/PublicSeoTest.php (new). Update any existing test with an exact assertion on robots.txt, the sitemap or the layout head only to the new exact expected output, keeping it exact, and say which you changed.
- docs/tasks/R44-seo-and-sharing-basics.md (new brief recording this approved policy, Status "Approved by Tahir"), docs/PROGRESS.md and docs/DECISIONS.md
If you need any other file, a migration, a config or a package, stop and ask me.

## Do this

1. Read only the layout, the profile, index, home and sitemap views, PublicDirectoryController, ConfigureProductionPortals and the routes involved. Use grep -n and sed ranges.
2. Branch from current main: r44/seo-and-sharing-basics.
3. Test first (feature tests on the rendered HTML and responses; set the production environment and the taleemfinder.pk host where the rules depend on them). Failing tests for: the canonical URL for the home page, a category page, a city and area page, a page 2, a filtered page and a listing profile (exact URLs, https, taleemfinder.pk, no query on filtered pages); noindex, follow on filtered and search pages and none on clean pages and plain ?page=2; Open Graph and Twitter tags present with the expected values, og:image present only when an image exists and absent otherwise; title and description fallbacks and their length limit, and that seo_title and seo_description overrides win; JSON-LD parses as valid JSON, has the right type for each institute type, contains no email, and omits address, telephone and sameAs when they are not displayed; a listing name containing </script><script>alert(1)</script> and quotes cannot break out of the JSON-LD or the meta tags; breadcrumbs match; no aggregateRating or Review in the output; the sitemap lists the approved page types and city and area pages only when they have listings, carries lastmod for listings, and never includes unpublished or hidden listings, filter URLs or account pages; robots.txt per host (taleemfinder.pk, admin.taleemfinder.pk and another host) and that public/robots.txt no longer exists; X-Robots-Tag noindex, nofollow on admin.taleemfinder.pk responses and absent on taleemfinder.pk; all existing public directory tests still pass. One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 500 changed lines. If you reach it, finish the coherent first part (canonical, robots meta, Open Graph and Twitter, robots.txt, admin header, sitemap), push, and report so structured data can be a second PR.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the docs as above and record the decisions in docs/DECISIONS.md.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs no migration and no frontend rebuild but the deploy script's view cache must be refreshed and public/robots.txt must be gone on the server, that no aggregateRating is emitted, that no default share image exists, and the sitemap size note.

Do not start any other task. No OTP work.
