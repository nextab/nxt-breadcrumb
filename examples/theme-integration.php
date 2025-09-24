<?php
/**
 * Beispiele für die Theme-Integration
 * 
 * Diese Datei zeigt verschiedene Möglichkeiten, wie das NXT Breadcrumb Plugin
 * in Ihrem WordPress-Theme verwendet werden kann.
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Beispiel 1: Einfache Integration in header.php oder template-Dateien
 */
function theme_show_breadcrumb() {
	// Prüfen ob Plugin aktiv ist und Breadcrumb angezeigt werden soll
	if (function_exists('nxt_breadcrumb') && nxt_breadcrumb_should_show()) {
		echo '<div class="container">';
		nxt_breadcrumb();
		echo '</div>';
	}
}

/**
 * Beispiel 2: Automatische Integration über Hook
 */
function theme_auto_breadcrumb() {
	// Breadcrumb automatisch nach dem Header anzeigen
	if (function_exists('nxt_breadcrumb') && !is_front_page()) {
		echo '<section class="breadcrumb-section">';
		nxt_breadcrumb();
		echo '</section>';
	}
}
add_action('wp_body_open', 'theme_auto_breadcrumb');

/**
 * Beispiel 3: Angepasste Breadcrumb mit eigenen Einstellungen
 */
function theme_custom_breadcrumb() {
	if (function_exists('nxt_breadcrumb')) {
		$custom_args = array(
			'separator' => '/',
			'show_home' => true,
			'home_label' => 'Startseite',
			'use_home_icon' => false,
			'show_current' => false // Aktuelle Seite nicht anzeigen
		);
		
		nxt_breadcrumb($custom_args);
	}
}

/**
 * Beispiel 4: Breadcrumb nur auf bestimmten Seiten anzeigen
 */
function theme_conditional_breadcrumb() {
	// Nur auf Posts, Pages und Archiven anzeigen
	if (function_exists('nxt_breadcrumb') && (is_single() || is_page() || is_archive())) {
		nxt_breadcrumb();
	}
}

/**
 * Beispiel 5: Breadcrumb mit Wrapper und zusätzlichen CSS-Klassen
 */
function theme_wrapped_breadcrumb($additional_classes = '') {
	if (function_exists('nxt_get_breadcrumb')) {
		$breadcrumb = nxt_get_breadcrumb();
		
		if ($breadcrumb) {
			echo '<div class="breadcrumb-wrapper ' . esc_attr($additional_classes) . '">';
			echo $breadcrumb;
			echo '</div>';
		}
	}
}

/**
 * Beispiel 6: Mehrsprachige Breadcrumb mit Polylang
 */
function theme_multilingual_breadcrumb() {
	if (function_exists('nxt_breadcrumb') && nxt_breadcrumb_is_polylang_active()) {
		$current_lang = nxt_breadcrumb_get_current_language();
		
		// Sprachspezifische Home-Labels
		$home_labels = array(
			'de' => 'Startseite',
			'en' => 'Home',
			'fr' => 'Accueil'
		);
		
		$home_label = isset($home_labels[$current_lang]) ? $home_labels[$current_lang] : 'Home';
		
		nxt_breadcrumb(array(
			'home_label' => $home_label
		));
	}
}

/**
 * Beispiel 7: Eigene Breadcrumb-Items hinzufügen
 */
function theme_custom_breadcrumb_items($items, $settings) {
	// Beispiel: "Shop" Link vor Produktkategorien hinzufügen
	if (is_singular('product') || is_tax('product_cat')) {
		$shop_item = array(
			'title' => 'Shop',
			'url' => get_permalink(wc_get_page_id('shop')),
			'type' => 'shop'
		);
		
		// Shop-Item nach Home einfügen
		$new_items = array();
		foreach ($items as $index => $item) {
			$new_items[] = $item;
			if (isset($item['type']) && $item['type'] === 'home') {
				$new_items[] = $shop_item;
			}
		}
		return $new_items;
	}
	
	return $items;
}
add_filter('nxt_breadcrumb_items', 'theme_custom_breadcrumb_items', 10, 2);

/**
 * Beispiel 8: Breadcrumb-Anzeige steuern
 */
function theme_control_breadcrumb_display($should_show) {
	// Nicht auf benutzerdefinierten Post-Types anzeigen
	if (is_singular() && !in_array(get_post_type(), array('post', 'page'))) {
		return false;
	}
	
	// Nicht in bestimmten Kategorien anzeigen
	if (is_category(array('hidden', 'private'))) {
		return false;
	}
	
	return $should_show;
}
add_filter('nxt_breadcrumb_should_show', 'theme_control_breadcrumb_display');

/**
 * Beispiel 9: Breadcrumb in Widget verwenden
 */
function theme_breadcrumb_widget() {
	if (function_exists('nxt_get_breadcrumb') && !is_front_page()) {
		$breadcrumb = nxt_get_breadcrumb(array(
			'separator' => '»',
			'show_current' => false
		));
		
		if ($breadcrumb) {
			echo '<div class="widget breadcrumb-widget">';
			echo '<h3>Sie sind hier:</h3>';
			echo $breadcrumb;
			echo '</div>';
		}
	}
}

/**
 * Beispiel 10: JSON-LD Structured Data für Breadcrumb
 */
function theme_breadcrumb_structured_data() {
	if (function_exists('nxt_get_breadcrumb_items') && !is_front_page()) {
		$items = nxt_get_breadcrumb_items();
		
		if (count($items) > 1) {
			$structured_data = array(
				'@context' => 'https://schema.org',
				'@type' => 'BreadcrumbList',
				'itemListElement' => array()
			);
			
			foreach ($items as $index => $item) {
				if ($item['url']) {
					$structured_data['itemListElement'][] = array(
						'@type' => 'ListItem',
						'position' => $index + 1,
						'name' => strip_tags($item['title']),
						'item' => $item['url']
					);
				}
			}
			
			echo '<script type="application/ld+json">' . wp_json_encode($structured_data) . '</script>';
		}
	}
}
add_action('wp_head', 'theme_breadcrumb_structured_data');

/**
 * Beispiel 11: Shortcode für Gutenberg Blocks
 */
function theme_register_breadcrumb_shortcode() {
	// Shortcode bereits vom Plugin registriert, kann aber erweitert werden
	add_shortcode('custom_breadcrumb', function($atts) {
		$atts = shortcode_atts(array(
			'class' => 'custom-breadcrumb',
			'separator' => '→',
			'show_home' => 'true',
			'show_current' => 'true'
		), $atts);
		
		if (function_exists('nxt_get_breadcrumb')) {
			$breadcrumb = nxt_get_breadcrumb(array(
				'separator' => $atts['separator'],
				'show_home' => $atts['show_home'] === 'true',
				'show_current' => $atts['show_current'] === 'true'
			));
			
			return '<div class="' . esc_attr($atts['class']) . '">' . $breadcrumb . '</div>';
		}
		
		return '';
	});
}
add_action('init', 'theme_register_breadcrumb_shortcode');

/**
 * Beispiel 12: Zusätzliche Plugin-Action-Links hinzufügen
 * (nur als Referenz - nicht in eigenem Code verwenden)
 */
function theme_add_more_plugin_links($links, $file) {
	if ($file === 'nxt-breadcrumb/nxt-breadcrumb.php') {
		$documentation_link = sprintf(
			'<a href="%s" target="_blank">%s</a>',
			'https://nextab.de/plugins/nxt-breadcrumb/docs',
			__('Dokumentation', 'textdomain')
		);
		
		$support_link = sprintf(
			'<a href="%s" target="_blank">%s</a>',
			'https://nextab.de/support',
			__('Support', 'textdomain')
		);
		
		// Links hinzufügen
		$links[] = $documentation_link;
		$links[] = $support_link;
	}
	
	return $links;
}
// add_filter('plugin_action_links', 'theme_add_more_plugin_links', 10, 2);

/**
 * Beispiel 13: CSS-freie Implementierung für vollständige Theme-Kontrolle
 */
function theme_setup_css_free_breadcrumb() {
	// Plugin-CSS und Plugin-JS deaktivieren
	if (function_exists('nxt_breadcrumb_update_setting')) {
		nxt_breadcrumb_update_setting('load_frontend_css', false);
		nxt_breadcrumb_update_setting('load_frontend_js', false);
	}
	
	// Eigene CSS-Styles über Theme laden
	wp_enqueue_style(
		'custom-breadcrumb',
		get_template_directory_uri() . '/assets/css/breadcrumb.css',
		array(),
		wp_get_theme()->get('Version')
	);
	
	// Eigenes JavaScript über Theme laden (falls benötigt)
	wp_enqueue_script(
		'custom-breadcrumb-js',
		get_template_directory_uri() . '/assets/js/breadcrumb.js',
		array(),
		wp_get_theme()->get('Version'),
		true
	);
}
add_action('wp_enqueue_scripts', 'theme_setup_css_free_breadcrumb');

/**
 * Beispiel 14: Minimal-CSS für schnelle Theme-Integration
 * Fügen Sie dies zu Ihrer style.css hinzu:
 */
/*
.nxt-breadcrumb {
	margin: 1rem 0;
	font-size: 0.875rem;
	color: #666;
}

.nxt-breadcrumb-list {
	margin: 0;
	padding: 0;
	list-style: none;
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
}

.nxt-breadcrumb-item {
	display: flex;
	align-items: center;
}

.nxt-breadcrumb-item a {
	color: var(--link-color, #0073aa);
	text-decoration: none;
}

.nxt-breadcrumb-item a:hover {
	text-decoration: underline;
}

.nxt-breadcrumb-current span {
	color: var(--text-color, #333);
	font-weight: 500;
}

.nxt-breadcrumb-separator {
	color: #999;
	margin: 0 0.25rem;
}
*/

/**
 * Beispiel 15: Vanilla JavaScript statt jQuery für eigene Erweiterungen
 */
function theme_add_custom_breadcrumb_js() {
	?>
	<script>
	document.addEventListener('DOMContentLoaded', function() {
		// Beispiel: Breadcrumb-Klicks verfolgen
		const breadcrumbLinks = document.querySelectorAll('.nxt-breadcrumb a');
		
		breadcrumbLinks.forEach(function(link) {
			link.addEventListener('click', function(e) {
				// Analytics-Tracking ohne jQuery
				if (typeof gtag !== 'undefined') {
					gtag('event', 'breadcrumb_click', {
						'breadcrumb_text': this.textContent.trim(),
						'breadcrumb_url': this.href
					});
				}
			});
		});
		
		// Beispiel: Responsive Breadcrumb-Verhalten
		function handleBreadcrumbResize() {
			const breadcrumb = document.querySelector('.nxt-breadcrumb');
			if (!breadcrumb) return;
			
			if (window.innerWidth < 768) {
				breadcrumb.classList.add('mobile');
			} else {
				breadcrumb.classList.remove('mobile');
			}
		}
		
		window.addEventListener('resize', handleBreadcrumbResize);
		handleBreadcrumbResize(); // Initial call
	});
	</script>
	<?php
}
add_action('wp_footer', 'theme_add_custom_breadcrumb_js');

/**
 * Beispiel 18: Divi Theme Builder Kompatibilität
 */
function theme_divi_breadcrumb_compatibility() {
	// Manueller Title-Override für spezifische Seiten
	add_filter('nxt_breadcrumb_page_title', function($title, $post) {
		// Für bestimmte Template-IDs den ACF-Titel verwenden
		if (function_exists('get_field')) {
			$page_template = get_field('page_template', $post->ID);
			if ($page_template === 'service_page') {
				$service_title = get_field('service_name', $post->ID);
				if (!empty($service_title)) {
					return $service_title;
				}
			}
		}
		
		return $title;
	}, 10, 2);
}
add_action('init', 'theme_divi_breadcrumb_compatibility');

/**
 * Beispiel 19: ACF Breadcrumb-Titel Feld einrichten
 */
function theme_add_acf_breadcrumb_field() {
	// Dieses Beispiel zeigt, wie Sie ein ACF-Feld für 
	// individuelle Breadcrumb-Titel erstellen können
	
	/*
	ACF Field Group: "Breadcrumb Einstellungen"
	Field Name: breadcrumb_title
	Field Type: Text
	Instructions: Lassen Sie dieses Feld leer, um den Standard-Seitentitel zu verwenden.
	*/
}

/**
 * Beispiel 20: Divi Title-Probleme debuggen
 */
function theme_debug_divi_titles() {
	if (current_user_can('manage_options') && isset($_GET['debug_breadcrumb'])) {
		add_action('wp_footer', function() {
			global $post;
			if ($post) {
				echo '<div style="position: fixed; top: 0; right: 0; background: #000; color: #fff; padding: 10px; z-index: 9999;">';
				echo '<strong>Breadcrumb Debug:</strong><br>';
				echo 'Original Title: ' . esc_html($post->post_title) . '<br>';
				echo 'Filtered Title: ' . esc_html(get_the_title()) . '<br>';
				echo 'Template: ' . esc_html(get_page_template_slug($post->ID)) . '<br>';
				if (function_exists('get_field')) {
					$custom_title = get_field('breadcrumb_title', $post->ID);
					echo 'ACF Breadcrumb Title: ' . esc_html($custom_title ?: 'None') . '<br>';
				}
				echo '</div>';
			}
		});
	}
}
add_action('init', 'theme_debug_divi_titles');

/**
 * Beispiel 16: Shortcode mit Asset-Overrides verwenden
 */
function theme_conditional_breadcrumb_with_assets() {
	// Beispiel für eine spezielle Seite, die eigene CSS/JS benötigt
	if (is_page('special-page')) {
		// Plugin-Assets global deaktiviert, aber für diese Seite via Shortcode aktivieren
		echo do_shortcode('[nxt_breadcrumb load_css="true" load_js="true" separator="→" show_current="false"]');
	} else {
		// Normale Breadcrumb ohne Assets
		echo do_shortcode('[nxt_breadcrumb]');
	}
}

/**
 * Beispiel 17: Programmatische Breadcrumb mit Asset-Control
 */
function theme_programmatic_breadcrumb_with_assets() {
	// Assets nur laden wenn bestimmte Bedingung erfüllt ist
	$load_assets = is_single() && has_category('interactive');
	
	if (function_exists('nxt_get_breadcrumb')) {
		// Temporär Assets aktivieren falls benötigt
		if ($load_assets) {
			wp_enqueue_style('nxt-breadcrumb-frontend');
			// wp_enqueue_script('nxt-breadcrumb-frontend'); // falls JS-Datei existiert
		}
		
		echo nxt_get_breadcrumb(array(
			'separator' => $load_assets ? '•' : '»',
			'show_current' => !$load_assets
		));
	}
}
