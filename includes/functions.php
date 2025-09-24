<?php
/**
 * Helper functions for NXT Breadcrumb
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Display breadcrumb navigation
 *
 * @param array $args Optional. Override settings for this breadcrumb display.
 */
function nxt_breadcrumb($args = array()) {
	$plugin = NXT_Breadcrumb::get_instance();
	if ($plugin && $plugin->frontend) {
		$plugin->frontend->display_breadcrumb($args);
	}
}

/**
 * Get breadcrumb navigation HTML
 *
 * @param array $args Optional. Override settings for this breadcrumb display.
 * @return string Breadcrumb HTML
 */
function nxt_get_breadcrumb($args = array()) {
	$plugin = NXT_Breadcrumb::get_instance();
	if ($plugin && $plugin->frontend) {
		return $plugin->frontend->get_breadcrumb($args);
	}
	return '';
}

/**
 * Check if current page should show breadcrumb
 *
 * @return bool
 */
function nxt_breadcrumb_should_show() {
	// Don't show on front page by default
	if (is_front_page()) {
		return false;
	}
	
	// Allow filtering
	return apply_filters('nxt_breadcrumb_should_show', true);
}

/**
 * Get breadcrumb items as array
 *
 * @param array $args Optional. Override settings.
 * @return array Breadcrumb items
 */
function nxt_get_breadcrumb_items($args = array()) {
	$plugin = NXT_Breadcrumb::get_instance();
	if ($plugin && $plugin->frontend) {
		$settings = $plugin->frontend->get_effective_settings($args);
		return $plugin->frontend->get_breadcrumb_items($settings);
	}
	return array();
}

/**
 * Get plugin settings
 *
 * @param string $key Optional. Specific setting key to retrieve.
 * @return mixed All settings array or specific setting value
 */
function nxt_breadcrumb_get_setting($key = null) {
	$plugin = NXT_Breadcrumb::get_instance();
	if ($plugin && $plugin->settings) {
		if ($key !== null) {
			return $plugin->settings->get_setting($key);
		}
		return $plugin->settings->get_settings();
	}
	return $key !== null ? null : array();
}

/**
 * Update plugin setting
 *
 * @param string $key Setting key
 * @param mixed $value Setting value
 * @return bool Success
 */
function nxt_breadcrumb_update_setting($key, $value) {
	$plugin = NXT_Breadcrumb::get_instance();
	if ($plugin && $plugin->settings) {
		return $plugin->settings->update_setting($key, $value);
	}
	return false;
}

/**
 * Check if Polylang is integrated and active
 *
 * @return bool
 */
function nxt_breadcrumb_is_polylang_active() {
	$plugin = NXT_Breadcrumb::get_instance();
	if ($plugin && $plugin->polylang) {
		return $plugin->polylang->is_active();
	}
	return false;
}

/**
 * Get current language (Polylang)
 *
 * @return string|null Language code or null if not available
 */
function nxt_breadcrumb_get_current_language() {
	$plugin = NXT_Breadcrumb::get_instance();
	if ($plugin && $plugin->polylang) {
		return $plugin->polylang->get_current_language();
	}
	return null;
}
