# Featured Category Widget 1.0.2 safety release

Issue: https://github.com/craigsimps/featured-category-widget/issues/1

Scope is limited to the assessed security and compatibility defects and retirement documentation. Execute directly on `release/1.0.2`; no merge, SVN commit or contact with WordPress.org.

- Establish failing integration regressions on WordPress 7.1.5/PHP 8 and record Plugin Check/PHPCS baselines.
- Protect AJAX with nonce, widget-edit capability and visible public taxonomy checks; keep internal form rendering independent of POST data and correct PHP 8 option assembly.
- Validate saved settings and render-time terms/links, escape each output context, invalidate cache on settings and term changes, and scope/version assets and translation loading.
- Add reproducible CI, run all regressions and WordPress coding standards, check the runtime release with Plugin Check, and smoke-test the widget UI/front end.
- Document retirement, manual core-block replacement, release command and closure route. Prepare SVN trunk and copied 1.0.2 tag; review the complete diff and record evidence in the PR.

Review focus: deny missing/invalid nonces and users without permissions; reject private/restricted/unregistered taxonomies and malformed request values; deleted/invalid terms and failed links must produce no broken output; legacy field values must be escaped; settings changes must not reuse stale cached HTML. Tests cover each case, including successful public category rendering and AJAX.
