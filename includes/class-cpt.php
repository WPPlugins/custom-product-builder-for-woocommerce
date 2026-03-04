<?php

namespace CustomProductBuilderWC;

final class CPT {


	private static $_instance;

	/**
	 * Get Instance
	 */
	public static function get_instance() {
		if (self::$_instance == null ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action('init', array( $this, 'register_cpt' ));
	}

	/**
	 * Register CPT
	 */
	public function register_cpt() {
		$labels = array(
			'name'               => _x('Product Builder', 'Post Type General Name', 'cpbwc'),
			'singular_name'      => _x('Builder', 'Post Type Singular Name', 'cpbwc'),
			'menu_name'          => __('Product Builder', 'cpbwc'),
			'all_items'          => __('All Templates', 'cpbwc'),
			'add_new_item'       => __('Add New Template', 'cpbwc'),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'show_ui'            => true,
			'show_in_menu'       => false,
			'supports'           => array( 'title', 'editor', 'thumbnail' ),
			'has_archive'        => true,
			'capability_type'    => 'page',
		);

		register_post_type('cpb_builder', $args);
	}
}
