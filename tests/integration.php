<?php
/**
 * Run with wp eval-file tests/integration.php on a disposable WordPress install.
 * On the shared formguardwp site, acquire the Solo site lease first.
 *
 * @package Featured_Category_Widget
 */

require_once dirname( __DIR__ ) . '/featured-category-widget.php';

global $fcw_failures, $fcw_checks;
$fcw_failures = array();
$fcw_checks   = 0;
$fcw_terms    = array();
$fcw_user    = get_current_user_id();
$fcw_admins  = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
wp_set_current_user( $fcw_admins[0]->ID );
$fcw_widget = new Featured_Category_Widget();
$fcw_args   = array( 'widget_id' => 'fcw-regression', 'before_widget' => '<section>', 'after_widget' => '</section>', 'before_title' => '<h2>', 'after_title' => '</h2>' );

function fcw_test( $name, $callback ) {
	global $fcw_failures, $fcw_checks;
	++$fcw_checks;
	$level = ob_get_level();
	set_error_handler( function ( $severity, $message ) { throw new ErrorException( $message, 0, $severity ); } );
	try {
		if ( ! $callback() ) {
			throw new RuntimeException( 'Assertion failed' );
		}
		echo "PASS: $name\n";
	} catch ( Throwable $error ) {
		while ( ob_get_level() > $level ) {
			ob_end_clean();
		}
		$fcw_failures[] = $name;
		echo "FAIL: $name: " . $error->getMessage() . "\n";
	} finally {
		restore_error_handler();
	}
}

function fcw_render( $widget, $args, $instance ) {
	ob_start();
	$widget->widget( $args, $instance );
	return ob_get_clean();
}

function fcw_ajax( $widget, $request ) {
	$_POST = $request;
	$_REQUEST = $request;
	$handler = function () { return function ( $message, $title = '', $args = array() ) { throw new RuntimeException( (string) ( $args['response'] ?? 200 ) ); }; };
	add_filter( 'wp_die_handler', $handler );
	add_filter( 'wp_die_ajax_handler', $handler );
	ob_start();
	try {
		do_action( 'wp_ajax_featured_category_widget_get_terms' );
	} catch ( RuntimeException $error ) {
		$status = (int) $error->getMessage();
	} finally {
		$output = ob_get_clean();
		remove_filter( 'wp_die_handler', $handler );
		remove_filter( 'wp_die_ajax_handler', $handler );
		$_POST = array();
		$_REQUEST = array();
	}
	return array( $status ?? 200, $output );
}

try {
	$parent = wp_insert_term( 'FCW regression ' . wp_generate_uuid4(), 'category', array( 'description' => 'FCW description' ) );
	$fcw_terms[] = $parent['term_id'];
	$child = wp_insert_term( 'FCW child ' . wp_generate_uuid4(), 'category', array( 'parent' => $parent['term_id'] ) );
	$fcw_terms[] = $child['term_id'];
	$instance = array( 'image_uri' => '', 'image_id' => 0, 'image_size' => 'medium', 'title' => 'Featured & selected', 'taxonomy' => 'category', 'term' => $parent['term_id'], 'show_description' => true, 'show_children' => true );

	fcw_test( 'valid category renders title, description and child link', function () use ( $fcw_widget, $fcw_args, $instance, $child ) {
		$html = fcw_render( $fcw_widget, $fcw_args, $instance );
		return str_contains( $html, 'FCW description' ) && str_contains( $html, esc_url( get_term_link( $child['term_id'] ) ) );
	} );
	fcw_test( 'release ignores cached markup from the previous version', function () use ( $fcw_widget, $fcw_args, $instance ) {
		$previous = wp_cache_get( 'featured-category-widget', 'widget' );
		wp_cache_set( 'featured-category-widget', array( $fcw_args['widget_id'] => 'Previous release markup' ), 'widget' );
		try {
			return str_contains( fcw_render( $fcw_widget, $fcw_args, $instance ), 'FCW description' );
		} finally {
			if ( false === $previous ) {
				wp_cache_delete( 'featured-category-widget', 'widget' );
			} else {
				wp_cache_set( 'featured-category-widget', $previous, 'widget' );
			}
		}
	} );
	fcw_test( 'unchecked checkboxes save false without warnings', function () use ( $fcw_widget, $instance ) {
		$saved = $fcw_widget->update( array_diff_key( $instance, array( 'show_description' => 1, 'show_children' => 1 ) ), array() );
		return false === $saved['show_description'] && false === $saved['show_children'];
	} );
	fcw_test( 'updated title invalidates cached output', function () use ( $fcw_widget, $fcw_args, $instance ) {
		fcw_render( $fcw_widget, $fcw_args, $instance );
		$instance['title'] = 'Updated title';
		$saved = $fcw_widget->update( $instance, array() );
		return str_contains( fcw_render( $fcw_widget, $fcw_args, $saved ), 'Updated title' );
	} );
	fcw_test( 'deleted term renders nothing even with cached output', function () use ( $fcw_widget, $fcw_args, $instance ) {
		$instance['term'] = 2147483647;
		return '' === fcw_render( $fcw_widget, $fcw_args, $instance );
	} );
	fcw_test( 'invalid taxonomy renders nothing', function () use ( $fcw_widget, $fcw_args, $instance ) {
		$fcw_widget->flush_widget_cache();
		$instance['taxonomy'] = 'fcw_missing';
		return '' === fcw_render( $fcw_widget, $fcw_args, $instance );
	} );
	fcw_test( 'title and existing admin values are escaped at output', function () use ( $fcw_widget, $fcw_args, $instance ) {
		$fcw_widget->flush_widget_cache();
		$instance['title'] = 'A "quoted" <em>title</em>';
		$html = fcw_render( $fcw_widget, $fcw_args, $instance );
		ob_start();
		$fcw_widget->form( $instance );
		$form = ob_get_clean();
		return str_contains( $html, esc_html( $instance['title'] ) ) && str_contains( $form, esc_attr( $instance['title'] ) );
	} );
	fcw_test( 'settings validate IDs, image sizes and taxonomy', function () use ( $fcw_widget, $instance ) {
		$instance['image_id'] = 'not-an-id';
		$instance['image_size'] = 'fcw_missing';
		$instance['taxonomy'] = 'fcw_missing';
		$saved = $fcw_widget->update( $instance, array() );
		return 0 === $saved['image_id'] && 'medium' === $saved['image_size'] && '' === $saved['taxonomy'] && 0 === $saved['term'];
	} );
	fcw_test( 'valid nonce returns category options on PHP 8', function () use ( $fcw_widget, $parent ) {
		list( $status, $html ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => 'category', 'nonce' => wp_create_nonce( 'featured_category_widget_terms' ) ) );
		return 200 === $status && str_contains( $html, 'value="' . $parent['term_id'] . '"' );
	} );
	fcw_test( 'missing nonce is rejected', function () use ( $fcw_widget ) {
		list( $status ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => 'category' ) );
		return 403 === $status;
	} );
	fcw_test( 'invalid nonce is rejected', function () use ( $fcw_widget ) {
		list( $status ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => 'category', 'nonce' => 'invalid' ) );
		return 403 === $status;
	} );
	fcw_test( 'user without edit_theme_options is rejected with valid nonce', function () use ( $fcw_widget ) {
		$previous = get_current_user_id();
		wp_set_current_user( 0 );
		try {
			list( $status ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => 'category', 'nonce' => wp_create_nonce( 'featured_category_widget_terms' ) ) );
			return 403 === $status;
		} finally {
			wp_set_current_user( $previous );
		}
	} );
	register_taxonomy( 'fcw_private', 'post', array( 'public' => false, 'show_ui' => true ) );
	register_taxonomy( 'fcw_restricted', 'post', array( 'public' => true, 'capabilities' => array( 'assign_terms' => 'fcw_ungranted' ) ) );
	foreach ( array( 'fcw_private', 'fcw_restricted', 'fcw_missing' ) as $taxonomy ) {
		fcw_test( "taxonomy access rejects $taxonomy", function () use ( $fcw_widget, $taxonomy ) {
			list( $status ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => $taxonomy, 'nonce' => wp_create_nonce( 'featured_category_widget_terms' ) ) );
			return 403 === $status;
		} );
	}
	fcw_test( 'form rendering ignores unrelated POST taxonomy', function () use ( $fcw_widget, $parent ) {
		$_POST['taxonomy'] = 'fcw_private';
		try {
			return str_contains( implode( '', $fcw_widget->get_terms( false, 'category', $parent['term_id'] ) ), 'value="' . $parent['term_id'] . '"' );
		} finally {
			$_POST = array();
		}
	} );
	fcw_test( 'malformed taxonomy request is rejected without warnings', function () use ( $fcw_widget ) {
		list( $status ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => array( 'category' ), 'nonce' => wp_create_nonce( 'featured_category_widget_terms' ) ) );
		return 403 === $status;
	} );
	fcw_test( 'slashed taxonomy is unslashed before validation', function () use ( $fcw_widget, $parent ) {
		list( $status, $html ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => wp_slash( 'category' ), 'nonce' => wp_create_nonce( 'featured_category_widget_terms' ) ) );
		return 200 === $status && str_contains( $html, 'value="' . $parent['term_id'] . '"' );
	} );
	fcw_test( 'failed featured term link renders nothing', function () use ( $fcw_widget, $fcw_args, $instance ) {
		$filter = function () { return new WP_Error( 'fcw_test', 'No link' ); };
		add_filter( 'term_link', $filter );
		try {
			return '' === fcw_render( $fcw_widget, $fcw_args, $instance );
		} finally {
			remove_filter( 'term_link', $filter );
		}
	} );
	fcw_test( 'failed child link is skipped', function () use ( $fcw_widget, $fcw_args, $instance, $child ) {
		$fcw_widget->flush_widget_cache();
		$filter = function ( $url, $term ) use ( $child ) { return $term->term_id === $child['term_id'] ? new WP_Error( 'fcw_test', 'No child link' ) : $url; };
		add_filter( 'term_link', $filter, 10, 2 );
		try {
			$html = fcw_render( $fcw_widget, $fcw_args, $instance );
			return str_contains( $html, 'FCW description' ) && ! str_contains( $html, '<li class="featured-category-child-term">' );
		} finally {
			remove_filter( 'term_link', $filter );
		}
	} );
	fcw_test( 'malformed saved values default safely', function () use ( $fcw_widget ) {
		$saved = $fcw_widget->update( array( 'title' => array(), 'image_uri' => array(), 'image_id' => array(), 'image_size' => array(), 'taxonomy' => array(), 'term' => array() ), array() );
		return '' === $saved['title'] && '' === $saved['image_uri'] && 0 === $saved['term'] && 0 === $saved['image_id'];
	} );
	fcw_test( 'term from a different taxonomy is rejected on save', function () use ( $fcw_widget, $instance ) {
		$instance['taxonomy'] = 'post_tag';
		return 0 === $fcw_widget->update( $instance, array() )['term'];
	} );
	fcw_test( 'deleting a previously rendered term suppresses cached output', function () use ( $fcw_widget, $fcw_args, $instance ) {
		$term = wp_insert_term( 'FCW deleted ' . wp_generate_uuid4(), 'category' );
		$instance['term'] = $term['term_id'];
		try {
			$fcw_widget->flush_widget_cache();
			$before = fcw_render( $fcw_widget, $fcw_args, $instance );
			wp_delete_term( $term['term_id'], 'category' );
			return '' !== $before && '' === fcw_render( $fcw_widget, $fcw_args, $instance );
		} finally {
			wp_delete_term( $term['term_id'], 'category' );
		}
	} );
	fcw_test( 'public custom taxonomy AJAX works and edits invalidate its cache', function () use ( $fcw_widget, $fcw_args, $instance ) {
		register_taxonomy( 'fcw_public', 'post', array( 'public' => true ) );
		$term = wp_insert_term( 'FCW custom original', 'fcw_public' );
		try {
			$instance['taxonomy'] = 'fcw_public';
			$instance['term'] = $term['term_id'];
			$fcw_widget->flush_widget_cache();
			fcw_render( $fcw_widget, $fcw_args, $instance );
			wp_update_term( $term['term_id'], 'fcw_public', array( 'name' => 'FCW custom updated' ) );
			list( $status, $html ) = fcw_ajax( $fcw_widget, array( 'taxonomy' => 'fcw_public', 'nonce' => wp_create_nonce( 'featured_category_widget_terms' ) ) );
			return 200 === $status && str_contains( $html, 'FCW custom updated' ) && str_contains( fcw_render( $fcw_widget, $fcw_args, $instance ), 'FCW custom updated' );
		} finally {
			wp_delete_term( $term['term_id'], 'fcw_public' );
			unregister_taxonomy( 'fcw_public' );
		}
	} );
	fcw_test( 'admin assets skip dashboard and load on widgets only', function () use ( $fcw_widget ) {
		wp_dequeue_script( 'featured-category-widget' );
		$fcw_widget->load_admin_assets( 'index.php' );
		if ( wp_script_is( 'featured-category-widget', 'enqueued' ) ) { return false; }
		$fcw_widget->load_admin_assets( 'widgets.php' );
		return wp_script_is( 'featured-category-widget', 'enqueued' ) && isset( wp_scripts()->registered['featured-category-widget']->extra['data'] );
	} );
	fcw_test( 'public CSS skips unused widgets and is versioned on render', function () use ( $fcw_widget, $fcw_args, $instance ) {
		wp_dequeue_style( 'featured-category-widget' );
		$unused = function () { return array( 'wp_inactive_widgets' => array() ); };
		add_filter( 'sidebars_widgets', $unused );
		try {
			$fcw_widget->load_public_assets();
		} finally {
			remove_filter( 'sidebars_widgets', $unused );
		}
		if ( wp_style_is( 'featured-category-widget', 'enqueued' ) ) { return false; }
		$fcw_widget->flush_widget_cache();
		fcw_render( $fcw_widget, $fcw_args, $instance );
		return wp_style_is( 'featured-category-widget', 'enqueued' ) && '1.0.2' === wp_styles()->registered['featured-category-widget']->ver;
	} );
} finally {
	foreach ( array_reverse( $fcw_terms ) as $term_id ) { wp_delete_term( $term_id, 'category' ); }
	unregister_taxonomy( 'fcw_private' );
	unregister_taxonomy( 'fcw_restricted' );
	$fcw_widget->flush_widget_cache();
	wp_set_current_user( $fcw_user );
}
echo count( $fcw_failures ) . " failures in $fcw_checks checks; fixture categories removed.\n";
if ( $fcw_failures ) { exit( 1 ); }
