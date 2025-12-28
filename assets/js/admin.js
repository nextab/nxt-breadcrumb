/**
 * Admin JavaScript for NXT Breadcrumb
 */

(function($) {
	'use strict';
	
	// Main admin object
	const NXTBreadcrumbAdmin = {
		
		/**
		 * Initialize admin functionality
		 */
		init: function() {
			this.bindEvents();
			this.updatePreview();
		},
		
		/**
		 * Bind event listeners
		 */
		bindEvents: function() {
			// Update preview when settings change
			$(document).on('change', 'select[name="nxt_breadcrumb_settings[separator]"]', this.updatePreview.bind(this));
			$(document).on('change', 'input[name="nxt_breadcrumb_settings[show_home]"]', this.updatePreview.bind(this));
			$(document).on('input', 'input[name="nxt_breadcrumb_settings[home_label]"]', this.debounce(this.updatePreview.bind(this), 300));
			$(document).on('change', 'input[name="nxt_breadcrumb_settings[use_home_icon]"]', this.updatePreview.bind(this));
			$(document).on('change', 'input[name="nxt_breadcrumb_settings[show_parents]"]', this.updatePreview.bind(this));
			$(document).on('change', 'input[name="nxt_breadcrumb_settings[show_current]"]', this.updatePreview.bind(this));
			
			// Toggle home label field based on icon setting
			$(document).on('change', 'input[name="nxt_breadcrumb_settings[use_home_icon]"]', this.toggleHomeLabelField.bind(this));
			
			// Media uploader events
			$(document).on('click', '.nxt-upload-image-button', this.openMediaUploader.bind(this));
			$(document).on('click', '.nxt-remove-image-button', this.removeImage.bind(this));
			
			// Initialize state
			this.toggleHomeLabelField();
		},
		
		/**
		 * Update breadcrumb preview
		 */
		updatePreview: function() {
			const settings = this.getCurrentSettings();
			const preview = this.generatePreviewHTML(settings);
			
			$('#breadcrumb-preview .nxt-breadcrumb-preview-output').html(preview);
		},
		
		/**
		 * Get current form settings
		 */
		getCurrentSettings: function() {
			return {
				separator: $('select[name="nxt_breadcrumb_settings[separator]"]').val() || '»',
				show_home: $('input[name="nxt_breadcrumb_settings[show_home]"]').is(':checked'),
				home_label: $('input[name="nxt_breadcrumb_settings[home_label]"]').val() || 'Home',
				use_home_icon: $('input[name="nxt_breadcrumb_settings[use_home_icon]"]').is(':checked'),
				show_parents: $('input[name="nxt_breadcrumb_settings[show_parents]"]').is(':checked'),
				show_current: $('input[name="nxt_breadcrumb_settings[show_current]"]').is(':checked')
			};
		},
		
		/**
		 * Generate preview HTML
		 */
		generatePreviewHTML: function(settings) {
			const items = [];
			const separator = ' ' + this.escapeHtml(settings.separator) + ' ';
			
			// Home item
			if (settings.show_home) {
				if (settings.use_home_icon) {
					items.push('<span class="breadcrumb-home-icon">🏠</span>');
				} else {
					const homeLabel = settings.home_label || 'Home';
					items.push('<a href="#">' + this.escapeHtml(homeLabel) + '</a>');
				}
			}
			
			// Parent items
			if (settings.show_parents) {
				items.push('<a href="#">Beispiel Kategorie</a>');
			}
			
			// Current page
			if (settings.show_current) {
				items.push('<span class="breadcrumb-current">Aktuelle Seite</span>');
			}
			
			return items.join(separator);
		},
		
		/**
		 * Toggle home label field visibility
		 */
		toggleHomeLabelField: function() {
			const useIcon = $('input[name="nxt_breadcrumb_settings[use_home_icon]"]').is(':checked');
			const homeLabelRow = $('input[name="nxt_breadcrumb_settings[home_label]"]').closest('tr');
			
			if (useIcon) {
				homeLabelRow.hide();
			} else {
				homeLabelRow.show();
			}
		},
		
		/**
		 * Open WordPress Media Uploader
		 */
		openMediaUploader: function(e) {
			e.preventDefault();
			
			const button = $(e.currentTarget);
			const targetId = button.data('target');
			const $wrapper = button.closest('.nxt-breadcrumb-image-upload');
			const $input = $wrapper.find('#' + targetId);
			const $preview = $wrapper.find('.nxt-image-preview');
			const $removeButton = $wrapper.find('.nxt-remove-image-button');
			
			const mediaUploader = wp.media({
				title: 'Home-Icon auswählen',
				button: {
					text: 'Auswählen'
				},
				multiple: false,
				library: {
					type: 'image'
				}
			});
			
			mediaUploader.on('select', function() {
				const attachment = mediaUploader.state().get('selection').first().toJSON();
				
				$input.val(attachment.id);
				
				const imgUrl = attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
				$preview.html('<img src="' + imgUrl + '" style="max-width: 150px; height: auto; display: block;" />');
				
				$removeButton.show();
			});
			
			mediaUploader.open();
		},
		
		/**
		 * Remove selected image
		 */
		removeImage: function(e) {
			e.preventDefault();
			
			const button = $(e.currentTarget);
			const targetId = button.data('target');
			const $wrapper = button.closest('.nxt-breadcrumb-image-upload');
			const $input = $wrapper.find('#' + targetId);
			const $preview = $wrapper.find('.nxt-image-preview');
			
			$input.val('');
			$preview.html('');
			button.hide();
		},
		
		/**
		 * Escape HTML
		 */
		escapeHtml: function(text) {
			const div = document.createElement('div');
			div.textContent = text;
			return div.innerHTML;
		},
		
		/**
		 * Debounce function
		 */
		debounce: function(func, wait) {
			let timeout;
			return function executedFunction(...args) {
				const later = () => {
					clearTimeout(timeout);
					func(...args);
				};
				clearTimeout(timeout);
				timeout = setTimeout(later, wait);
			};
		}
	};
	
	// Initialize when document is ready
	$(document).ready(function() {
		// Only initialize on breadcrumb settings page
		if ($('body').hasClass('settings_page_nxt-breadcrumb-settings') || $('input[name="nxt_breadcrumb_settings[separator]"]').length) {
			NXTBreadcrumbAdmin.init();
		}
	});
	
})(jQuery);
