<?php
/**
 * Settings management class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

class NXT_Breadcrumb_Settings {
	
	/**
	 * Settings option name
	 */
	const OPTION_NAME = 'nxt_breadcrumb_settings';
	
	/**
	 * Default settings
	 */
	private $defaults = array(
		'separator' => '»',
		'show_home' => true,
		'show_parents' => true,
		'home_label' => 'Home',
		'use_home_icon' => false,
		'home_icon_image' => '',
		'show_current' => true,
		'load_frontend_css' => true,
		'load_frontend_js' => false,
		'enable_debug_mode' => false
	);
	
	/**
	 * Available separators
	 */
	private $available_separators = array(
		'-' => '-',
		'–' => '–',
		'|' => '|',
		'»' => '»',
		'•' => '•'
	);
	
	/**
	 * Constructor
	 */
	public function __construct() {
		// Hook to set translated defaults after textdomain is loaded
		add_action('init', array($this, 'set_translated_defaults'), 11);
	}
	
	/**
	 * Set translated defaults after textdomain is loaded
	 */
	public function set_translated_defaults() {
		$this->defaults['home_label'] = __('Home', 'nxt-breadcrumb');
	}
	
	/**
	 * Get all settings
	 */
	public function get_settings() {
		$settings = get_option(self::OPTION_NAME, $this->defaults);
		return wp_parse_args($settings, $this->defaults);
	}
	
	/**
	 * Get specific setting
	 */
	public function get_setting($key, $default = null) {
		$settings = $this->get_settings();
		
		if (isset($settings[$key])) {
			return $settings[$key];
		}
		
		if ($default !== null) {
			return $default;
		}
		
		return isset($this->defaults[$key]) ? $this->defaults[$key] : null;
	}
	
	/**
	 * Update settings
	 */
	public function update_settings($new_settings) {
		$current_settings = $this->get_settings();
		$updated_settings = wp_parse_args($new_settings, $current_settings);
		
		// Sanitize settings before saving
		$updated_settings = $this->sanitize_settings($updated_settings);
		
		return update_option(self::OPTION_NAME, $updated_settings);
	}
	
	/**
	 * Update specific setting
	 */
	public function update_setting($key, $value) {
		$settings = $this->get_settings();
		$settings[$key] = $value;
		return $this->update_settings($settings);
	}
	
	/**
	 * Sanitize settings
	 */
	public function sanitize_settings($settings) {
		$sanitized = array();
		
		// Separator
		if (isset($settings['separator']) && array_key_exists($settings['separator'], $this->available_separators)) {
			$sanitized['separator'] = $settings['separator'];
		} else {
			$sanitized['separator'] = $this->defaults['separator'];
		}
		
		// Boolean settings
		$boolean_settings = array('show_home', 'show_parents', 'use_home_icon', 'show_current', 'load_frontend_css', 'load_frontend_js', 'enable_debug_mode');
		foreach ($boolean_settings as $key) {
			$sanitized[$key] = isset($settings[$key]) ? (bool) $settings[$key] : $this->defaults[$key];
		}
		
		// Home label
		$sanitized['home_label'] = isset($settings['home_label']) ? sanitize_text_field($settings['home_label']) : $this->defaults['home_label'];
		
		// Home icon image
		$sanitized['home_icon_image'] = isset($settings['home_icon_image']) ? absint($settings['home_icon_image']) : $this->defaults['home_icon_image'];
		
		return $sanitized;
	}
	
	/**
	 * Get available separators
	 */
	public function get_available_separators() {
		return $this->available_separators;
	}
	
	/**
	 * Get default settings
	 */
	public function get_defaults() {
		return $this->defaults;
	}
	
	/**
	 * Reset settings to defaults
	 */
	public function reset_settings() {
		delete_option(self::OPTION_NAME);
		return add_option(self::OPTION_NAME, $this->defaults);
	}
}
