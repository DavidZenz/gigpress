# Phase 11 implementation research

## Discovery and packaging

WordPress derives [the host hook](https://developer.wordpress.org/reference/hooks/update_plugins_hostname/) from Update URI. Check both the plugin file and the exact URI. [Core](https://developer.wordpress.org/reference/functions/wp_update_plugins/) can skip checks on short intervals or if WordPress.org is unreachable. Scope manual refresh to the authorized Updates screen. Cache normalized outcomes in a [network transient](https://developer.wordpress.org/reference/functions/set_site_transient/) for 12 hours on success and a shorter interval on errors.

Use the [latest published GitHub release](https://docs.github.com/en/rest/releases/releases#get-the-latest-release) and exactly one complete upload each of the ZIP and its manifest. Check [asset digests and sizes](https://docs.github.com/en/rest/releases/assets) and use only canonical URLs constructed from the expected repository and numeric version. Use [safe HTTP](https://developer.wordpress.org/reference/functions/wp_safe_remote_get/) with finite time and byte limits and a product-only user agent. The existing [packager](../../../../tools/package-release.py) can derive minimum versions from the same header as the ZIP.

## Installation

The pinned WordPress 7.1.5 source passes the plugin filename for single and bulk upgrades. Only single upgrades consistently include type and action. The [pre-download hook](https://developer.wordpress.org/reference/hooks/upgrader_pre_download/) can stop replacement or return a verified local file for [the core upgrader](https://developer.wordpress.org/reference/classes/plugin_upgrader/upgrade/). Bind the offer to its ZIP digest with a non-downloadable reference to avoid a cached remote ZIP bypassing verification if GigPress is unloaded. Verify the archive and header before core starts installation. Use WordPress's bundled ZIP reader and header parser. Allow manual ZIP uploads to proceed through the regular install action.

## Validation Architecture

Build isolated candidate and next-version ZIPs. Start a disposable site with the real 2.4.5 installation archive and mock only outbound release responses. Exercise the native Plugins screen with Chromium and verify durable state independently after replacement. Test a network-active installation, an inactive plugin, other GitHub plugins, WordPress.org failure and GitHub failure. [GitHub immutability](https://docs.github.com/en/code-security/concepts/supply-chain-security/immutable-releases) is a Phase 12 publication decision. The checksum alone trusts the GitHub release publisher.
