# Public content and agent interfaces

## Published architecture

`index.php` serves substantial HTML for every public French and English route. The existing JavaScript templates are compiled into `public-content/pages.json.gz` at build time. PHP adds each page’s metadata, canonical and language alternates, JSON-LD and discovery headers. JavaScript progressively enhances the existing HTML, preserving the forms, navigation and training selection.

Testimonials are fetched and rendered on the server for each request. Editing or hiding a testimonial in the existing back-office therefore affects raw HTML and Markdown immediately, without rebuilding. A backend failure does not fall back to an outdated published testimonial. Public image overrides are applied without starting an administrator session. Public testimonial reads have a five-second timeout, so a slow backend cannot hold the whole page for the longer timeout used by private submissions.

There are 46 public canonical pages, all listed in `sitemap.xml` with French/English alternates. The homepage, services, course programmes, experts, leadership, testimonials, contact and basic legal-information pages are included. Administrators, candidate records, CVs and form-processing endpoints are not published through these interfaces.

## Discovery

- `/robots.txt`: `Content-Signal: search=yes, ai-train=no`, public crawling policy and the canonical sitemap location.
- `/sitemap.xml`: the complete public route list.
- `/llms.txt`: a title, summary and Markdown links to the public site and agent resources.
- `Accept: text/markdown`: negotiates a Markdown representation of a public page; quality weights are respected. `/index.md`, `/en/index.md` and `<page>.md` are explicit alternates.
- `Link`, `Vary: Accept`, `Content-Language`, canonical and ETag headers distinguish representations and identify resources.
- Missing routes return HTTP 404 and a noindex response. The former catch-all 200 shell is removed.

## Structured data and identity

Every page exposes Organization, WebSite and WebPage (or AboutPage, ContactPage, CollectionPage) nodes. BreadcrumbList, Service and Course nodes describe the corresponding content. There are no fabricated review ratings, physical headquarters or social profiles. The company’s public name, logo, e-mail and areas served are included, and the homepage has a real mailto link.

**User-approved deferral:** official external profiles and detailed legal registration/address information were not supplied. `sameAs` is therefore omitted. The legal-information pages contain confirmed public facts only; they do not invent a company form, registered office or registration number.

## WebMCP

`assets/agent-tools.js` registers four read-only tools where native WebMCP is available, using `document.modelContext` with a legacy `navigator.modelContext` fallback. Registration handles its asynchronous lifecycle, cancellation and restoration from the browser’s back-forward cache. Browsers without the experimental API continue to use the normal site; no fake WebMCP polyfill is installed.

The tools search public pages, read a public page, list training programmes and return public contact information. The definitions in `public-content/tools.json` are shared with the MCP endpoint. These tools cannot submit an application, send a message, download a CV or read administration data.

## Remote MCP

`POST /mcp` implements stateless JSON-RPC over the Streamable HTTP transport, negotiating protocol `2025-11-25`. It supports initialize, ping, tools/list, tools/call, resources/list, resources/templates/list and resources/read. Valid notifications receive 202 with no body. GET returns 405 because this server does not offer an SSE stream. The protocol does not require a persistent session ID.

Only allowlisted public routes can be read. Origin headers are validated, request bodies and arguments are bounded, unknown fields are rejected, and no external URL is fetched from a tool argument. The endpoint is deliberately public and read-only, with no connection to candidate or training-registration records. The only live backend read is the existing public testimonials action.

`/.well-known/mcp/server-card.json` is a truthful discovery card for this endpoint. `/mcp/server-card` and the compatibility well-known paths return the same card. The current experimental Server Card schema is followed, with legacy discovery fields retained for SEP-1649 consumers. Identity and capabilities match initialization. The card is also available as `mcp://server-card.json` through resources/read.

WebMCP and Server Cards are evolving interfaces; this implementation uses the verified current shape rather than assuming the older audit examples remain current.

## Rebuild

PHP and the generated content are sufficient on Hostinger; Node and Chromium are build-time tools only.

```sh
npm ci --prefix tools
npm exec --prefix tools -- playwright install chromium
python3 tools/build-public-content.py
python3 tests/verify-public-build.py
python3 tests/run-public-agent-checks.py
```

Set `ARI_CHROMIUM` to a locally installed Chromium executable when needed. Set `ARI_PHP` when the test PHP executable is not named `php`. Rebuild whenever the public JavaScript templates or training data change; source fingerprints in `build-info.json` and the CI check catch stale snapshots. Do not use production candidate data in build fixtures.

## Validation

Local checks cover all 46 HTML pages and Markdown alternates, sitemap and robots parsing, one H1 per page, titles/descriptions/canonicals, nine structured-data types, conditional requests, real 404s, input and Origin rejection, and MCP operations. Dynamic tests verify immediate testimonial editing/hiding and fail-closed rendering. Browser tests cover desktop and mobile with JavaScript enabled and disabled, existing candidate-form preparation, training selection and mobile navigation. Native WebMCP registration and execution were tested in compatible Chromium, plus compatibility tests for both API locations.

The Server Card was also validated against the experimental extension’s JSON Schema. SameAs and missing statutory identity data are intentionally not counted as completed.

## Primary references

- [Content Signals](https://developers.cloudflare.com/bots/additional-configurations/managed-robots-txt/)
- [llms.txt format](https://llmstxt.org/)
- [MCP Streamable HTTP](https://modelcontextprotocol.io/specification/2025-11-25/basic/transports)
- [Original SEP-1649](https://github.com/modelcontextprotocol/modelcontextprotocol/issues/1649)
- [Current experimental Server Cards](https://github.com/modelcontextprotocol/ext-server-card)
- [WebMCP API changes](https://developer.chrome.com/docs/ai/webmcp/updates)
