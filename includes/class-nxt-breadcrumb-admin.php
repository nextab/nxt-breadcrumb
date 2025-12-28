<?php
/**
 * Admin functionality class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

class NXT_Breadcrumb_Admin {
	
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
		add_action('admin_menu', array($this, 'add_admin_menu'));
		add_action('admin_init', array($this, 'register_settings'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
		add_filter('plugin_action_links_' . NXT_BREADCRUMB_PLUGIN_BASENAME, array($this, 'add_plugin_action_links'));
	}
	
	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_options_page(
			__('Breadcrumb Einstellungen', 'nxt-breadcrumb'),
			__('Breadcrumb', 'nxt-breadcrumb'),
			'manage_options',
			'nxt-breadcrumb-settings',
			array($this, 'render_settings_page')
		);
	}
	
	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting(
			'nxt_breadcrumb_settings_group',
			NXT_Breadcrumb_Settings::OPTION_NAME,
			array($this, 'sanitize_settings')
		);
		
		// General settings section
		add_settings_section(
			'nxt_breadcrumb_general_section',
			__('Allgemeine Einstellungen', 'nxt-breadcrumb'),
			array($this, 'render_general_section_description'),
			'nxt-breadcrumb-settings'
		);
		
		// Asset settings section
		add_settings_section(
			'nxt_breadcrumb_assets_section',
			__('Frontend-Assets', 'nxt-breadcrumb'),
			array($this, 'render_assets_section_description'),
			'nxt-breadcrumb-settings'
		);
		
		// Separator field
		add_settings_field(
			'separator',
			__('Trennzeichen', 'nxt-breadcrumb'),
			array($this, 'render_separator_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_general_section'
		);
		
		// Show home field
		add_settings_field(
			'show_home',
			__('Home-Link anzeigen', 'nxt-breadcrumb'),
			array($this, 'render_show_home_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_general_section'
		);
		
		// Home label field
		add_settings_field(
			'home_label',
			__('Home-Link Bezeichnung', 'nxt-breadcrumb'),
			array($this, 'render_home_label_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_general_section'
		);
		
		// Use home icon field
		add_settings_field(
			'use_home_icon',
			__('Home-Icon verwenden', 'nxt-breadcrumb'),
			array($this, 'render_use_home_icon_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_general_section'
		);
		
		// Show parents field
		add_settings_field(
			'show_parents',
			__('Parent-Elemente anzeigen', 'nxt-breadcrumb'),
			array($this, 'render_show_parents_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_general_section'
		);
		
		// Show current field
		add_settings_field(
			'show_current',
			__('Aktuelle Seite anzeigen', 'nxt-breadcrumb'),
			array($this, 'render_show_current_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_general_section'
		);
		
		// Load frontend CSS field
		add_settings_field(
			'load_frontend_css',
			__('CSS-Dateien laden', 'nxt-breadcrumb'),
			array($this, 'render_load_frontend_css_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_assets_section'
		);
		
		// Load frontend JS field
		add_settings_field(
			'load_frontend_js',
			__('JavaScript-Dateien laden', 'nxt-breadcrumb'),
			array($this, 'render_load_frontend_js_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_assets_section'
		);
		
		// Enable debug mode field
		add_settings_field(
			'enable_debug_mode',
			__('Debug-Modus aktivieren', 'nxt-breadcrumb'),
			array($this, 'render_enable_debug_mode_field'),
			'nxt-breadcrumb-settings',
			'nxt_breadcrumb_assets_section'
		);
	}
	
	/**
	 * Enqueue admin assets
	 */
	public function enqueue_admin_assets($hook) {
		if ($hook !== 'settings_page_nxt-breadcrumb-settings') {
			return;
		}
		
		wp_enqueue_media();
		
		wp_enqueue_style(
			'nxt-breadcrumb-admin',
			NXT_BREADCRUMB_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			NXT_BREADCRUMB_VERSION
		);
		
		wp_enqueue_script(
			'nxt-breadcrumb-admin',
			NXT_BREADCRUMB_PLUGIN_URL . 'assets/js/admin.js',
			array('jquery'),
			NXT_BREADCRUMB_VERSION,
			true
		);
	}
	
	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		if (!current_user_can('manage_options')) {
			wp_die(__('Sie haben keine Berechtigung, auf diese Seite zuzugreifen.', 'nxt-breadcrumb'));
		}
		
		// Handle form submission
		if (isset($_POST['submit'])) {
			check_admin_referer('nxt_breadcrumb_settings_nonce');
			
			$new_settings = array();
			$new_settings['separator'] = sanitize_text_field($_POST['nxt_breadcrumb_settings']['separator'] ?? '»');
			$new_settings['show_home'] = isset($_POST['nxt_breadcrumb_settings']['show_home']);
			$new_settings['home_label'] = sanitize_text_field($_POST['nxt_breadcrumb_settings']['home_label'] ?? 'Home');
			$new_settings['use_home_icon'] = isset($_POST['nxt_breadcrumb_settings']['use_home_icon']);
			$new_settings['home_icon_image'] = absint($_POST['nxt_breadcrumb_settings']['home_icon_image'] ?? 0);
			$new_settings['show_parents'] = isset($_POST['nxt_breadcrumb_settings']['show_parents']);
			$new_settings['show_current'] = isset($_POST['nxt_breadcrumb_settings']['show_current']);
			$new_settings['load_frontend_css'] = isset($_POST['nxt_breadcrumb_settings']['load_frontend_css']);
			$new_settings['load_frontend_js'] = isset($_POST['nxt_breadcrumb_settings']['load_frontend_js']);
			$new_settings['enable_debug_mode'] = isset($_POST['nxt_breadcrumb_settings']['enable_debug_mode']);
			
			$this->settings->update_settings($new_settings);
			
			echo '<div class="notice notice-success is-dismissible"><p>' . __('Einstellungen gespeichert.', 'nxt-breadcrumb') . '</p></div>';
		}
		
		$current_settings = $this->settings->get_settings();
		
		// Debug: Output current settings (remove this after testing)
		// echo '<pre style="background: #f1f1f1; padding: 10px; margin: 10px 0;">DEBUG - Current Settings: ' . print_r($current_settings, true) . '</pre>';
		?>
		<div class="wrap">
			<h1><?php echo esc_html(get_admin_page_title()); ?></h1>
			
			<form method="post" action="">
				<?php wp_nonce_field('nxt_breadcrumb_settings_nonce'); ?>
				
				<table class="form-table">
					<tbody>
						<tr>
							<th scope="row">
								<label for="separator"><?php _e('Trennzeichen', 'nxt-breadcrumb'); ?></label>
							</th>
							<td>
								<select name="nxt_breadcrumb_settings[separator]" id="separator">
									<?php foreach ($this->settings->get_available_separators() as $value => $label): ?>
										<option value="<?php echo esc_attr($value); ?>" <?php selected($current_settings['separator'], $value); ?>>
											<?php echo esc_html($label); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php _e('Wählen Sie das Trennzeichen zwischen den Breadcrumb-Elementen.', 'nxt-breadcrumb'); ?></p>
							</td>
						</tr>
						
						<tr>
							<th scope="row"><?php _e('Home-Link anzeigen', 'nxt-breadcrumb'); ?></th>
							<td>
								<fieldset>
									<label for="show_home">
										<input name="nxt_breadcrumb_settings[show_home]" type="checkbox" id="show_home" value="1" <?php checked($current_settings['show_home']); ?>>
										<?php _e('Home-Link im Breadcrumb anzeigen', 'nxt-breadcrumb'); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						
						<tr>
							<th scope="row">
								<label for="home_label"><?php _e('Home-Link Bezeichnung', 'nxt-breadcrumb'); ?></label>
							</th>
							<td>
								<input name="nxt_breadcrumb_settings[home_label]" type="text" id="home_label" value="<?php echo esc_attr($current_settings['home_label']); ?>" class="regular-text">
								<p class="description"><?php _e('Text für den Home-Link. Leer lassen für Standard "Home".', 'nxt-breadcrumb'); ?></p>
							</td>
						</tr>
						
						<tr>
							<th scope="row"><?php _e('Home-Icon verwenden', 'nxt-breadcrumb'); ?></th>
							<td>
								<fieldset>
									<label for="use_home_icon">
										<input name="nxt_breadcrumb_settings[use_home_icon]" type="checkbox" id="use_home_icon" value="1" <?php checked($current_settings['use_home_icon']); ?>>
										<?php _e('Haus-Symbol anstelle von Text verwenden', 'nxt-breadcrumb'); ?>
									</label>
									<p class="description"><?php _e('Wenn aktiviert, wird ein Haus-Symbol anstelle des Home-Textes angezeigt.', 'nxt-breadcrumb'); ?></p>
								</fieldset>
							</td>
						</tr>
						
						<tr>
							<th scope="row">
								<label for="home_icon_image"><?php _e('Eigenes Home-Icon', 'nxt-breadcrumb'); ?></label>
							</th>
							<td>
								<?php
								$image_id = $current_settings['home_icon_image'];
								$image_url = $image_id ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';
								?>
								<div class="nxt-breadcrumb-image-upload">
									<input type="hidden" name="nxt_breadcrumb_settings[home_icon_image]" id="home_icon_image" value="<?php echo esc_attr($image_id); ?>" />
									<button type="button" class="button nxt-upload-image-button" data-target="home_icon_image">
										<?php _e('Bild auswählen', 'nxt-breadcrumb'); ?>
									</button>
									<button type="button" class="button nxt-remove-image-button" data-target="home_icon_image" <?php echo !$image_id ? 'style="display:none;"' : ''; ?>>
										<?php _e('Bild entfernen', 'nxt-breadcrumb'); ?>
									</button>
									<div class="nxt-image-preview" style="margin-top: 10px;">
										<?php if ($image_url): ?>
											<img src="<?php echo esc_url($image_url); ?>" style="max-width: 150px; height: auto; display: block;" />
										<?php endif; ?>
									</div>
								</div>
								<p class="description"><?php _e('Wählen Sie ein eigenes Bild aus der Mediathek für das Home-Icon. Wird nur verwendet, wenn "Home-Icon verwenden" aktiviert ist.', 'nxt-breadcrumb'); ?></p>
							</td>
						</tr>
						
						<tr>
							<th scope="row"><?php _e('Parent-Elemente anzeigen', 'nxt-breadcrumb'); ?></th>
							<td>
								<fieldset>
									<label for="show_parents">
										<input name="nxt_breadcrumb_settings[show_parents]" type="checkbox" id="show_parents" value="1" <?php checked($current_settings['show_parents']); ?>>
										<?php _e('Übergeordnete Seiten im Breadcrumb anzeigen', 'nxt-breadcrumb'); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						
						<tr>
							<th scope="row"><?php _e('Aktuelle Seite anzeigen', 'nxt-breadcrumb'); ?></th>
							<td>
								<fieldset>
									<label for="show_current">
										<input name="nxt_breadcrumb_settings[show_current]" type="checkbox" id="show_current" value="1" <?php checked($current_settings['show_current']); ?>>
										<?php _e('Aktuelle Seite/Beitrag im Breadcrumb anzeigen', 'nxt-breadcrumb'); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						
					</tbody>
				</table>
				
				<!-- NXT Breadcrumb: Frontend-Assets Section START -->
				<h2 style="color: #0073aa; border-bottom: 1px solid #ddd; padding-bottom: 10px;">🎨 Frontend-Assets</h2>
				<p><strong>Hier können Sie global festlegen, welche Plugin-Dateien im Frontend geladen werden sollen. Diese Einstellungen können per Shortcode überschrieben werden.</strong></p>
				
				<table class="form-table">
					<tbody>
						<tr>
							<th scope="row">CSS-Dateien laden</th>
							<td>
								<fieldset>
									<label for="load_frontend_css">
										<input name="nxt_breadcrumb_settings[load_frontend_css]" type="checkbox" id="load_frontend_css" value="1" <?php checked($current_settings['load_frontend_css']); ?>>
										Plugin-CSS im Frontend laden
									</label>
									<p class="description">
										<strong>Wichtig:</strong> 
										Deaktivieren Sie diese Option, um alle Plugin-Styles global zu deaktivieren. Sie können dann das Styling komplett über Ihr Theme übernehmen.
										<br>
										Shortcode-Override: <code>[nxt_breadcrumb load_css="true"]</code>
									</p>
								</fieldset>
							</td>
						</tr>
						
						<tr>
							<th scope="row">JavaScript-Dateien laden</th>
							<td>
								<fieldset>
									<label for="load_frontend_js">
										<input name="nxt_breadcrumb_settings[load_frontend_js]" type="checkbox" id="load_frontend_js" value="1" <?php checked($current_settings['load_frontend_js']); ?>>
										Plugin-JavaScript im Frontend laden
									</label>
									<p class="description">
										Aktivieren Sie diese Option nur, wenn zukünftige Frontend-Funktionalitäten JavaScript benötigen.
										<br>
										Shortcode-Override: <code>[nxt_breadcrumb load_js="true"]</code>
									</p>
								</fieldset>
							</td>
						</tr>
						
						<tr>
							<th scope="row">Debug-Modus aktivieren</th>
							<td>
								<fieldset>
									<label for="enable_debug_mode">
										<input name="nxt_breadcrumb_settings[enable_debug_mode]" type="checkbox" id="enable_debug_mode" value="1" <?php checked($current_settings['enable_debug_mode']); ?>>
										Debug-Modus für Entwickler aktivieren
									</label>
									<p class="description">
										<strong style="color: #d63638;">⚠️ Sicherheitswarnung:</strong> 
										Aktivieren Sie diese Option nur temporär zu Debugging-Zwecken. Der Debug-Modus zeigt interne Informationen an.
										<?php if ($current_settings['enable_debug_mode']): ?>
										<br><br>
										<strong>🔧 Debug-Links:</strong><br>
										<a href="<?php echo esc_url(home_url('/?debug_breadcrumb=1')); ?>" target="_blank" class="button button-small">Debug Homepage</a>
										<a href="<?php echo esc_url(admin_url('edit.php?post_type=page')); ?>" class="button button-small">Seiten auswählen</a>
										<br><small>Fügen Sie <code>?debug_breadcrumb=1</code> an jede URL an, die Sie debuggen möchten.</small>
										<?php endif; ?>
									</p>
								</fieldset>
							</td>
						</tr>
					</tbody>
				</table>
				<!-- NXT Breadcrumb: Frontend-Assets Section END -->
				
				<?php submit_button(); ?>
			</form>
			
			<div class="nxt-breadcrumb-preview">
				<h3><?php _e('Vorschau', 'nxt-breadcrumb'); ?></h3>
				<div id="breadcrumb-preview" class="breadcrumb-preview-container">
					<?php $this->render_preview($current_settings); ?>
				</div>
			</div>
		</div>
		<?php
	}
	
	/**
	 * Render breadcrumb preview
	 */
	private function render_preview($settings) {
		$preview_items = array();
		
		if ($settings['show_home']) {
			if ($settings['use_home_icon']) {
				if (!empty($settings['home_icon_image']) && is_numeric($settings['home_icon_image'])) {
					$image_url = wp_get_attachment_image_url($settings['home_icon_image'], 'thumbnail');
					if ($image_url) {
						$preview_items[] = '<span class="breadcrumb-home-icon"><img src="' . esc_url($image_url) . '" alt="Home" style="max-height: 1.5em; width: auto; vertical-align: middle;" /></span>';
					} else {
						$preview_items[] = '<span class="breadcrumb-home-icon">🏠</span>';
					}
				} else {
					$preview_items[] = '<span class="breadcrumb-home-icon">🏠</span>';
				}
			} else {
				$home_label = !empty($settings['home_label']) ? $settings['home_label'] : __('Home', 'nxt-breadcrumb');
				$preview_items[] = '<a href="#">' . esc_html($home_label) . '</a>';
			}
		}
		
		if ($settings['show_parents']) {
			$preview_items[] = '<a href="#">' . __('Beispiel Kategorie', 'nxt-breadcrumb') . '</a>';
		}
		
		if ($settings['show_current']) {
			$preview_items[] = '<span class="breadcrumb-current">' . __('Aktuelle Seite', 'nxt-breadcrumb') . '</span>';
		}
		
		$separator = ' ' . esc_html($settings['separator']) . ' ';
		echo '<div class="nxt-breadcrumb-preview-output">' . implode($separator, $preview_items) . '</div>';
	}
	
	/**
	 * Render general section description
	 */
	public function render_general_section_description() {
		echo '<p>' . __('Konfigurieren Sie hier die Anzeige Ihrer Breadcrumb-Navigation.', 'nxt-breadcrumb') . '</p>';
	}
	
	/**
	 * Render assets section description
	 */
	public function render_assets_section_description() {
		echo '<p>' . __('Hier können Sie global festlegen, welche Plugin-Dateien im Frontend geladen werden sollen. Diese Einstellungen können per Shortcode überschrieben werden.', 'nxt-breadcrumb') . '</p>';
	}
	
	/**
	 * Add plugin action links
	 */
	public function add_plugin_action_links($links) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url('options-general.php?page=nxt-breadcrumb-settings'),
			__('Einstellungen', 'nxt-breadcrumb')
		);
		
		// Add settings link at the beginning
		array_unshift($links, $settings_link);
		
		return $links;
	}
	
	/**
	 * Sanitize settings
	 */
	public function sanitize_settings($input) {
		// This will be handled by the Settings class
		return $this->settings->sanitize_settings($input);
	}
}
