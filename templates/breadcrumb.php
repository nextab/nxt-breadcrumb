<?php
/**
 * Breadcrumb template
 * 
 * This template can be copied to your theme and customized.
 * Place it in: your-theme/nxt-breadcrumb/breadcrumb.php
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

// Get breadcrumb items
$items = nxt_get_breadcrumb_items();
$settings = nxt_breadcrumb_get_setting();

if (empty($items)) {
	return;
}

?>
<nav class="nxt-breadcrumb" aria-label="<?php esc_attr_e('Breadcrumb', 'nxt-breadcrumb'); ?>">
	<ol class="nxt-breadcrumb-list">
		<?php 
		$total_items = count($items);
		$current_index = 1;
		
		foreach ($items as $item): 
			$is_last = ($current_index === $total_items);
			$classes = array('nxt-breadcrumb-item');
			
			if ($is_last) {
				$classes[] = 'nxt-breadcrumb-current';
			}
		?>
			<li class="<?php echo esc_attr(implode(' ', $classes)); ?>">
				<?php if ($item['url'] && !$is_last): ?>
					<a href="<?php echo esc_url($item['url']); ?>">
						<?php echo $item['title']; ?>
					</a>
				<?php else: ?>
					<span><?php echo $item['title']; ?></span>
				<?php endif; ?>
				
				<?php if (!$is_last): ?>
					<span class="nxt-breadcrumb-separator"><?php echo esc_html($settings['separator']); ?></span>
				<?php endif; ?>
			</li>
		<?php 
			$current_index++;
		endforeach; 
		?>
	</ol>
</nav>
