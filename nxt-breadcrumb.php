<?php
/**
 * Plugin Name: NXT Breadcrumb
 * Plugin URI: https://nextab.de
 * Description: Ein einfaches, aber mächtiges Breadcrumb-Plugin für WordPress mit Polylang-Unterstützung.
 * Version: 1.0.0
 * Author: nexTab
 * Author URI: https://nextab.de
 * Text Domain: nxt-breadcrumb
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.3
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

// Define plugin constants
define('NXT_BREADCRUMB_VERSION', '1.0.0');
define('NXT_BREADCRUMB_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('NXT_BREADCRUMB_PLUGIN_URL', plugin_dir_url(__FILE__));
define('NXT_BREADCRUMB_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
class NXT_Breadcrumb {
	
	/**
	 * Plugin instance
	 */
	private static $instance = null;
	
	/**
	 * Admin instance
	 */
	public $admin;
	
	/**
	 * Frontend instance
	 */
	public $frontend;
	
	/**
	 * Settings instance
	 */
	public $settings;
	
	/**
	 * Polylang integration instance
	 */
	public $polylang;
	
	/**
	 * Block instance
	 */
	public $block;
	
	/**
	 * Get plugin instance
	 */
	public static function get_instance() {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}
	
	/**
	 * Constructor
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
		$this->init_classes();
	}
	
	/**
	 * Load plugin dependencies
	 */
	private function load_dependencies() {
		require_once NXT_BREADCRUMB_PLUGIN_DIR . 'includes/class-nxt-breadcrumb-settings.php';
		require_once NXT_BREADCRUMB_PLUGIN_DIR . 'includes/class-nxt-breadcrumb-admin.php';
		require_once NXT_BREADCRUMB_PLUGIN_DIR . 'includes/class-nxt-breadcrumb-frontend.php';
		require_once NXT_BREADCRUMB_PLUGIN_DIR . 'includes/class-nxt-breadcrumb-polylang.php';
		require_once NXT_BREADCRUMB_PLUGIN_DIR . 'includes/class-nxt-breadcrumb-block.php';
		require_once NXT_BREADCRUMB_PLUGIN_DIR . 'includes/functions.php';
	}
	
	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		add_action('init', array($this, 'load_textdomain'));
		register_activation_hook(__FILE__, array($this, 'activate'));
		register_deactivation_hook(__FILE__, array($this, 'deactivate'));
	}
	
	/**
	 * Initialize plugin classes
	 */
	private function init_classes() {
		$this->settings = new NXT_Breadcrumb_Settings();
		$this->admin = new NXT_Breadcrumb_Admin($this->settings);
		$this->frontend = new NXT_Breadcrumb_Frontend($this->settings);
		$this->polylang = new NXT_Breadcrumb_Polylang($this->settings);
		$this->block = new NXT_Breadcrumb_Block($this->settings);
		
		// Set polylang reference in frontend
		$this->frontend->set_polylang($this->polylang);
	}
	
	/**
	 * Load plugin textdomain
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'nxt-breadcrumb',
			false,
			dirname(NXT_BREADCRUMB_PLUGIN_BASENAME) . '/languages'
		);
	}
	
	/**
	 * Plugin activation
	 */
	public function activate() {
		// Set default options
		$default_options = array(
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
		
		if (!get_option('nxt_breadcrumb_settings')) {
			add_option('nxt_breadcrumb_settings', $default_options);
		}
	}
	
	/**
	 * Plugin deactivation
	 */
	public function deactivate() {
		// Clean up if needed
	}
}

/**
 * Initialize the plugin
 */
function nxt_breadcrumb_init() {
	return NXT_Breadcrumb::get_instance();
}

// Start the plugin
nxt_breadcrumb_init();
