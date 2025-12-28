<?php
/**
 * Frontend functionality class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

class NXT_Breadcrumb_Frontend {
	
	/**
	 * Settings instance
	 */
	private $settings;
	
	/**
	 * Polylang integration instance
	 */
	private $polylang;
	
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
		add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
		add_shortcode('nxt_breadcrumb', array($this, 'breadcrumb_shortcode'));
		add_action('init', array($this, 'init_debug_mode'));
	}
	
	/**
	 * Set Polylang integration instance
	 */
	public function set_polylang($polylang) {
		$this->polylang = $polylang;
	}
	
	/**
	 * Enqueue frontend assets
	 */
	public function enqueue_frontend_assets() {
		// Only load CSS if setting is enabled
		if ($this->settings->get_setting('load_frontend_css', true)) {
			wp_enqueue_style(
				'nxt-breadcrumb-frontend',
				NXT_BREADCRUMB_PLUGIN_URL . 'assets/css/frontend.css',
				array(),
				NXT_BREADCRUMB_VERSION
			);
		}
		
		// Only load JS if setting is enabled and file exists
		if ($this->settings->get_setting('load_frontend_js', false)) {
			$js_file = NXT_BREADCRUMB_PLUGIN_DIR . 'assets/js/frontend.js';
			if (file_exists($js_file)) {
				wp_enqueue_script(
					'nxt-breadcrumb-frontend',
					NXT_BREADCRUMB_PLUGIN_URL . 'assets/js/frontend.js',
					array(),
					NXT_BREADCRUMB_VERSION,
					true
				);
			}
		}
	}
	
	/**
	 * Breadcrumb shortcode handler
	 */
	public function breadcrumb_shortcode($atts) {
		$atts = shortcode_atts(array(
			'separator' => null,
			'show_home' => null,
			'show_parents' => null,
			'show_current' => null,
			'home_label' => null,
			'use_home_icon' => null,
			'load_css' => null,
			'load_js' => null
		), $atts, 'nxt_breadcrumb');
		
		// Handle asset loading overrides for this specific shortcode
		$this->handle_shortcode_assets($atts);
		
		return $this->get_breadcrumb($atts);
	}
	
	/**
	 * Get breadcrumb HTML
	 */
	public function get_breadcrumb($override_settings = array()) {
		// Get settings (with overrides if provided)
		$settings = $this->get_effective_settings($override_settings);
		
		// Get breadcrumb items
		$items = $this->get_breadcrumb_items($settings);
		
		if (empty($items)) {
			return '';
		}
		
		// Build breadcrumb HTML
		$output = '<nav class="nxt-breadcrumb" aria-label="' . esc_attr__('Breadcrumb', 'nxt-breadcrumb') . '">';
		$output .= '<ol class="nxt-breadcrumb-list">';
		
		$total_items = count($items);
		$current_index = 1;
		
		foreach ($items as $item) {
			$is_last = ($current_index === $total_items);
			$classes = array('nxt-breadcrumb-item');
			
			if ($is_last) {
				$classes[] = 'nxt-breadcrumb-current';
			}
			
			$output .= '<li class="' . esc_attr(implode(' ', $classes)) . '">';
			
			if ($item['url'] && !$is_last) {
				$output .= '<a href="' . esc_url($item['url']) . '">';
				$output .= $item['title'];
				$output .= '</a>';
			} else {
				$output .= '<span>' . $item['title'] . '</span>';
			}
			
			// Add separator (except for last item)
			if (!$is_last) {
				$output .= '<span class="nxt-breadcrumb-separator">' . esc_html($settings['separator']) . '</span>';
			}
			
			$output .= '</li>';
			$current_index++;
		}
		
		$output .= '</ol>';
		$output .= '</nav>';
		
		return $output;
	}
	
	/**
	 * Get effective settings (merging user settings with overrides)
	 */
	public function get_effective_settings($overrides) {
		$settings = $this->settings->get_settings();
		
		// Apply overrides
		foreach ($overrides as $key => $value) {
			if ($value !== null) {
				$settings[$key] = $value;
			}
		}
		
		return $settings;
	}
	
	/**
	 * Get breadcrumb items
	 */
	public function get_breadcrumb_items($settings) {
		$items = array();
		
		// Add home item
		if ($settings['show_home']) {
			$items[] = $this->get_home_item($settings);
		}
		
		// Add parent items
		if ($settings['show_parents']) {
			$parent_items = $this->get_parent_items();
			$items = array_merge($items, $parent_items);
		}
		
		// Add current page item
		if ($settings['show_current']) {
			$current_item = $this->get_current_item();
			if ($current_item) {
				$items[] = $current_item;
			}
		}
		
		return apply_filters('nxt_breadcrumb_items', $items, $settings);
	}
	
	/**
	 * Get home item
	 */
	private function get_home_item($settings) {
		$home_url = $this->get_home_url();
		
		if ($settings['use_home_icon']) {
			if (!empty($settings['home_icon_image']) && is_numeric($settings['home_icon_image'])) {
				$image_url = wp_get_attachment_image_url($settings['home_icon_image'], 'thumbnail');
				if ($image_url) {
					$title = '<span class="nxt-breadcrumb-home-icon"><img src="' . esc_url($image_url) . '" alt="' . esc_attr__('Home', 'nxt-breadcrumb') . '" /></span>';
				} else {
					$title = '<span class="nxt-breadcrumb-home-icon"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px"><path d="M240-200h120v-240h240v240h120v-360L480-740 240-560v360Zm-80 80v-480l320-240 320 240v480H520v-240h-80v240H160Zm320-350Z"/></svg></span>';
				}
			} else {
				$title = '<span class="nxt-breadcrumb-home-icon"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px"><path d="M240-200h120v-240h240v240h120v-360L480-740 240-560v360Zm-80 80v-480l320-240 320 240v480H520v-240h-80v240H160Zm320-350Z"/></svg></span>';
			}
		} else {
			$title = !empty($settings['home_label']) ? esc_html($settings['home_label']) : __('Home', 'nxt-breadcrumb');
		}
		
		return array(
			'title' => $title,
			'url' => $home_url,
			'type' => 'home'
		);
	}
	
	/**
	 * Get home URL (with Polylang support)
	 */
	private function get_home_url() {
		// Use Polylang function if available (no language slug = current language)
		if (function_exists('pll_home_url')) {
			return pll_home_url();
		}
		
		return home_url('/');
	}
	
	/**
	 * Get parent items
	 */
	private function get_parent_items() {
		$items = array();
		
		if (is_page()) {
			$items = $this->get_page_parents();
		} elseif (is_single()) {
			$items = $this->get_post_parents();
		} elseif (is_category() || is_tag() || is_tax()) {
			$items = $this->get_taxonomy_parents();
		} elseif (is_archive()) {
			$items = $this->get_archive_parents();
		}
		
		return $items;
	}
	
	/**
	 * Get page parent items
	 */
	private function get_page_parents() {
		$items = array();
		$post = get_queried_object();
		
		if ($post && $post->post_parent) {
			$ancestors = get_post_ancestors($post);
			$ancestors = array_reverse($ancestors);
			
			foreach ($ancestors as $ancestor_id) {
				$ancestor = get_post($ancestor_id);
				if ($ancestor) {
					$items[] = array(
						'title' => esc_html($ancestor->post_title),
						'url' => get_permalink($ancestor),
						'type' => 'page'
					);
				}
			}
		}
		
		return $items;
	}
	
	/**
	 * Get post parent items (categories)
	 */
	private function get_post_parents() {
		$items = array();
		$post = get_queried_object();
		
		if ($post) {
			// Add blog page if set
			$blog_page_id = get_option('page_for_posts');
			if ($blog_page_id) {
				$blog_page = get_post($blog_page_id);
				if ($blog_page) {
					$items[] = array(
						'title' => esc_html($blog_page->post_title),
						'url' => get_permalink($blog_page),
						'type' => 'blog'
					);
				}
			}
			
			// Add primary category
			$categories = get_the_category($post->ID);
			if (!empty($categories)) {
				$primary_category = $categories[0];
				
				// Get category hierarchy
				$category_parents = get_category_parents($primary_category->term_id, true, '|||');
				if ($category_parents && $category_parents !== '') {
					$category_links = explode('|||', rtrim($category_parents, '|||'));
					foreach ($category_links as $category_link) {
						if (trim($category_link)) {
							// Extract title and URL from the link
							preg_match('/<a[^>]*href="([^"]*)"[^>]*>([^<]*)<\/a>/', $category_link, $matches);
							if (isset($matches[1]) && isset($matches[2])) {
								$items[] = array(
									'title' => esc_html($matches[2]),
									'url' => esc_url($matches[1]),
									'type' => 'category'
								);
							}
						}
					}
				}
			}
		}
		
		return $items;
	}
	
	/**
	 * Get taxonomy parent items
	 */
	private function get_taxonomy_parents() {
		$items = array();
		$term = get_queried_object();
		
		if ($term && $term->parent) {
			$ancestors = get_ancestors($term->term_id, $term->taxonomy);
			$ancestors = array_reverse($ancestors);
			
			foreach ($ancestors as $ancestor_id) {
				$ancestor = get_term($ancestor_id, $term->taxonomy);
				if ($ancestor && !is_wp_error($ancestor)) {
					$items[] = array(
						'title' => esc_html($ancestor->name),
						'url' => get_term_link($ancestor),
						'type' => 'taxonomy'
					);
				}
			}
		}
		
		return $items;
	}
	
	/**
	 * Get archive parent items
	 */
	private function get_archive_parents() {
		$items = array();
		
		// Add blog page if on date archive
		if (is_date()) {
			$blog_page_id = get_option('page_for_posts');
			if ($blog_page_id) {
				$blog_page = get_post($blog_page_id);
				if ($blog_page) {
					$items[] = array(
						'title' => esc_html($blog_page->post_title),
						'url' => get_permalink($blog_page),
						'type' => 'blog'
					);
				}
			}
		}
		
		return $items;
	}
	
	/**
	 * Get current item
	 */
	private function get_current_item() {
		$title = $this->get_current_page_title();
		
		if (!$title) {
			return null;
		}
		
		return array(
			'title' => esc_html($title),
			'url' => null, // Current page should not be linked
			'type' => 'current'
		);
	}
	
	/**
	 * Get current page title
	 */
	private function get_current_page_title() {
		if (is_front_page()) {
			return null; // Don't show title for front page
		}
		
		if (is_home()) {
			$blog_page_id = get_option('page_for_posts');
			if ($blog_page_id) {
				return get_the_title($blog_page_id);
			}
			return __('Blog', 'nxt-breadcrumb');
		}
		
		if (is_singular()) {
			// Get the clean title with Divi/ACF compatibility
			return $this->get_clean_singular_title();
		}
		
		if (is_category()) {
			return single_cat_title('', false);
		}
		
		if (is_tag()) {
			return single_tag_title('', false);
		}
		
		if (is_tax()) {
			return single_term_title('', false);
		}
		
		if (is_author()) {
			return get_the_author();
		}
		
		if (is_date()) {
			if (is_year()) {
				return get_the_date('Y');
			}
			if (is_month()) {
				return get_the_date('F Y');
			}
			if (is_day()) {
				return get_the_date();
			}
		}
		
		if (is_search()) {
			return sprintf(__('Suchergebnisse für: %s', 'nxt-breadcrumb'), get_search_query());
		}
		
		if (is_404()) {
			return __('Seite nicht gefunden', 'nxt-breadcrumb');
		}
		
		// Fallback
		return get_the_title();
	}
	
	/**
	 * Handle asset loading overrides for shortcode
	 */
	private function handle_shortcode_assets($atts) {
		// Force load CSS if shortcode requests it
		if (isset($atts['load_css']) && $atts['load_css'] === 'true') {
			if (!wp_style_is('nxt-breadcrumb-frontend', 'enqueued')) {
				wp_enqueue_style(
					'nxt-breadcrumb-frontend',
					NXT_BREADCRUMB_PLUGIN_URL . 'assets/css/frontend.css',
					array(),
					NXT_BREADCRUMB_VERSION
				);
			}
		}
		
		// Force load JS if shortcode requests it
		if (isset($atts['load_js']) && $atts['load_js'] === 'true') {
			$js_file = NXT_BREADCRUMB_PLUGIN_DIR . 'assets/js/frontend.js';
			if (file_exists($js_file) && !wp_script_is('nxt-breadcrumb-frontend', 'enqueued')) {
				wp_enqueue_script(
					'nxt-breadcrumb-frontend',
					NXT_BREADCRUMB_PLUGIN_URL . 'assets/js/frontend.js',
					array(),
					NXT_BREADCRUMB_VERSION,
					true
				);
			}
		}
	}
	
	/**
	 * Get clean singular title (Divi/ACF compatible)
	 */
	private function get_clean_singular_title() {
		global $post;
		
		if (!$post) {
			return get_the_title();
		}
		
		// Elegant solution: get_queried_object bypasses Divi's manipulation
		// while remaining minimal and using WordPress core functions
		$queried_object = get_queried_object();
		$clean_title = get_the_title(); // Default
		$filtered_title = get_the_title(); // For comparison/debug
		
		// If we have a valid queried object, use its ID for the title
		if ($queried_object && isset($queried_object->ID)) {
			$clean_title = get_the_title($queried_object->ID);
		}
		
		// Debug output during breadcrumb generation (if enabled)
		if ($this->settings->get_setting('enable_debug_mode', false) && 
		    current_user_can('manage_options') && 
		    isset($_GET['debug_breadcrumb'])) {
			$this->log_queried_object_debug($clean_title, $filtered_title, $queried_object);
		}
		
		// Allow manual override via filter
		$clean_title = apply_filters('nxt_breadcrumb_page_title', $clean_title, $post);
		
		// ACF field override (if exists) - use queried object ID if available
		if (function_exists('get_field')) {
			$acf_id = ($queried_object && isset($queried_object->ID)) ? $queried_object->ID : null;
			$custom_breadcrumb_title = get_field('inhalt_title', $acf_id);
			if (!empty($custom_breadcrumb_title)) {
				$clean_title = $custom_breadcrumb_title;
			}
		}
		
		return $clean_title;
	}
	
	/**
	 * Log queried object debug information during breadcrumb generation
	 */
	private function log_queried_object_debug($clean_title, $filtered_title, $queried_object) {
		static $debug_logged = false;
		
		// Only log once per request to avoid spam
		if ($debug_logged) {
			return;
		}
		$debug_logged = true;
		
		$queried_id = ($queried_object && isset($queried_object->ID)) ? $queried_object->ID : 'N/A';
		$current_post_id = get_the_ID();
		
		// Output inline debug for breadcrumb generation timing
		echo '<!-- NXT Breadcrumb Queried Object Debug: ';
		echo 'Current Post ID: ' . esc_html($current_post_id) . ' | ';
		echo 'Queried Object ID: ' . esc_html($queried_id) . ' | ';
		echo 'Clean Title (queried): ' . esc_html($clean_title) . ' | ';
		echo 'Filtered Title: ' . esc_html($filtered_title) . ' | ';
		echo 'Solution: ' . ($clean_title === $filtered_title ? 'NOT NEEDED' : 'FIXED BY queried_object') . ' ';
		echo '-->';
	}
	
	/**
	 * Initialize debug mode
	 */
	public function init_debug_mode() {
		// Check if debug mode is enabled in settings AND user has permissions AND debug parameter is set
		if ($this->settings->get_setting('enable_debug_mode', false) && 
		    current_user_can('manage_options') && 
		    isset($_GET['debug_breadcrumb'])) {
			add_action('wp_footer', array($this, 'render_debug_output'));
		}
	}
	
	/**
	 * Render debug output
	 */
	public function render_debug_output() {
		global $post;
		if (!$post) {
			return;
		}
		
		$template = get_page_template_slug($post->ID) ?: 'default';
		
		if (function_exists('get_field')) {
			$custom_title = get_field('breadcrumb_title', $post->ID) ?: 'None';
		} else {
			$custom_title = 'ACF not active';
		}
		
		$clean_title = $this->get_clean_singular_title();
		
		// Queried object comparison for debug
		$queried_object = get_queried_object();
		$clean_title_queried = ($queried_object && isset($queried_object->ID)) ? get_the_title($queried_object->ID) : 'N/A';
		$filtered_title_direct = get_the_title();
		$current_post_id = get_the_ID();
		$queried_id = ($queried_object && isset($queried_object->ID)) ? $queried_object->ID : 'N/A';
		
		?>
		<div style="position: fixed; top: 20px; right: 20px; background: #000; color: #fff; padding: 15px; z-index: 999999; border-radius: 5px; font-family: monospace; font-size: 11px; max-width: 350px; box-shadow: 0 4px 8px rgba(0,0,0,0.3);">
			<strong style="color: #4CAF50;">🔧 NXT Breadcrumb Queried Object Debug</strong><br><br>
			<strong>Current Post ID:</strong> <span style="color: #FF6B6B;"><?php echo esc_html($current_post_id); ?></span><br>
			<strong>Queried Object ID:</strong> <span style="color: #4CAF50;"><?php echo esc_html($queried_id); ?></span><br>
			<strong>Title (queried):</strong> <span style="color: #4CAF50;"><?php echo esc_html($clean_title_queried); ?></span><br>
			<strong>Title (direct):</strong> <span style="color: #FF6B6B;"><?php echo esc_html($filtered_title_direct); ?></span><br>
			<strong>🎯 Solution:</strong> <span style="color: #FFD700;"><?php echo ($clean_title_queried === $filtered_title_direct) ? 'NOT NEEDED' : 'FIXED BY queried_object'; ?></span><br>
			<strong>Final Breadcrumb Title:</strong> <span style="color: #FFD700;"><?php echo esc_html($clean_title); ?></span><br>
			<strong>Template:</strong> <?php echo esc_html($template); ?><br>
			<strong>ACF Breadcrumb Title:</strong> <?php echo esc_html($custom_title); ?><br>
			<strong>Divi Active:</strong> <?php echo function_exists('et_divi_fonts_url') ? 'YES' : 'NO'; ?><br>
			<strong>Hook:</strong> wp_footer<br>
			<br>
			<small style="color: #ccc;">Elegant solution: get_the_title(get_queried_object()->ID)</small>
		</div>
		<?php
	}
	
	/**
	 * Display breadcrumb (template function)
	 */
	public function display_breadcrumb($override_settings = array()) {
		echo $this->get_breadcrumb($override_settings);
	}
	
}