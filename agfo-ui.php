<?php
/**
 * Plugin Name:       AGFO UI
 * Plugin URI:        https://agfocert.com
 * Description:       Shared admin look and interface language for the AGFOCERT Flow ecosystem ("Konsol · Beyaz"): self-hosted IBM Plex fonts, design tokens, shared components, top navigation, per-plugin style adapters and the English / Turkish interface dictionary. Does nothing by itself; a consumer plugin (AGFOCERT Flow) turns it on per screen.
 * Version:           1.15.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            AGFOCERT
 * Author URI:        https://agfocert.com
 * License:           GPL-2.0-or-later
 * Text Domain:       agfo-ui
 * Revision:          1.14.0 - Domain Center theme family: two more variants, Domain Center Yeşil (dark green → navy, emerald active item) and Domain Center Turuncu (orange → navy, amber active item).
 * Revision:          1.13.0 - Theme "Domain Center" (AGFO Domain Center colours: blue-violet bands, coral active item); Görünüm link follows the EN / TR language.
 * Revision:          1.15.0 - Canlı temalar (Canlı Mor, Fuşya, Turkuaz, Mercan, Gün Batımı, Okyanus, Elektrik); Menü Düzenle: grupları ve Flow sayfalarını gizle, sırala, yeniden adlandır, taşı, ekle.
 * Revision:          1.12.0 - Görünüm: Arayüz (Yeni / Klasik) so the new look can always be switched back on; Menü (Üst / Sol) with a left panel of collapsible groups for every theme; slim themed scrollbars.
 * Revision:          1.11.0 - Görünüm: "Sor / Bilgi İste düğmesi" switch for the floating Flow Communication button. Dark themes: neutral surfaces detected by colour chroma (slate greys included); dark coloured text and links turn into the light status colours.
 * Revision:          1.10.1 - Dark themes: overrides also generated from Flow-family plugin styles (Flow pages, CAPA, Intake Review, Invoice, Calendar, Communication, Neo); cards, filter bars and timelines follow the dark surface; tinted badges keep their colour.
 * Revision:          1.10.0 - Ten themes (six light: Taş, Beyaz, Krem, Zeytin, Deniz, Lavanta; four dark: Gece, Lacivert, Orman, Kömür) on one shared colour layer; Görünüm screen picks the theme and whether the top bar stays sticky; the top bar sits at the very top when the WordPress toolbar is hidden.
 * Revision:          1.9.2 - Dictionary: Flow Satisfaction Survey screen (Flow 54.29.0; 2543 pairs).
 * Revision:          1.9.1 - Dictionary: Audit Log 1.7.0 (Data Quality, Audit History in the Personnel record, competence, audit type labels; 2448 pairs).
 * Revision:          1.9.0 - Audit Log joins the interface language: agfo-flow-audit-log text domain and dictionary (Audit Log 1.6.0; 2362 pairs).
 * Revision:          1.8.9 - Dictionary: Intake Review scope picker (2.9.0; 2230 pairs).
 * Revision:          1.8.8 - Dictionary: Role column (Flow 54.25; 2227 pairs).
 * Revision:          1.8.7 - Dictionary: My Jobs list filters (Flow 54.24; 2226 pairs).
 * Revision:          1.8.6 - Dictionary: Job-steps-only message (Flow 54.23; 2222 pairs).
 * Revision:          1.8.5 - Dictionary: applications for job-scoped accounts (Flow 54.22; 2221 pairs).
 * Revision:          1.8.4 - Dictionary: assignment record and rotation exception (Flow 54.21; 2219 pairs).
 * Revision:          1.8.3 - Dictionary: My Jobs screen (Flow 54.20; 2212 pairs).
 * Revision:          1.8.2 - Dictionary: job-role access messages and Audit Assignment independence / auditor rotation (Flow 54.18.0, 54.19.0; 2195 pairs).
 * Revision:          1.8.1 - Dictionary: My Profile screen (personnel record, education, diploma, received trainings, standard authorizations) and auditor access messages (2184 pairs).
 * Revision:          1.8.0 - Theme "Taş" (Konsol soft 5) added and made the default: warm stone canvas, stone top band, stone-brown accent, stone table headers, tinted status pills, bar-shaped step marks. "Beyaz" stays available (admin bar: Tema, administrators only; option agfo_ui_theme, filter agfo_ui_theme).
 * Revision:          1.5.0 - Faz 6: public Neo application form adapter (scoped to the form, front end, only while Flow's switch is on).
 * Revision:          1.4.0 - Faz 5: Flow Communication (launcher, side panel, admin pages) and BRCGS Certificate admin adapters; certificate preview, templates and PDF untouched; certificate screens join the Flow shell under Audit.
 * Revision:          1.3.0 - Faz 4: Invoice Manager and Calendar adapters (document previews and printed templates untouched).
 * Revision:          1.2.0 - Faz 3: Intake Review and CAPA adapters; adapters are picked by page slug inside AGFO UI.
 * Revision:          1.1.0 - Faz 2: Flow step screens (Application detail, Quotation, Application Edit/Review, Certification Records, Contract, Job steps, BRCGS Audit Report, Records, Options) — flat white workspaces, one-level cards, notes as colored text, Flow palette variables bridged to AGFO UI. Token prefix renamed to --agfoui- (no clash with Flow's --agfo-ui-*).
 * Revision:          1.0.0 - First release: tokens, fonts, shell (top navigation, white canvas, footer version line), shared components and adapter files for Flow, Intake Review, CAPA, Invoice, Calendar, Communication, BRCGS Certificate and Neo.
 *
 * Consumer contract (filters):
 *   agfo_ui_screen      (bool)   true when the current admin screen should use AGFO UI.
 *   agfo_ui_adapters    (array)  adapter keys to load from assets/css/adapters/{key}.css.
 *   agfo_ui_nav_items   (array)  top navigation items: key, label, url, pages[] (page slugs that mark it active),
 *                                optional match (callable), count (int), children[] (same shape, rendered as sub-tabs).
 *   agfo_ui_brand       (array)  label, url.
 *   agfo_ui_nav_side    (string) HTML printed at the right end of the navigation bar (already escaped by the consumer).
 *   agfo_ui_footer_text (string) footer version line.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'AGFO_UI_VERSION', '1.15.0' );
define( 'AGFO_UI_FILE', __FILE__ );
define( 'AGFO_UI_URL', plugin_dir_url( __FILE__ ) );
define( 'AGFO_UI_PATH', plugin_dir_path( __FILE__ ) );

/** Public version helper; consumers test function_exists( 'agfo_ui_version' ). */
function agfo_ui_version() {
    return AGFO_UI_VERSION;
}

/** Whether the current admin request is an AGFO UI screen. Cached per request. */
function agfo_ui_is_screen() {
    static $cached = null;
    if ( null !== $cached ) {
        return $cached;
    }
    if ( ! is_admin() || wp_doing_ajax() ) {
        $cached = false;
        return $cached;
    }
    $cached = (bool) apply_filters( 'agfo_ui_screen', false );
    return $cached;
}

/** Current admin page slug (admin.php?page=...). */
function agfo_ui_current_page() {
    return isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/** File-time based asset version so CSS edits are never stuck in browser caches. */
function agfo_ui_asset_ver( $rel ) {
    $path = AGFO_UI_PATH . ltrim( $rel, '/' );
    return file_exists( $path ) ? AGFO_UI_VERSION . '.' . filemtime( $path ) : AGFO_UI_VERSION;
}

/** Register the shared styles so other plugins can declare them as dependencies. */
function agfo_ui_register_assets() {
    wp_register_style( 'agfo-ui-fonts', AGFO_UI_URL . 'assets/css/fonts.css', array(), agfo_ui_asset_ver( 'assets/css/fonts.css' ) );
    wp_register_style( 'agfo-ui-tokens', AGFO_UI_URL . 'assets/css/tokens.css', array( 'agfo-ui-fonts' ), agfo_ui_asset_ver( 'assets/css/tokens.css' ) );
    wp_register_style( 'agfo-ui-components', AGFO_UI_URL . 'assets/css/components.css', array( 'agfo-ui-tokens' ), agfo_ui_asset_ver( 'assets/css/components.css' ) );
    wp_register_style( 'agfo-ui-shell', AGFO_UI_URL . 'assets/css/shell.css', array( 'agfo-ui-components' ), agfo_ui_asset_ver( 'assets/css/shell.css' ) );
}
add_action( 'admin_init', 'agfo_ui_register_assets', 1 );

/** Enqueue last, after every consumer stylesheet, so the shared layer wins the cascade. */
function agfo_ui_enqueue_assets() {
    if ( ! agfo_ui_is_screen() ) {
        return;
    }
    if ( ! wp_style_is( 'agfo-ui-fonts', 'registered' ) ) {
        agfo_ui_register_assets();
    }
    wp_enqueue_style( 'agfo-ui-shell' );
    $adapters = (array) apply_filters( 'agfo_ui_adapters', array() );
    foreach ( array_unique( array_map( 'sanitize_key', $adapters ) ) as $key ) {
        $rel = 'assets/css/adapters/' . $key . '.css';
        if ( '' === $key || ! file_exists( AGFO_UI_PATH . $rel ) ) {
            continue;
        }
        wp_enqueue_style( 'agfo-ui-adapter-' . $key, AGFO_UI_URL . $rel, array( 'agfo-ui-shell' ), agfo_ui_asset_ver( $rel ) );
    }
}
add_action( 'admin_enqueue_scripts', 'agfo_ui_enqueue_assets', 999 );

/** 1.2.0: companion screens load their own adapter by page slug (adapters live here, so consumers need no change). */
function agfo_ui_page_adapters( $adapters ) {
    if ( ! agfo_ui_is_screen() ) {
        return $adapters;
    }
    $page  = agfo_ui_current_page();
    $exact = array(
        'agfo-flow-intake-review' => 'intake-review',
        'agfo-capa'               => 'capa',
        'agfo-capa-settings'      => 'capa',
        'agfo-flow-calendar'      => 'calendar',
        'brcgs-cert'              => 'certificate',
        'agfo-tablo-ayarlari'     => 'certificate',
    );
    // 1.4.0: the Flow Communication launcher and side panel are present on every AGFO UI screen.
    $adapters[] = 'communication';
    if ( isset( $exact[ $page ] ) ) {
        $adapters[] = $exact[ $page ];
    }
    $prefixes = array( 'agfo-invoice' => 'invoice', 'agfo-sevda' => 'invoice', 'agfo-calendar' => 'calendar', 'flow-communication' => 'communication' );
    foreach ( $prefixes as $prefix => $key ) {
        if ( 0 === strpos( $page, $prefix ) ) {
            $adapters[] = $key;
        }
    }
    return $adapters;
}
add_filter( 'agfo_ui_adapters', 'agfo_ui_page_adapters', 20 );

/** 1.4.0: BRCGS Certificate Generator screens join the Flow shell when the Flow switch is on (Flow exposes this filter). */
function agfo_ui_certificate_screens( $on, $page ) {
    return in_array( $page, array( 'brcgs-cert', 'agfo-tablo-ayarlari' ), true ) ? true : $on;
}
add_filter( 'agfo_flow_ui_v2_is_screen', 'agfo_ui_certificate_screens', 10, 2 );

/** 1.4.0: certificate screens highlight "Audit" in the top navigation (certification is the last Job step). */
function agfo_ui_nav_certificate_under_audit( $items ) {
    foreach ( (array) $items as $i => $item ) {
        if ( is_array( $item ) && 'audit' === ( $item['key'] ?? '' ) ) {
            $previous = $item['match'] ?? null;
            $pages    = (array) ( $item['pages'] ?? array() );
            $items[ $i ]['match'] = function( $page ) use ( $previous, $pages ) {
                if ( in_array( $page, array( 'brcgs-cert', 'agfo-tablo-ayarlari' ), true ) ) {
                    return true;
                }
                return is_callable( $previous ) ? (bool) call_user_func( $previous, $page ) : in_array( $page, $pages, true );
            };
        }
    }
    return $items;
}
add_filter( 'agfo_ui_nav_items', 'agfo_ui_nav_certificate_under_audit', 20 );

/** 1.5.0: public Neo application form — a light adapter on the front end while Flow's "Yeni arayüz" switch is on.
 *  Scoped to #agfo-afneo-application-form; the theme around it is untouched. Filter agfo_ui_public_neo can turn it off. */
function agfo_ui_enqueue_public_neo() {
    if ( is_admin() || ! wp_style_is( 'agfo-afneo-style', 'enqueued' ) ) {
        return;
    }
    $on = function_exists( 'agfo_flow_ui_v2_enabled' ) && agfo_flow_ui_v2_enabled();
    if ( ! apply_filters( 'agfo_ui_public_neo', $on ) ) {
        return;
    }
    wp_enqueue_style( 'agfo-ui-fonts', AGFO_UI_URL . 'assets/css/fonts.css', array(), agfo_ui_asset_ver( 'assets/css/fonts.css' ) );
    wp_enqueue_style( 'agfo-ui-adapter-neo', AGFO_UI_URL . 'assets/css/adapters/neo.css', array( 'agfo-afneo-style', 'agfo-ui-fonts' ), agfo_ui_asset_ver( 'assets/css/adapters/neo.css' ) );
}
add_action( 'wp_enqueue_scripts', 'agfo_ui_enqueue_public_neo', 50 );

/** Body marker; every AGFO UI rule is scoped to it. */
function agfo_ui_body_class( $classes ) {
    if ( agfo_ui_is_screen() ) {
        $classes .= ' agfo-ui-v2';
    }
    return $classes;
}
add_filter( 'admin_body_class', 'agfo_ui_body_class', 99 );

/** Whether a nav item (or one of its children) is the current screen. */
function agfo_ui_nav_item_is_active( $item, $page ) {
    if ( isset( $item['match'] ) && is_callable( $item['match'] ) ) {
        return (bool) call_user_func( $item['match'], $page );
    }
    if ( in_array( $page, (array) ( $item['pages'] ?? array() ), true ) ) {
        return true;
    }
    foreach ( (array) ( $item['children'] ?? array() ) as $child ) {
        if ( is_array( $child ) && agfo_ui_nav_item_is_active( $child, $page ) ) {
            return true;
        }
    }
    return false;
}

/** Top navigation, printed at the top of #wpcontent on AGFO UI screens. */
function agfo_ui_render_nav() {
    if ( ! agfo_ui_is_screen() ) {
        return;
    }
    $items = (array) apply_filters( 'agfo_ui_nav_items', array() );
    if ( ! $items ) {
        return;
    }
    $page  = agfo_ui_current_page();
    $brand = wp_parse_args( (array) apply_filters( 'agfo_ui_brand', array() ), array( 'label' => 'AGFOCERT', 'url' => admin_url() ) );
    $active_item = null;
    foreach ( $items as $item ) {
        if ( is_array( $item ) && agfo_ui_nav_item_is_active( $item, $page ) ) {
            $active_item = $item;
            break;
        }
    }

    echo '<nav class="agfoui-nav" aria-label="' . esc_attr__( 'AGFO navigation', 'agfo-ui' ) . '"><div class="agfoui-nav__bar">';
    echo '<a class="agfoui-nav__brand" href="' . esc_url( $brand['url'] ) . '"><span class="agfoui-nav__mark" aria-hidden="true"></span>' . esc_html( $brand['label'] ) . '</a>';
    echo '<ul class="agfoui-nav__items">';
    foreach ( $items as $item ) {
        if ( ! is_array( $item ) || empty( $item['label'] ) || empty( $item['url'] ) ) {
            continue;
        }
        $is_active = ( $item === $active_item );
        $count     = isset( $item['count'] ) ? absint( $item['count'] ) : 0;
        echo '<li><a class="agfoui-nav__link' . ( $is_active ? ' is-active' : '' ) . '" href="' . esc_url( $item['url'] ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['label'] );
        if ( $count > 0 ) {
            echo '<span class="agfoui-nav__count">' . esc_html( number_format_i18n( $count ) ) . '</span>';
        }
        echo '</a></li>';
    }
    echo '</ul>';
    $side = (string) apply_filters( 'agfo_ui_nav_side', '' );
    if ( '' !== $side ) {
        echo '<div class="agfoui-nav__side">' . wp_kses_post( $side ) . '</div>';
    }
    echo '</div>';

    $children = is_array( $active_item ) ? (array) ( $active_item['children'] ?? array() ) : array();
    if ( $children ) {
        echo '<div class="agfoui-subnav">';
        foreach ( $children as $child ) {
            if ( ! is_array( $child ) || empty( $child['label'] ) || empty( $child['url'] ) ) {
                continue;
            }
            $child_active = agfo_ui_nav_item_is_active( $child, $page );
            echo '<a class="' . ( $child_active ? 'is-active' : '' ) . '" href="' . esc_url( $child['url'] ) . '"' . ( $child_active ? ' aria-current="page"' : '' ) . '>' . esc_html( $child['label'] ) . '</a>';
        }
        echo '</div>';
    }
    echo '</nav>';
}
add_action( 'in_admin_header', 'agfo_ui_render_nav', 5 );

/** Footer: one quiet version line at the bottom instead of a header strip. */
function agfo_ui_footer_text( $text ) {
    if ( ! agfo_ui_is_screen() ) {
        return $text;
    }
    $line = (string) apply_filters( 'agfo_ui_footer_text', 'AGFO UI ' . AGFO_UI_VERSION );
    return esc_html( $line );
}
add_filter( 'admin_footer_text', 'agfo_ui_footer_text', 99 );

function agfo_ui_footer_update( $text ) {
    return agfo_ui_is_screen() ? '' : $text;
}
add_filter( 'update_footer', 'agfo_ui_footer_update', 99 );

/* ========================================================================
 * 1.6.0 — Interface language (English default, Turkish option), per user.
 * One dictionary (languages/dictionary.php, rows of [English, Turkish, ...aliases]; served to the browser via admin-ajax since 1.7.0) serves every ecosystem package:
 *  - gettext calls in the ecosystem text domains are translated on the server;
 *  - text written directly in markup is translated in the browser by exact match (assets/js/i18n.js).
 * User data (field values, textareas, editable areas), documents and certificate previews are never translated.
 * Works in both the classic and the new look.
 * ===================================================================== */

define( 'AGFO_UI_LANG_META', 'agfo_ui_lang' );

/** Current user's interface language: 'en' (default) or 'tr'. */
function agfo_ui_lang() {
    static $lang = null;
    if ( null !== $lang ) {
        return $lang;
    }
    if ( ! did_action( 'set_current_user' ) ) {
        return 'en'; // user not known yet; not cached
    }
    $saved = is_user_logged_in() ? (string) get_user_meta( get_current_user_id(), AGFO_UI_LANG_META, true ) : '';
    $lang  = ( 'tr' === $saved ) ? 'tr' : 'en';
    $lang  = ( 'tr' === apply_filters( 'agfo_ui_lang', $lang ) ) ? 'tr' : 'en';
    return $lang;
}

/** Text domains of the ecosystem packages. */
function agfo_ui_lang_domains() {
    return (array) apply_filters( 'agfo_ui_lang_domains', array( 'agfocert-flow', 'agfo-flow-intake-review', 'flow-communication', 'agfo-flow-capa', 'agfo-invoice', 'agfo-calendar', 'agfo-brcgs-certificate', 'agfo-ui', 'agfo-application-form-neo', 'agfo-flow-audit-log' ) ); // 1.9.0: + AGFO Flow Audit Log.
}

/** Ecosystem admin screens (same list as the new look; independent of the look switch). */
function agfo_ui_lang_is_screen() {
    static $cached = null;
    if ( null !== $cached ) {
        return $cached;
    }
    if ( ! is_admin() || wp_doing_ajax() ) {
        return false;
    }
    $page = agfo_ui_current_page();
    if ( '' === $page ) {
        return false;
    }
    if ( function_exists( 'agfo_flow_ui_v2_is_screen' ) ) {
        $on = (bool) agfo_flow_ui_v2_is_screen( $page );
    } else {
        $on = ( 0 === strpos( $page, 'agfo' ) || 0 === strpos( $page, 'flow-communication' ) || 'brcgs-cert' === $page );
    }
    $on = (bool) apply_filters( 'agfo_ui_lang_is_screen', $on, $page );
    if ( did_action( 'admin_init' ) ) {
        $cached = $on; // Flow's page list is complete only after the admin menu is built (admin_init runs after it).
    }
    return $on;
}

/** Dictionary map for the current language: source text => text in the user's language. */
function agfo_ui_lang_map() {
    static $map = null;
    if ( null !== $map ) {
        return $map;
    }
    $map  = array();
    $file = AGFO_UI_PATH . 'languages/dictionary.php';
    $rows = file_exists( $file ) ? include $file : array();
    $lang = agfo_ui_lang();
    foreach ( (array) $rows as $row ) {
        if ( ! is_array( $row ) || empty( $row[0] ) || empty( $row[1] ) ) {
            continue;
        }
        if ( 'en' === $lang ) {
            $map[ $row[1] ] = $row[0];
        } else {
            $map[ $row[0] ] = $row[1];
        }
        // aliases: mixed or legacy source texts that mean the same thing
        for ( $k = 2, $c = count( $row ); $k < $c; $k++ ) {
            if ( '' !== (string) $row[ $k ] ) {
                $map[ $row[ $k ] ] = ( 'en' === $lang ) ? $row[0] : $row[1];
            }
        }
    }
    return $map;
}

function agfo_ui_lang_translate( $text ) {
    $map = agfo_ui_lang_map();
    return isset( $map[ $text ] ) ? $map[ $text ] : $text;
}

/** Server side: gettext output of the ecosystem domains. */
function agfo_ui_lang_gettext( $translation, $text, $domain ) {
    static $domains = null;
    if ( null === $domains ) {
        $domains = array_flip( agfo_ui_lang_domains() );
    }
    if ( ! isset( $domains[ $domain ] ) || ! did_action( 'set_current_user' ) || ! agfo_ui_lang_is_screen() ) {
        return $translation;
    }
    return agfo_ui_lang_translate( $translation );
}
function agfo_ui_lang_gettext_ctx( $translation, $text, $context, $domain ) {
    return agfo_ui_lang_gettext( $translation, $text, $domain );
}
function agfo_ui_lang_ngettext( $translation, $single, $plural, $number, $domain ) {
    return agfo_ui_lang_gettext( $translation, $single, $domain );
}
add_filter( 'gettext', 'agfo_ui_lang_gettext', 20, 3 );
add_filter( 'gettext_with_context', 'agfo_ui_lang_gettext_ctx', 20, 4 );
add_filter( 'ngettext', 'agfo_ui_lang_ngettext', 20, 5 );

/** Browser side: markup text. */
function agfo_ui_lang_enqueue() {
    if ( ! agfo_ui_lang_is_screen() ) {
        return;
    }
    // The browser dictionary is served from languages/dictionary.php (single source), cached by the file's modification time.
    $dict_url = add_query_arg( array( 'action' => 'agfo_ui_dict', 'v' => agfo_ui_asset_ver( 'languages/dictionary.php' ) ), admin_url( 'admin-ajax.php' ) );
    wp_enqueue_script( 'agfo-ui-i18n-dict', $dict_url, array(), null, true );
    wp_enqueue_script( 'agfo-ui-i18n', AGFO_UI_URL . 'assets/js/i18n.js', array( 'agfo-ui-i18n-dict' ), agfo_ui_asset_ver( 'assets/js/i18n.js' ), true );
    wp_add_inline_script( 'agfo-ui-i18n-dict', 'window.AGFO_UI_LANG=' . wp_json_encode( array( 'lang' => agfo_ui_lang() ) ) . ';', 'before' );
}
add_action( 'admin_enqueue_scripts', 'agfo_ui_lang_enqueue', 998 );

/** Browser dictionary: window.AGFO_UI_I18N built from languages/dictionary.php; long-lived cache, busted by the version parameter. */
function agfo_ui_lang_dict_js() {
    $file = AGFO_UI_PATH . 'languages/dictionary.php';
    $rows = file_exists( $file ) ? include $file : array();
    $rows = array_values( array_filter( (array) $rows, 'is_array' ) );
    nocache_headers();
    header_remove( 'Cache-Control' );
    header_remove( 'Expires' );
    header_remove( 'Pragma' );
    header( 'Content-Type: application/javascript; charset=utf-8' );
    header( 'Cache-Control: private, max-age=31536000, immutable' );
    echo '/* AGFO UI interface dictionary */window.AGFO_UI_I18N=' . wp_json_encode( $rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';';
    exit;
}
add_action( 'wp_ajax_agfo_ui_dict', 'agfo_ui_lang_dict_js' );

/** Language switch URL. */
function agfo_ui_lang_switch_url( $lang ) {
    $back = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : admin_url();
    return wp_nonce_url( admin_url( 'admin-post.php?action=agfo_ui_set_lang&lang=' . rawurlencode( $lang ) . '&back=' . rawurlencode( $back ) ), 'agfo_ui_set_lang' );
}

function agfo_ui_lang_set() {
    if ( ! is_user_logged_in() ) {
        wp_die( esc_html__( 'Permission denied.', 'agfo-ui' ), 403 );
    }
    check_admin_referer( 'agfo_ui_set_lang' );
    $lang = ( isset( $_GET['lang'] ) && 'tr' === $_GET['lang'] ) ? 'tr' : 'en';
    update_user_meta( get_current_user_id(), AGFO_UI_LANG_META, $lang );
    $back = isset( $_GET['back'] ) ? wp_unslash( $_GET['back'] ) : '';
    $back = $back ? wp_validate_redirect( esc_url_raw( $back ), admin_url() ) : admin_url();
    wp_safe_redirect( $back );
    exit;
}
add_action( 'admin_post_agfo_ui_set_lang', 'agfo_ui_lang_set' );

/** EN | TR in the AGFO UI top navigation (new look). */
function agfo_ui_lang_nav_side( $html ) {
    if ( ! agfo_ui_lang_is_screen() ) {
        return $html;
    }
    $lang = agfo_ui_lang();
    $out  = '<span class="agfoui-lang" data-agfoui-noi18n>';
    foreach ( array( 'en' => 'EN', 'tr' => 'TR' ) as $code => $label ) {
        $out .= ( $code === $lang )
            ? '<strong class="agfoui-lang__on" aria-current="true">' . $label . '</strong>'
            : '<a href="' . esc_url( agfo_ui_lang_switch_url( $code ) ) . '">' . $label . '</a>';
    }
    return $out . '</span>' . $html;
}
add_filter( 'agfo_ui_nav_side', 'agfo_ui_lang_nav_side', 5 );

/** EN | TR in the admin bar on ecosystem screens (works in the classic look too). */
function agfo_ui_lang_admin_bar( $bar ) {
    if ( ! is_admin_bar_showing() || ! agfo_ui_lang_is_screen() ) {
        return;
    }
    $lang = agfo_ui_lang();
    $bar->add_node( array( 'id' => 'agfo-ui-lang', 'title' => ( 'tr' === $lang ? 'Dil: TR' : 'Language: EN' ), 'href' => false, 'meta' => array( 'class' => 'agfo-ui-lang-node' ) ) );
    $bar->add_node( array( 'parent' => 'agfo-ui-lang', 'id' => 'agfo-ui-lang-en', 'title' => 'English' . ( 'en' === $lang ? ' ✓' : '' ), 'href' => agfo_ui_lang_switch_url( 'en' ) ) );
    $bar->add_node( array( 'parent' => 'agfo-ui-lang', 'id' => 'agfo-ui-lang-tr', 'title' => 'Türkçe' . ( 'tr' === $lang ? ' ✓' : '' ), 'href' => agfo_ui_lang_switch_url( 'tr' ) ) );
}
add_action( 'admin_bar_menu', 'agfo_ui_lang_admin_bar', 90 );

/* -------------------------------------------------------------------------
 * Themes. 1.8.0: "Taş" (default) and "Beyaz". 1.10.0: ten themes (six light, four dark)
 * on one shared colour layer (theme-layer.css) with per-theme tokens (theme-palettes.css);
 * dark themes add theme-dark.css and theme-dark-auto.css. Görünüm screen
 * (admin.php?page=agfo-ui-appearance) picks the theme and the sticky top bar.
 * Site-wide options agfo_ui_theme, agfo_ui_sticky; filter agfo_ui_theme.
 * ---------------------------------------------------------------------- */
define( 'AGFO_UI_THEME_OPTION', 'agfo_ui_theme' );
define( 'AGFO_UI_STICKY_OPTION', 'agfo_ui_sticky' );
define( 'AGFO_UI_APPEARANCE_SLUG', 'agfo-ui-appearance' );
define( 'AGFO_UI_ASK_OPTION', 'agfo_ui_ask_button' ); // 1.11.0: Sor / Bilgi İste floating button

/** Theme registry: key => array( label, dark, swatch colours ). */
function agfo_ui_theme_registry() {
    static $reg = null;
    if ( null !== $reg ) {
        return $reg;
    }
    $reg  = array( 'beyaz' => array( 'label' => 'Beyaz', 'dark' => false, 'sw' => array( '#ffffff', '#ffffff', '#ffffff', '#3f464e', '#2d3136' ) ) );
    $file = AGFO_UI_PATH . 'assets/themes.json';
    $data = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
    if ( is_array( $data ) ) {
        $reg = array_merge( array( 'tas' => $data['tas'] ?? array( 'label' => 'Taş', 'dark' => false, 'sw' => array() ) ), $reg, $data );
    }
    return $reg;
}

function agfo_ui_themes() {
    return wp_list_pluck( agfo_ui_theme_registry(), 'label' );
}

function agfo_ui_theme() {
    $theme = (string) get_option( AGFO_UI_THEME_OPTION, 'tas' );
    $theme = (string) apply_filters( 'agfo_ui_theme', $theme );
    return array_key_exists( $theme, agfo_ui_themes() ) ? $theme : 'tas';
}

function agfo_ui_theme_is_dark( $theme = null ) {
    $reg = agfo_ui_theme_registry();
    $theme = $theme ? $theme : agfo_ui_theme();
    return ! empty( $reg[ $theme ]['dark'] );
}

function agfo_ui_sticky() {
    return '0' !== (string) get_option( AGFO_UI_STICKY_OPTION, '1' );
}

function agfo_ui_theme_body_class( $classes ) {
    if ( ! agfo_ui_is_screen() ) {
        return $classes;
    }
    $theme = agfo_ui_theme();
    if ( 'beyaz' !== $theme ) {
        $classes .= ' agfoui-theme-layer agfoui-theme-' . $theme;
        if ( 'tas' === $theme ) {
            $classes .= ' agfoui-theme-tas';
        }
        if ( 0 === strpos( $theme, 'dc' ) ) {
            $classes .= ' agfoui-dcfam'; // 1.14.0 Domain Center family
        }
        if ( agfo_ui_theme_is_dark( $theme ) ) {
            $classes .= ' agfoui-theme-dark';
        }
    }
    $classes .= agfo_ui_sticky() ? '' : ' agfoui-nav-static';
    $classes .= ( '0' === (string) get_option( AGFO_UI_ASK_OPTION, '1' ) ) ? ' agfoui-no-ask' : '';
    if ( ! apply_filters( 'show_admin_bar', true ) ) { // the WordPress toolbar is hidden (e.g. AGFO Flow Portal)
        $classes .= ' agfoui-no-adminbar';
    }
    return $classes;
}
add_filter( 'admin_body_class', 'agfo_ui_theme_body_class', 100 );

function agfo_ui_theme_enqueue() {
    if ( ! agfo_ui_is_screen() ) {
        return;
    }
    $all = ( AGFO_UI_APPEARANCE_SLUG === agfo_ui_current_page() );
    $theme = agfo_ui_theme();
    $files = array( 'theme-sticky' => 'assets/css/theme-sticky.css' );
    if ( $all || 'beyaz' !== $theme ) {
        $files['theme-palettes'] = 'assets/css/theme-palettes.css';
        $files['theme-layer']    = 'assets/css/theme-layer.css';
    }
    if ( $all || 0 === strpos( $theme, 'dc' ) ) {
        $files['theme-dc'] = 'assets/css/theme-dc.css'; // 1.13.0
    }
    if ( $all || agfo_ui_theme_is_dark( $theme ) ) {
        $files['theme-dark']      = 'assets/css/theme-dark.css';
        $files['theme-dark-auto'] = 'assets/css/theme-dark-auto.css';
    }
    foreach ( $files as $handle => $rel ) {
        wp_enqueue_style( 'agfo-ui-' . $handle, AGFO_UI_URL . $rel, array( 'agfo-ui-shell' ), agfo_ui_asset_ver( $rel ) );
    }
}
add_action( 'admin_enqueue_scripts', 'agfo_ui_theme_enqueue', 1002 );

function agfo_ui_theme_switch_url( $theme ) {
    $back = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : admin_url();
    return wp_nonce_url( add_query_arg( array( 'action' => 'agfo_ui_set_theme', 'theme' => $theme, 'back' => rawurlencode( $back ) ), admin_url( 'admin-post.php' ) ), 'agfo_ui_set_theme' );
}

function agfo_ui_theme_set() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You do not have permission.', 'agfo-ui' ) );
    }
    check_admin_referer( 'agfo_ui_set_theme' );
    $theme = sanitize_key( wp_unslash( $_REQUEST['theme'] ?? '' ) );
    if ( array_key_exists( $theme, agfo_ui_themes() ) ) {
        update_option( AGFO_UI_THEME_OPTION, $theme, false );
    }
    if ( isset( $_POST['agfo_ui_sticky_form'] ) ) {
        update_option( AGFO_UI_STICKY_OPTION, empty( $_POST['sticky'] ) ? '0' : '1', false );
        update_option( AGFO_UI_ASK_OPTION, empty( $_POST['ask'] ) ? '0' : '1', false );
        update_option( 'agfo_ui_nav_pos', ( isset( $_POST['navpos'] ) && 'left' === $_POST['navpos'] ) ? 'left' : 'top', false );
        if ( isset( $_POST['flowui'] ) && function_exists( 'agfo_flow_ui_v2_available' ) ) {
            update_option( 'agfo_flow_ui_v2', '1' === (string) $_POST['flowui'] ? '1' : '0', false );
        }
    }
    $back = isset( $_REQUEST['back'] ) ? rawurldecode( wp_unslash( $_REQUEST['back'] ) ) : '';
    $back = $back ? wp_validate_redirect( $back, admin_url() ) : admin_url();
    wp_safe_redirect( add_query_arg( 'agfo-ui-saved', '1', $back ) );
    exit;
}
add_action( 'admin_post_agfo_ui_set_theme', 'agfo_ui_theme_set' );

/** Theme choice in the admin bar on AGFO UI screens (administrators only; applies to everyone). */
function agfo_ui_theme_admin_bar( $bar ) {
    if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) || ! is_admin() || ! agfo_ui_is_screen() ) {
        return;
    }
    $cur = agfo_ui_theme();
    $bar->add_node( array( 'id' => 'agfo-ui-theme', 'title' => 'Tema: ' . agfo_ui_themes()[ $cur ], 'href' => admin_url( 'admin.php?page=' . AGFO_UI_APPEARANCE_SLUG ) ) );
    foreach ( agfo_ui_themes() as $key => $label ) {
        $bar->add_node( array( 'parent' => 'agfo-ui-theme', 'id' => 'agfo-ui-theme-' . $key, 'title' => $label . ( $key === $cur ? ' ✓' : '' ), 'href' => agfo_ui_theme_switch_url( $key ) ) );
    }
}
add_action( 'admin_bar_menu', 'agfo_ui_theme_admin_bar', 91 );

/* ---------- 1.10.0 Görünüm screen ---------- */
function agfo_ui_appearance_menu() {
    $parent = isset( $GLOBALS['admin_page_hooks']['agfo'] ) ? 'agfo' : 'options-general.php';
    add_submenu_page( $parent, 'Görünüm', 'Görünüm', 'manage_options', AGFO_UI_APPEARANCE_SLUG, 'agfo_ui_appearance_page' );
}
add_action( 'admin_menu', 'agfo_ui_appearance_menu', 99 );

add_filter( 'agfo_ui_screen', function( $on ) {
    if ( is_admin() && AGFO_UI_APPEARANCE_SLUG === agfo_ui_current_page() ) {
        return function_exists( 'agfo_flow_ui_v2_enabled' ) ? ( agfo_flow_ui_v2_enabled() ? true : $on ) : true;
    }
    return $on;
}, 20 );

/** Görünüm link on the right of the top bar (administrators). */
add_filter( 'agfo_ui_nav_side', function( $html ) {
    if ( ! current_user_can( 'manage_options' ) ) {
        return $html;
    }
    return $html . '<a class="agfoui-appearance-link" href="' . esc_url( admin_url( 'admin.php?page=' . AGFO_UI_APPEARANCE_SLUG ) ) . '">' . ( ( function_exists( 'agfo_ui_lang' ) && 'tr' !== agfo_ui_lang() ) ? 'Appearance' : 'Görünüm' ) . '</a>';
}, 40 );

function agfo_ui_appearance_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $cur  = agfo_ui_theme();
    $back = admin_url( 'admin.php?page=' . AGFO_UI_APPEARANCE_SLUG );
    echo '<div class="wrap agfoui-appearance"><h1>Görünüm</h1>';
    if ( isset( $_GET['agfo-ui-saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        echo '<div class="notice notice-success"><p>Kaydedildi.</p></div>';
    }
    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    wp_nonce_field( 'agfo_ui_set_theme' );
    echo '<input type="hidden" name="action" value="agfo_ui_set_theme"><input type="hidden" name="agfo_ui_sticky_form" value="1"><input type="hidden" name="back" value="' . esc_attr( rawurlencode( $back ) ) . '">';
    if ( function_exists( 'agfo_flow_ui_v2_available' ) ) {
        $flow_on = function_exists( 'agfo_flow_ui_v2_enabled' ) && agfo_flow_ui_v2_enabled();
        echo '<h2>Arayüz</h2><div class="agfoui-choice"><label><input type="radio" name="flowui" value="1"' . checked( $flow_on, true, false ) . '> Yeni</label><label><input type="radio" name="flowui" value="0"' . checked( $flow_on, false, false ) . '> Klasik</label></div>';
    }
    $navpos = get_option( 'agfo_ui_nav_pos', 'top' );
    echo '<h2>Menü <a class="button button-small" style="margin-left:8px;vertical-align:middle" href="' . esc_url( admin_url( 'admin.php?page=agfo-ui-menu' ) ) . '">Menüyü düzenle</a></h2><div class="agfoui-choice"><label><input type="radio" name="navpos" value="top"' . checked( 'left' !== $navpos, true, false ) . '> Üst</label><label><input type="radio" name="navpos" value="left"' . checked( 'left', $navpos, false ) . '> Sol</label></div>';
    foreach ( array( 'Açık' => false, 'Koyu' => true ) as $group => $dark ) {
        echo '<h2>' . esc_html( $group ) . '</h2><div class="agfoui-themes">';
        foreach ( agfo_ui_theme_registry() as $key => $t ) {
            if ( (bool) $t['dark'] !== $dark ) {
                continue;
            }
            $sw = array_pad( (array) $t['sw'], 5, '#ffffff' );
            echo '<label class="agfoui-theme-card' . ( $key === $cur ? ' is-current' : '' ) . '" data-theme="' . esc_attr( $key ) . '" data-dark="' . ( $dark ? '1' : '0' ) . '">';
            echo '<input type="radio" name="theme" value="' . esc_attr( $key ) . '"' . checked( $key, $cur, false ) . '>';
            echo '<span class="agfoui-theme-prev" style="background:' . esc_attr( $sw[0] ) . '"><span class="agfoui-theme-band" style="background:' . esc_attr( $sw[1] ) . '"><i style="background:' . esc_attr( $sw[3] ) . '"></i></span><span class="agfoui-theme-box" style="background:' . esc_attr( $sw[2] ) . ';color:' . esc_attr( $sw[4] ) . '">Aa<b style="background:' . esc_attr( $sw[3] ) . '"></b></span></span>';
            echo '<span class="agfoui-theme-name">' . esc_html( $t['label'] ) . '</span></label>';
        }
        echo '</div>';
    }
    echo '<h2>Üst menü</h2><label class="agfoui-sticky"><input type="checkbox" name="sticky" value="1"' . checked( agfo_ui_sticky(), true, false ) . '> Kaydırınca üstte sabit kalsın</label>';
    echo '<h2>Düğmeler</h2><label class="agfoui-sticky"><input type="checkbox" name="ask" value="1"' . checked( '0' !== (string) get_option( AGFO_UI_ASK_OPTION, '1' ), true, false ) . '> Sor / Bilgi İste düğmesi</label>';
    echo '<p><button type="submit" class="button button-primary">Kaydet</button></p></form></div>';
    $all = array();
    foreach ( agfo_ui_theme_registry() as $key => $t ) {
        $all[] = 'agfoui-theme-' . $key;
    }
    ?>
    <style>
    .agfoui-appearance .agfoui-themes{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:16px;margin:10px 0 26px}
    .agfoui-theme-card{display:flex;flex-direction:column;gap:8px;padding:10px;border:1px solid var(--agfoui-line);border-radius:10px;background:var(--agfoui-surface);cursor:pointer;transition:border-color .15s ease,box-shadow .15s ease}
    .agfoui-theme-card:hover{border-color:var(--agfoui-acc)}
    .agfoui-theme-card.is-current{border-color:var(--agfoui-acc);box-shadow:0 0 0 2px var(--agfoui-acc)}
    .agfoui-theme-card input{position:absolute;opacity:0;pointer-events:none}
    .agfoui-theme-card:focus-within{box-shadow:0 0 0 2px var(--agfoui-focus)}
    .agfoui-theme-prev{display:block;height:92px;border-radius:6px;overflow:hidden;border:1px solid rgba(0,0,0,.08)}
    .agfoui-theme-band{display:flex;align-items:center;height:22px;padding:0 8px}
    .agfoui-theme-band i{width:30px;height:4px;border-radius:2px}
    .agfoui-theme-box{display:flex;align-items:center;justify-content:space-between;margin:12px;height:42px;padding:0 10px;border-radius:5px;font-weight:600;box-shadow:0 1px 2px rgba(0,0,0,.12)}
    .agfoui-theme-box b{width:34px;height:14px;border-radius:7px}
    .agfoui-theme-name{font-weight:600;color:var(--agfoui-text)}
    .agfoui-sticky{display:inline-flex;align-items:center;gap:8px}
    .agfoui-choice{display:flex;gap:18px;margin:6px 0 18px}.agfoui-choice label{display:inline-flex;align-items:center;gap:6px;font-weight:500}
    </style>
    <script>
    (function(){
      var all=<?php echo wp_json_encode( $all ); ?>, b=document.body;
      document.querySelectorAll('.agfoui-theme-card').forEach(function(c){
        c.addEventListener('change',function(){
          document.querySelectorAll('.agfoui-theme-card').forEach(function(x){x.classList.remove('is-current');});
          c.classList.add('is-current');
          all.forEach(function(k){b.classList.remove(k);});
          b.classList.remove('agfoui-theme-layer','agfoui-theme-dark','agfoui-dcfam');
          var t=c.getAttribute('data-theme');
          if(t!=='beyaz'){b.classList.add('agfoui-theme-layer','agfoui-theme-'+t); if(t==='tas'){b.classList.add('agfoui-theme-tas');} if(t.indexOf('dc')===0){b.classList.add('agfoui-dcfam');}}
          if(c.getAttribute('data-dark')==='1'){b.classList.add('agfoui-theme-dark');}
        });
      });
    })();
    </script>
    <?php
}

/* -------------------------------------------------------------------------
 * 1.12.0 Left menu. Görünüm › Menü: Üst / Sol (option agfo_ui_nav_pos).
 * The same navigation items (grouped by AGFO Flow Portal on flow.agfo.app)
 * are drawn as a left panel with collapsible groups; the top bar keeps only
 * the right-hand links.
 * ---------------------------------------------------------------------- */
define( 'AGFO_UI_NAVPOS_OPTION', 'agfo_ui_nav_pos' );

function agfo_ui_nav_left() {
    return 'left' === (string) get_option( AGFO_UI_NAVPOS_OPTION, 'top' );
}

add_filter( 'admin_body_class', function( $classes ) {
    if ( agfo_ui_is_screen() && agfo_ui_nav_left() ) {
        $classes .= ' agfoui-nav-left';
    }
    return $classes;
}, 101 );

add_action( 'admin_enqueue_scripts', function() {
    if ( ! agfo_ui_is_screen() ) {
        return;
    }
    $rel = 'assets/css/theme-sidebar.css';
    wp_enqueue_style( 'agfo-ui-theme-sidebar', AGFO_UI_URL . $rel, array( 'agfo-ui-shell' ), agfo_ui_asset_ver( $rel ) );
}, 1001 );

function agfo_ui_render_side() {
    if ( ! agfo_ui_is_screen() || ! agfo_ui_nav_left() ) {
        return;
    }
    $items = array_values( array_filter( (array) apply_filters( 'agfo_ui_nav_items', array() ), function( $it ) {
        return is_array( $it ) && ! empty( $it['label'] ) && ! empty( $it['url'] );
    } ) );
    if ( ! $items ) {
        return;
    }
    $page   = agfo_ui_current_page();
    $brand  = wp_parse_args( (array) apply_filters( 'agfo_ui_brand', array() ), array( 'label' => 'AGFOCERT', 'url' => admin_url() ) );
    $active = -1;
    foreach ( $items as $i => $it ) {
        if ( agfo_ui_nav_item_is_active( $it, $page ) ) {
            $active = $i;
            break;
        }
    }
    echo '<aside class="agfoui-side" aria-label="Menü"><a class="agfoui-side__brand" href="' . esc_url( $brand['url'] ) . '"><span class="agfoui-nav__mark" aria-hidden="true"></span>' . esc_html( $brand['label'] ) . '</a><nav class="agfoui-side__menu">';
    foreach ( $items as $i => $it ) {
        $is   = ( $i === $active );
        $kids = array_values( array_filter( (array) ( $it['children'] ?? array() ), 'is_array' ) );
        if ( $kids ) {
            $kact = -1;
            foreach ( $kids as $k => $kid ) {
                if ( $is && agfo_ui_nav_item_is_active( $kid, $page ) ) {
                    $kact = $k;
                    break;
                }
            }
            echo '<details class="agfoui-side__group"' . ( $is ? ' open' : '' ) . '><summary' . ( $is ? ' class="is-active"' : '' ) . '>' . esc_html( $it['label'] ) . '</summary>';
            foreach ( $kids as $k => $kid ) {
                if ( empty( $kid['label'] ) || empty( $kid['url'] ) ) {
                    continue;
                }
                echo '<a class="agfoui-side__link' . ( $k === $kact ? ' is-active' : '' ) . '" href="' . esc_url( $kid['url'] ) . '"' . ( $k === $kact ? ' aria-current="page"' : '' ) . '>' . esc_html( $kid['label'] ) . '</a>';
            }
            echo '</details>';
        } else {
            echo '<a class="agfoui-side__link agfoui-side__top' . ( $is ? ' is-active' : '' ) . '" href="' . esc_url( $it['url'] ) . '"' . ( $is ? ' aria-current="page"' : '' ) . '>' . esc_html( $it['label'] ) . '</a>';
        }
    }
    echo '</nav></aside>';
}
add_action( 'in_admin_header', 'agfo_ui_render_side', 6 );

require_once __DIR__ . '/includes/menu-editor.php';
