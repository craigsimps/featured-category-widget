# Close Featured Category Widget after publishing 1.0.2

Owner action only. The plugin is retired, but closure has not been requested or performed by this change. No contact with WordPress.org is authorized here.

1. Review and merge the safety-release PR when satisfied; publish the prepared SVN release using [release.md](release.md).
2. Wait until the directory shows version 1.0.2, the stable ZIP downloads and installs correctly, and an existing 1.0.1 installation receives the update. Confirm that the published readme contains the retirement notice and manual migration instructions. Record the release revision and verification date on issue #1.
3. Read the current [Plugin Developer FAQ: How do I close my plugin?](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/#how-do-i-close-my-plugin). Closure is intended to be permanent, so make this decision only after the safety release is available.
4. Sign in to WordPress.org as `craigsimps`, the plugin owner, and open [Featured Category Widget → Advanced View](https://wordpress.org/plugins/featured-category-widget/advanced/). Scroll to **CLOSE THIS PLUGIN**, read the warning, and use the owner closure control if you decide to proceed. The FAQ provides this self-service route for eligible plugins.
5. If the owner control is unavailable, follow the FAQ's Plugins Team route: Craig sends the request himself to `plugins@wordpress.org` from his WordPress.org account email, identifying `featured-category-widget`, the published 1.0.2 safety release and permanent retirement. The FAQ requires team contact for plugins with more than 10,000 users. Do not send credentials. Reuse an existing case thread if there is one.
6. After closure is confirmed, record the date and confirmation link or reference in issue #1. Only then describe the directory listing as closed.

Closure stops directory downloads and new installations; SVN remains accessible. It does not remove installed widgets or migrate them. Keep the source and migration instructions available, and avoid assuming users can download the safety release after closure. Do not delete SVN tags.
