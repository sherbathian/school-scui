# R44 · SEO and sharing basics

Status: Approved by Tahir. Merged in PR #113. Frontend build: no.

## Scope

TaleemFinder public directory. Canonicals use the production directory host, discard filters, and retain clean pagination from page two. Filtered directory results request no indexing while keeping links crawlable. Existing private page robots declarations are preserved.

Open Graph and Twitter metadata use the page title, description and canonical URL. Profiles share an available approved gallery photo first, then an available published logo. Other pages omit image tags. The verified listing profile has escaped organization and breadcrumb structured data, the directory has breadcrumb data, and the home page identifies TaleemFinder. Structured data contains visible business information only and adds no review or aggregate rating markup.

The sitemap includes public directory and resource pages, occupied city and area category URLs, and only active verified published profiles. Listing dates come from the last update or publication. Robots rules are host-aware and the admin host returns a noindex response header.

## Validation

Use rendered HTML and response tests for canonical links, filter indexing, share metadata, structured data and escaping, sitemap visibility and host-aware robots rules. No migration or frontend build. Refresh production view cache and remove the former static robots file during deployment. Review sitemap size if it approaches 50,000 URLs.
