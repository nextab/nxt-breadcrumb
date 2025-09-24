<?php
/**
 * Polylang integration class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

class NXT_Breadcrumb_Polylang {
	
	/**
	 * Settings instance
	 */
	private $settings;
	
	/**
	 * Check if Polylang is active
	 */
	private $is_polylang_active;
	
	/**
	 * Constructor
	 */
	public function __construct($settings) {
		$this->settings = $settings;
		$this->is_polylang_active = $this->check_polylang_active();
		$this->init_hooks();
	}
	
	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		if ($this->is_polylang_active) {
			add_action('init', array($this, 'init_polylang_integration'));
		}
	}
	
	/**
	 * Check if Polylang is active
	 */
	private function check_polylang_active() {
		return function_exists('pll_current_language') && function_exists('pll_home_url');
	}
	
	/**
	 * Initialize Polylang integration
	 */
	public function init_polylang_integration() {
		// Hook into frontend class to provide multilingual home URL
		add_filter('nxt_breadcrumb_home_url', array($this, 'get_polylang_home_url'));
		add_filter('nxt_breadcrumb_items', array($this, 'filter_breadcrumb_items'), 10, 2);
	}
	
	/**
	 * Get home URL for current language
	 */
	public function get_home_url() {
		if (!$this->is_polylang_active) {
			return home_url('/');
		}
		
		$current_lang = pll_current_language();
		
		if ($current_lang) {
			return pll_home_url($current_lang);
		}
		
		return home_url('/');
	}
	
	/**
	 * Filter for Polylang home URL
	 */
	public function get_polylang_home_url($home_url) {
		return $this->get_home_url();
	}
	
	/**
	 * Filter breadcrumb items for multilingual support
	 */
	public function filter_breadcrumb_items($items, $settings) {
		if (!$this->is_polylang_active) {
			return $items;
		}
		
		// Update home item URL if exists
		foreach ($items as &$item) {
			if (isset($item['type']) && $item['type'] === 'home') {
				$item['url'] = $this->get_home_url();
				break;
			}
		}
		
		// Translate parent pages/posts if they have translations
		$items = $this->translate_breadcrumb_items($items);
		
		return $items;
	}
	
	/**
	 * Translate breadcrumb items to current language
	 */
	private function translate_breadcrumb_items($items) {
		$current_lang = pll_current_language();
		
		if (!$current_lang) {
			return $items;
		}
		
		foreach ($items as &$item) {
			if (isset($item['type'])) {
				switch ($item['type']) {
					case 'page':
					case 'blog':
						$item = $this->translate_page_item($item, $current_lang);
						break;
					case 'category':
						$item = $this->translate_category_item($item, $current_lang);
						break;
					case 'taxonomy':
						$item = $this->translate_taxonomy_item($item, $current_lang);
						break;
				}
			}
		}
		
		return $items;
	}
	
	/**
	 * Translate page item
	 */
	private function translate_page_item($item, $current_lang) {
		if (!isset($item['url'])) {
			return $item;
		}
		
		// Extract post ID from URL
		$post_id = url_to_postid($item['url']);
		
		if ($post_id) {
			$translated_post_id = pll_get_post($post_id, $current_lang);
			
			if ($translated_post_id && $translated_post_id !== $post_id) {
				$translated_post = get_post($translated_post_id);
				if ($translated_post) {
					$item['title'] = esc_html($translated_post->post_title);
					$item['url'] = get_permalink($translated_post_id);
				}
			}
		}
		
		return $item;
	}
	
	/**
	 * Translate category item
	 */
	private function translate_category_item($item, $current_lang) {
		if (!isset($item['url'])) {
			return $item;
		}
		
		// Try to get term from URL
		$term = $this->get_term_from_url($item['url']);
		
		if ($term) {
			$translated_term_id = pll_get_term($term->term_id, $current_lang);
			
			if ($translated_term_id && $translated_term_id !== $term->term_id) {
				$translated_term = get_term($translated_term_id, $term->taxonomy);
				if ($translated_term && !is_wp_error($translated_term)) {
					$item['title'] = esc_html($translated_term->name);
					$item['url'] = get_term_link($translated_term);
				}
			}
		}
		
		return $item;
	}
	
	/**
	 * Translate taxonomy item
	 */
	private function translate_taxonomy_item($item, $current_lang) {
		return $this->translate_category_item($item, $current_lang);
	}
	
	/**
	 * Get term from URL
	 */
	private function get_term_from_url($url) {
		// Parse URL to get term
		$path = parse_url($url, PHP_URL_PATH);
		
		if (!$path) {
			return null;
		}
		
		// Remove leading slash and home path
		$home_path = parse_url(home_url(), PHP_URL_PATH);
		if ($home_path) {
			$path = str_replace($home_path, '', $path);
		}
		$path = ltrim($path, '/');
		
		// Try to find term by slug
		$path_parts = explode('/', $path);
		$slug = end($path_parts);
		
		if ($slug) {
			// Try different taxonomies
			$taxonomies = array('category', 'post_tag');
			$taxonomies = array_merge($taxonomies, get_taxonomies(array('public' => true, '_builtin' => false)));
			
			foreach ($taxonomies as $taxonomy) {
				$term = get_term_by('slug', $slug, $taxonomy);
				if ($term && !is_wp_error($term)) {
					return $term;
				}
			}
		}
		
		return null;
	}
	
	/**
	 * Get current language
	 */
	public function get_current_language() {
		if (!$this->is_polylang_active) {
			return null;
		}
		
		return pll_current_language();
	}
	
	/**
	 * Get available languages
	 */
	public function get_available_languages() {
		if (!$this->is_polylang_active) {
			return array();
		}
		
		return pll_the_languages(array('raw' => 1));
	}
	
	/**
	 * Check if Polylang is active and ready
	 */
	public function is_active() {
		return $this->is_polylang_active;
	}
	
	/**
	 * Get language name
	 */
	public function get_language_name($lang_code = null) {
		if (!$this->is_polylang_active) {
			return '';
		}
		
		if (!$lang_code) {
			$lang_code = $this->get_current_language();
		}
		
		$languages = $this->get_available_languages();
		
		if (isset($languages[$lang_code])) {
			return $languages[$lang_code]['name'];
		}
		
		return '';
	}
	
	/**
	 * Add language-specific settings support
	 */
	public function get_language_specific_setting($key, $lang_code = null) {
		if (!$lang_code) {
			$lang_code = $this->get_current_language();
		}
		
		// Check for language-specific setting
		$lang_key = $key . '_' . $lang_code;
		$lang_setting = $this->settings->get_setting($lang_key);
		
		if ($lang_setting !== null) {
			return $lang_setting;
		}
		
		// Fallback to default setting
		return $this->settings->get_setting($key);
	}
}
