=== AGFO UI ===
Requires at least: 6.5
Requires PHP: 7.4
Stable tag: 1.9.2
License: GPL-2.0-or-later

Shared admin look for the AGFOCERT Flow ecosystem ("Konsol · Beyaz").

== Usage ==
Nothing changes after activation. AGFOCERT Flow turns the look on with its Options > "Yeni arayüz" switch.
A consumer plugin hooks these filters:

* agfo_ui_screen (bool) - use AGFO UI on the current screen.
* agfo_ui_adapters (array) - adapter keys, loaded from assets/css/adapters/{key}.css.
* agfo_ui_nav_items (array) - top navigation items (key, label, url, pages[], match, count, children[]).
* agfo_ui_brand (array) - label, url.
* agfo_ui_nav_side (string) - links at the right end of the navigation bar.
* agfo_ui_footer_text (string) - footer version line.

All rules are scoped to body.agfo-ui-v2. Shared component classes use the agfoui- prefix.

== Fonts ==
IBM Plex Sans and IBM Plex Mono, SIL Open Font License 1.1 (assets/fonts/OFL.txt).

== Interface language ==
English is the default; each user can switch to Turkish with EN | TR (top navigation) or the admin bar.
Dictionary: languages/dictionary.php and dictionary.js, pairs of [English, Turkish] plus optional aliases.
Patterns: {x} = translated part, {n} = number kept. Mark any element with data-agfoui-noi18n or .agfoui-keep to exclude it.
Filters: agfo_ui_lang, agfo_ui_lang_domains, agfo_ui_lang_is_screen.
