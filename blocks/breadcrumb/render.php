<?php
/**
 * Server-side rendering für den NXT Breadcrumb Block
 *
 * @var array    $attributes Block-Attribute
 * @var string   $content    Block-Inhalt (leer bei diesem Block)
 * @var WP_Block $block      Block-Instanz
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

// Get plugin instance
$plugin = NXT_Breadcrumb::get_instance();
if (!$plugin || !$plugin->frontend) {
	return;
}

// Map block attributes to shortcode-style settings
$override_settings = array();

// Separator - nur überschreiben wenn nicht leer
if (!empty($attributes['separator'])) {
	$override_settings['separator'] = $attributes['separator'];
}

// Boolean attributes - immer überschreiben
$override_settings['show_home'] = $attributes['showHome'] ?? true;
$override_settings['show_parents'] = $attributes['showParents'] ?? true;
$override_settings['show_current'] = $attributes['showCurrent'] ?? true;
$override_settings['use_home_icon'] = $attributes['useHomeIcon'] ?? false;

// Home Label - nur überschreiben wenn nicht leer
if (!empty($attributes['homeLabel'])) {
	$override_settings['home_label'] = $attributes['homeLabel'];
}

// Get wrapper attributes (alignment, colors, spacing, etc.)
$wrapper_attributes = get_block_wrapper_attributes(array(
	'class' => 'nxt-breadcrumb-block'
));

// Get breadcrumb HTML
$breadcrumb_html = $plugin->frontend->get_breadcrumb($override_settings);

// Don't output anything if no breadcrumb items
if (empty($breadcrumb_html)) {
	return;
}

?>
<div <?php echo $wrapper_attributes; ?>>
	<?php echo $breadcrumb_html; ?>
</div>

