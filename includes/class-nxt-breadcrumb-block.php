<?php
/**
 * Gutenberg Block functionality class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

class NXT_Breadcrumb_Block {
	
	/**
	 * Settings instance
	 */
	private $settings;
	
	/**
	 * Constructor
	 */
	public function __construct($settings) {
		$this->settings = $settings;
		$this->init_hooks();
	}
	
	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		add_action('init', array($this, 'register_block'));
	}
	
	/**
	 * Register the Gutenberg block
	 */
	public function register_block() {
		// Block-Ordner
		$block_dir = NXT_BREADCRUMB_PLUGIN_DIR . 'blocks/breadcrumb';
		
		// Prüfen ob block.json existiert
		if (!file_exists($block_dir . '/block.json')) {
			return;
		}
		
		// Editor Script manuell registrieren mit korrekten Dependencies
		// (da wir keinen Build-Prozess mit automatischer .asset.php haben)
		wp_register_script(
			'nxt-breadcrumb-editor-script',
			NXT_BREADCRUMB_PLUGIN_URL . 'blocks/breadcrumb/editor.js',
			array(
				'wp-blocks',
				'wp-block-editor',
				'wp-components',
				'wp-element',
				'wp-i18n',
				'wp-data',
				'wp-server-side-render'
			),
			NXT_BREADCRUMB_VERSION,
			true
		);
		
		// Global settings für JavaScript
		$settings = $this->settings->get_settings();
		wp_localize_script(
			'nxt-breadcrumb-editor-script',
			'nxtBreadcrumbSettings',
			array(
				'separator'     => $settings['separator'] ?? '»',
				'show_home'     => $settings['show_home'] ?? true,
				'show_parents'  => $settings['show_parents'] ?? true,
				'show_current'  => $settings['show_current'] ?? true,
				'home_label'    => $settings['home_label'] ?? 'Home',
				'use_home_icon' => $settings['use_home_icon'] ?? false,
				'home_icon_image' => $settings['home_icon_image'] ?? ''
			)
		);
		
		// Editor Style registrieren
		wp_register_style(
			'nxt-breadcrumb-editor-style',
			NXT_BREADCRUMB_PLUGIN_URL . 'blocks/breadcrumb/editor.css',
			array(),
			NXT_BREADCRUMB_VERSION
		);
		
		// Block registrieren mit block.json und manuellen Asset-Handles
		register_block_type($block_dir, array(
			'editor_script' => 'nxt-breadcrumb-editor-script',
			'editor_style'  => 'nxt-breadcrumb-editor-style'
		));
	}
	
	/**
	 * Render callback for server-side rendering
	 * 
	 * Note: Wird nicht mehr verwendet wenn render.php in block.json definiert ist,
	 * aber als Fallback verfügbar.
	 *
	 * @param array $attributes Block attributes
	 * @param string $content Block content
	 * @return string Rendered HTML
	 */
	public function render_block($attributes, $content) {
		$plugin = NXT_Breadcrumb::get_instance();
		if (!$plugin || !$plugin->frontend) {
			return '';
		}
		
		// Map block attributes to shortcode-style settings
		$override_settings = array();
		
		if (!empty($attributes['separator'])) {
			$override_settings['separator'] = $attributes['separator'];
		}
		
		$override_settings['show_home'] = $attributes['showHome'] ?? true;
		$override_settings['show_parents'] = $attributes['showParents'] ?? true;
		$override_settings['show_current'] = $attributes['showCurrent'] ?? true;
		$override_settings['use_home_icon'] = $attributes['useHomeIcon'] ?? false;
		
		if (!empty($attributes['homeLabel'])) {
			$override_settings['home_label'] = $attributes['homeLabel'];
		}
		
		// Get breadcrumb HTML
		$breadcrumb_html = $plugin->frontend->get_breadcrumb($override_settings);
		
		if (empty($breadcrumb_html)) {
			return '';
		}
		
		$wrapper_attributes = get_block_wrapper_attributes(array(
			'class' => 'nxt-breadcrumb-block'
		));
		
		return sprintf(
			'<div %s>%s</div>',
			$wrapper_attributes,
			$breadcrumb_html
		);
	}
}

