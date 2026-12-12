<?php
/**
 * AGFO UI Menu Editor (1.15.0)
 *
 * Admin screen agfo-ui-menu: rearrange the AGFO UI navigation (top bar and left panel).
 * Groups and items can be renamed, hidden, reordered and moved; any Flow page the user can open
 * can be added. Layout is stored site-wide in the option agfo_ui_menu_layout.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGFO_UI_MENU_SLUG', 'agfo-ui-menu' );
define( 'AGFO_UI_MENU_OPTION', 'agfo_ui_menu_layout' );

function agfo_ui_me_t( $tr, $en ) {
	return ( function_exists( 'agfo_ui_lang' ) && 'en' === agfo_ui_lang() ) ? $en : $tr;
}

/** Stable id for a menu leaf: the admin page slug, or the URL path. */
function agfo_ui_me_id( $url ) {
	$q = (string) wp_parse_url( (string) $url, PHP_URL_QUERY );
	if ( '' !== $q ) {
		parse_str( $q, $args );
		if ( ! empty( $args['page'] ) ) {
			return 'p:' . sanitize_key( $args['page'] );
		}
	}
	$path = (string) wp_parse_url( (string) $url, PHP_URL_PATH );
	return 'u:' . substr( md5( $path . '?' . $q ), 0, 12 );
}

function agfo_ui_me_layout() {
	$l = get_option( AGFO_UI_MENU_OPTION, array() );
	return ( is_array( $l ) && ! empty( $l['groups'] ) ) ? $l : array();
}

/**
 * Default navigation as a flat catalog.
 * Returns array( 'groups' => [ [id,label,items=>[ids]] ], 'leaves' => [ id => item ] ).
 */
function agfo_ui_me_defaults( $items ) {
	$groups = array();
	$leaves = array();
	$n      = 0;
	foreach ( (array) $items as $it ) {
		if ( ! is_array( $it ) || empty( $it['label'] ) || empty( $it['url'] ) ) {
			continue;
		}
		$n++;
		$kids = array_values( array_filter( (array) ( $it['children'] ?? array() ), function( $k ) {
			return is_array( $k ) && ! empty( $k['label'] ) && ! empty( $k['url'] );
		} ) );
		$gid  = ! empty( $it['key'] ) ? 'g:' . sanitize_key( $it['key'] ) : 'g:' . $n;
		$ids  = array();
		if ( ! $kids ) {
			$kids = array( $it );
		}
		foreach ( $kids as $k ) {
			unset( $k['children'] );
			$id = agfo_ui_me_id( $k['url'] );
			if ( isset( $leaves[ $id ] ) ) {
				continue;
			}
			$k['_order']   = count( $leaves );
			$leaves[ $id ] = $k;
			$ids[]         = $id;
		}
		if ( $ids ) {
			$groups[] = array( 'id' => $gid, 'label' => (string) $it['label'], 'items' => $ids );
		}
	}
	return array( 'groups' => $groups, 'leaves' => $leaves );
}

/** Extra Flow pages (WordPress submenus of Flow and AGFO apps) the user can open. */
function agfo_ui_me_extras() {
	global $submenu, $menu;
	$out     = array();
	$parents = array();
	foreach ( (array) $menu as $m ) {
		$slug = isset( $m[2] ) ? (string) $m[2] : '';
		if ( '' !== $slug && preg_match( '/^(agfo|brcgs|flow)/', $slug ) ) {
			$parents[ $slug ] = trim( wp_strip_all_tags( (string) $m[0] ) );
		}
	}
	foreach ( $parents as $parent => $ptitle ) {
		$subs = isset( $submenu[ $parent ] ) ? (array) $submenu[ $parent ] : array( array( $ptitle, 'read', $parent ) );
		foreach ( $subs as $s ) {
			$slug = isset( $s[2] ) ? (string) $s[2] : '';
			$cap  = isset( $s[1] ) ? (string) $s[1] : 'read';
			if ( '' === $slug || ! current_user_can( $cap ) ) {
				continue;
			}
			$label = trim( preg_replace( '/\s+\d+$/', '', wp_strip_all_tags( (string) $s[0] ) ) );
			if ( '' === $label ) {
				continue;
			}
			$url = ( false !== strpos( $slug, '.php' ) ) ? admin_url( $slug ) : admin_url( 'admin.php?page=' . $slug );
			$id  = agfo_ui_me_id( $url );
			if ( isset( $out[ $id ] ) ) {
				continue;
			}
			$out[ $id ] = array(
				'label' => $label,
				'url'   => $url,
				'pages' => array( $slug ),
				'_src'  => $ptitle,
			);
		}
	}
	return $out;
}

/** Leaf that owns the current page: exact slug first, then the original matchers in default order. */
function agfo_ui_me_winner( $leaves, $page ) {
	foreach ( $leaves as $id => $lf ) {
		if ( 'p:' . sanitize_key( (string) $page ) === $id ) {
			return $id;
		}
	}
	foreach ( $leaves as $id => $lf ) {
		if ( function_exists( 'agfo_ui_nav_item_is_active' ) && agfo_ui_nav_item_is_active( $lf, $page ) ) {
			return $id;
		}
	}
	return '';
}

/** Apply the saved layout to the navigation. */
function agfo_ui_me_apply( $items ) {
	if ( ! empty( $GLOBALS['agfo_ui_me_bypass'] ) ) {
		return $items;
	}
	$layout = agfo_ui_me_layout();
	if ( ! $layout ) {
		return $items;
	}
	$def    = agfo_ui_me_defaults( $items );
	$leaves = $def['leaves'];
	$pool   = $leaves;
	$known  = array_flip( (array) ( $layout['known'] ?? array() ) );
	$extras = null;

	$dlab = array();
	foreach ( $def['groups'] as $dg ) {
		$dlab[ $dg['id'] ] = $dg['label'];
	}
	$groups = array();
	foreach ( (array) $layout['groups'] as $g ) {
		$gl  = (string) ( $g['label'] ?? '' );
		$gid = (string) ( $g['id'] ?? '' );
		if ( '' === $gl && isset( $dlab[ $gid ] ) ) {
			$gl = $dlab[ $gid ];
		}
		$row = array( 'id' => $gid, 'label' => $gl, 'hidden' => ! empty( $g['hidden'] ), 'items' => array() );
		foreach ( (array) ( $g['items'] ?? array() ) as $li ) {
			$id = (string) ( $li['id'] ?? '' );
			if ( ! isset( $pool[ $id ] ) ) {
				if ( null === $extras ) {
					$extras = agfo_ui_me_extras();
				}
				if ( ! isset( $extras[ $id ] ) ) {
					continue;
				}
				$pool[ $id ] = $extras[ $id ];
			}
			$lf = $pool[ $id ];
			if ( ! empty( $li['label'] ) ) {
				$lf['label'] = (string) $li['label'];
			}
			$row['items'][] = array( 'id' => $id, 'hidden' => ! empty( $li['hidden'] ), 'leaf' => $lf );
		}
		$groups[] = $row;
	}

	// Pages that appeared after the layout was saved go back to their default group.
	foreach ( $def['groups'] as $dg ) {
		foreach ( $dg['items'] as $id ) {
			if ( isset( $known[ $id ] ) ) {
				continue;
			}
			$placed = false;
			foreach ( $groups as &$g ) {
				if ( $g['id'] === $dg['id'] ) {
					$g['items'][] = array( 'id' => $id, 'hidden' => false, 'leaf' => $leaves[ $id ] );
					$placed       = true;
					break;
				}
			}
			unset( $g );
			if ( ! $placed ) {
				$groups[] = array( 'id' => $dg['id'], 'label' => $dg['label'], 'hidden' => false, 'items' => array( array( 'id' => $id, 'hidden' => false, 'leaf' => $leaves[ $id ] ) ) );
			}
		}
	}

	// Active state: one owner leaf across the whole menu.
	$visible = array();
	foreach ( $groups as $g ) {
		if ( $g['hidden'] ) {
			continue;
		}
		foreach ( $g['items'] as $it ) {
			if ( ! $it['hidden'] ) {
				$visible[ $it['id'] ] = $it['leaf'];
			}
		}
	}
	uasort( $visible, function( $a, $b ) {
		return ( $a['_order'] ?? 9999 ) <=> ( $b['_order'] ?? 9999 );
	} );
	$cache = array();
	$owner = function( $page ) use ( $visible, &$cache ) {
		$k = (string) $page;
		if ( ! array_key_exists( $k, $cache ) ) {
			$cache[ $k ] = agfo_ui_me_winner( $visible, $page );
		}
		return $cache[ $k ];
	};

	$out = array();
	foreach ( $groups as $g ) {
		if ( $g['hidden'] ) {
			continue;
		}
		$kids = array();
		$ids  = array();
		foreach ( $g['items'] as $it ) {
			if ( $it['hidden'] ) {
				continue;
			}
			$lf  = $it['leaf'];
			$id  = $it['id'];
			unset( $lf['_order'], $lf['_src'], $lf['pages'] );
			$lf['match'] = function( $page ) use ( $owner, $id ) {
				return $owner( $page ) === $id;
			};
			$kids[] = $lf;
			$ids[]  = $id;
		}
		if ( ! $kids ) {
			continue;
		}
		$match = function( $page ) use ( $owner, $ids ) {
			return in_array( $owner( $page ), $ids, true );
		};
		if ( 1 === count( $kids ) ) {
			$one          = $kids[0];
			$one['key']   = $g['id'];
			$one['label'] = '' !== $g['label'] ? $g['label'] : $one['label'];
			$one['match'] = $match;
			$out[]        = $one;
			continue;
		}
		$out[] = array(
			'key'      => $g['id'],
			'label'    => '' !== $g['label'] ? $g['label'] : $kids[0]['label'],
			'url'      => $kids[0]['url'],
			'children' => $kids,
			'match'    => $match,
		);
	}
	return $out ? $out : $items;
}
add_filter( 'agfo_ui_nav_items', 'agfo_ui_me_apply', 1000 );

/* ---------- Admin screen ---------- */

add_action( 'admin_menu', function() {
	$parent = isset( $GLOBALS['admin_page_hooks']['agfo'] ) ? 'agfo' : 'options-general.php';
	add_submenu_page( $parent, agfo_ui_me_t( 'Menü Düzenle', 'Edit Menu' ), agfo_ui_me_t( 'Menü Düzenle', 'Edit Menu' ), 'manage_options', AGFO_UI_MENU_SLUG, 'agfo_ui_me_page' );
}, 100 );

add_filter( 'agfo_ui_screen', function( $on ) {
	if ( is_admin() && function_exists( 'agfo_ui_current_page' ) && AGFO_UI_MENU_SLUG === agfo_ui_current_page() ) {
		return function_exists( 'agfo_flow_ui_v2_enabled' ) ? ( agfo_flow_ui_v2_enabled() ? true : $on ) : true;
	}
	return $on;
}, 20 );

add_action( 'admin_post_agfo_ui_menu_save', function() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'forbidden', 403 );
	}
	check_admin_referer( 'agfo_ui_menu_save' );
	$back = admin_url( 'admin.php?page=' . AGFO_UI_MENU_SLUG );
	if ( ! empty( $_POST['reset'] ) ) {
		delete_option( AGFO_UI_MENU_OPTION );
		wp_safe_redirect( add_query_arg( 'saved', 'reset', $back ) );
		exit;
	}
	$raw  = json_decode( wp_unslash( (string) ( $_POST['layout'] ?? '' ) ), true );
	$keep = array( 'groups' => array(), 'known' => array() );
	foreach ( (array) ( $raw['groups'] ?? array() ) as $g ) {
		if ( ! is_array( $g ) ) {
			continue;
		}
		$row = array(
			'id'     => substr( preg_replace( '/[^a-z0-9:_-]/', '', strtolower( (string) ( $g['id'] ?? '' ) ) ), 0, 64 ),
			'label'  => sanitize_text_field( (string) ( $g['label'] ?? '' ) ),
			'hidden' => ! empty( $g['hidden'] ),
			'items'  => array(),
		);
		if ( '' === $row['id'] ) {
			$row['id'] = 'c:' . wp_generate_password( 6, false, false );
		}
		foreach ( (array) ( $g['items'] ?? array() ) as $li ) {
			$id = substr( preg_replace( '/[^a-z0-9:_-]/', '', strtolower( (string) ( $li['id'] ?? '' ) ) ), 0, 80 );
			if ( '' === $id ) {
				continue;
			}
			$row['items'][] = array( 'id' => $id, 'label' => sanitize_text_field( (string) ( $li['label'] ?? '' ) ), 'hidden' => ! empty( $li['hidden'] ) );
		}
		$keep['groups'][] = $row;
	}
	foreach ( (array) ( $raw['known'] ?? array() ) as $k ) {
		$k = substr( preg_replace( '/[^a-z0-9:_-]/', '', strtolower( (string) $k ) ), 0, 80 );
		if ( '' !== $k ) {
			$keep['known'][] = $k;
		}
	}
	$keep['known'] = array_values( array_unique( $keep['known'] ) );
	update_option( AGFO_UI_MENU_OPTION, $keep, false );
	wp_safe_redirect( add_query_arg( 'saved', '1', $back ) );
	exit;
} );

function agfo_ui_me_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$GLOBALS['agfo_ui_me_bypass'] = true;
	$def = agfo_ui_me_defaults( apply_filters( 'agfo_ui_nav_items', array() ) );
	unset( $GLOBALS['agfo_ui_me_bypass'] );
	$extras = agfo_ui_me_extras();
	$layout = agfo_ui_me_layout();

	$cat = array();
	foreach ( $def['leaves'] as $id => $lf ) {
		$cat[ $id ] = array( 'label' => wp_strip_all_tags( (string) $lf['label'] ), 'src' => 'Flow' );
	}
	foreach ( $extras as $id => $lf ) {
		if ( ! isset( $cat[ $id ] ) ) {
			$cat[ $id ] = array( 'label' => $lf['label'], 'src' => $lf['_src'] );
		}
	}

	$dlab = array();
	foreach ( $def['groups'] as $dg ) {
		$dlab[ $dg['id'] ] = wp_strip_all_tags( $dg['label'] );
	}
	if ( $layout ) {
		$groups = array();
		$used   = array();
		foreach ( $layout['groups'] as $g ) {
			$items = array();
			foreach ( (array) $g['items'] as $li ) {
				if ( isset( $cat[ $li['id'] ] ) ) {
					$items[]            = array( 'id' => $li['id'], 'label' => (string) $li['label'], 'hidden' => ! empty( $li['hidden'] ) );
					$used[ $li['id'] ] = 1;
				}
			}
			$groups[] = array( 'id' => $g['id'], 'label' => (string) $g['label'], 'ph' => isset( $dlab[ $g['id'] ] ) ? $dlab[ $g['id'] ] : '', 'hidden' => ! empty( $g['hidden'] ), 'items' => $items );
		}
		$known = array_flip( (array) ( $layout['known'] ?? array() ) );
		foreach ( $def['groups'] as $dg ) {
			foreach ( $dg['items'] as $id ) {
				if ( isset( $known[ $id ] ) || isset( $used[ $id ] ) ) {
					continue;
				}
				$placed = false;
				foreach ( $groups as &$g ) {
					if ( $g['id'] === $dg['id'] ) {
						$g['items'][] = array( 'id' => $id, 'label' => '', 'hidden' => false );
						$placed       = true;
						break;
					}
				}
				unset( $g );
				if ( ! $placed ) {
					$groups[] = array( 'id' => $dg['id'], 'label' => '', 'ph' => $dg['label'], 'hidden' => false, 'items' => array( array( 'id' => $id, 'label' => '', 'hidden' => false ) ) );
				}
			}
		}
	} else {
		$groups = array();
		foreach ( $def['groups'] as $dg ) {
			$items = array();
			foreach ( $dg['items'] as $id ) {
				$items[] = array( 'id' => $id, 'label' => '', 'hidden' => false );
			}
			$groups[] = array( 'id' => $dg['id'], 'label' => '', 'ph' => wp_strip_all_tags( $dg['label'] ), 'hidden' => false, 'items' => $items );
		}
	}

	$data = array(
		'groups' => $groups,
		'cat'    => $cat,
		'known'  => array_keys( $def['leaves'] ),
		't'      => array(
			'group'   => agfo_ui_me_t( 'Grup', 'Group' ),
			'hide'    => agfo_ui_me_t( 'Gizle', 'Hide' ),
			'remove'  => agfo_ui_me_t( 'Çıkar', 'Remove' ),
			'up'      => agfo_ui_me_t( 'Yukarı', 'Up' ),
			'down'    => agfo_ui_me_t( 'Aşağı', 'Down' ),
			'add'     => agfo_ui_me_t( 'Ekle', 'Add' ),
			'newg'    => agfo_ui_me_t( 'Yeni grup', 'New group' ),
			'empty'   => agfo_ui_me_t( 'Buraya sürükleyin', 'Drop here' ),
			'delg'    => agfo_ui_me_t( 'Grubu sil', 'Delete group' ),
			'search'  => agfo_ui_me_t( 'Ara', 'Search' ),
			'inmenu'  => agfo_ui_me_t( 'menüde', 'in menu' ),
		),
	);

	$saved = isset( $_GET['saved'] ) ? sanitize_key( $_GET['saved'] ) : '';
	echo '<div class="wrap agfoui-me">';
	echo '<h1>' . esc_html( agfo_ui_me_t( 'Menü Düzenle', 'Edit Menu' ) ) . '</h1>';
	if ( $saved ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( 'reset' === $saved ? agfo_ui_me_t( 'Varsayılan menüye dönüldü.', 'Default menu restored.' ) : agfo_ui_me_t( 'Kaydedildi.', 'Saved.' ) ) . '</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="agfoui-me-form">';
	wp_nonce_field( 'agfo_ui_menu_save' );
	echo '<input type="hidden" name="action" value="agfo_ui_menu_save"><input type="hidden" name="layout" id="agfoui-me-layout" value="">';
	echo '<div class="agfoui-me__bar"><button type="button" class="button" id="agfoui-me-newg">+ ' . esc_html( $data['t']['newg'] ) . '</button>';
	echo '<span class="agfoui-me__sp"></span>';
	echo '<button type="submit" name="reset" value="1" class="button" id="agfoui-me-reset">' . esc_html( agfo_ui_me_t( 'Varsayılana dön', 'Reset' ) ) . '</button> ';
	echo '<button type="submit" class="button button-primary">' . esc_html( agfo_ui_me_t( 'Kaydet', 'Save' ) ) . '</button></div>';
	echo '<div class="agfoui-me__cols"><div class="agfoui-me__menu" id="agfoui-me-groups"></div>';
	echo '<aside class="agfoui-me__pool"><h2>' . esc_html( agfo_ui_me_t( 'Flow sayfaları', 'Flow pages' ) ) . '</h2><input type="search" id="agfoui-me-q" placeholder="' . esc_attr( $data['t']['search'] ) . '"><div id="agfoui-me-pool"></div></aside></div>';
	echo '</form></div>';
	echo '<script>window.AGFOUI_ME=' . wp_json_encode( $data ) . ';</script>';
}

add_action( 'admin_enqueue_scripts', function() {
	if ( ! function_exists( 'agfo_ui_current_page' ) || AGFO_UI_MENU_SLUG !== agfo_ui_current_page() ) {
		return;
	}
	$base = AGFO_UI_URL;
	$dir  = dirname( __DIR__ ) . '/';
	wp_enqueue_style( 'agfo-ui-menu-editor', $base . 'assets/css/menu-editor.css', array(), AGFO_UI_VERSION . '.' . (int) @filemtime( $dir . 'assets/css/menu-editor.css' ) );
	wp_enqueue_script( 'agfo-ui-menu-editor', $base . 'assets/js/menu-editor.js', array(), AGFO_UI_VERSION . '.' . (int) @filemtime( $dir . 'assets/js/menu-editor.js' ), true );
}, 1003 );
