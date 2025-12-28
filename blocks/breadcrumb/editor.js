/**
 * NXT Breadcrumb - Gutenberg Block Editor Script
 * 
 * Vanilla JS mit wp.element (WordPress' React-Wrapper) - kein Build-Prozess nötig.
 */
(function() {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { 
		PanelBody, 
		ToggleControl, 
		TextControl,
		Placeholder,
		Spinner,
		Disabled
	} = wp.components;
	const { __ } = wp.i18n;
	const { createElement: el, Fragment, useState, useEffect } = wp.element;
	const { useSelect } = wp.data;
	const ServerSideRender = wp.serverSideRender;

	/**
	 * Block Icon (SVG)
	 */
	const blockIcon = el('svg', {
		xmlns: 'http://www.w3.org/2000/svg',
		viewBox: '0 0 24 24',
		width: 24,
		height: 24
	}, el('path', {
		d: 'M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z',
		fill: 'currentColor'
	}), el('path', {
		d: 'M4 6L2.59 7.41 7.17 12l-4.58 4.59L4 18l6-6z',
		fill: 'currentColor'
	}));

	/**
	 * Get global settings for defaults
	 */
	const getDefaultSettings = () => {
		return window.nxtBreadcrumbSettings ?? {
			separator: '»',
			show_home: true,
			show_parents: true,
			show_current: true,
			home_label: 'Home',
			use_home_icon: false
		};
	};

	/**
	 * Edit Component
	 */
	const Edit = (props) => {
		const { attributes, setAttributes, isSelected } = props;
		const { 
			separator, 
			showHome, 
			showParents, 
			showCurrent, 
			homeLabel, 
			useHomeIcon 
		} = attributes;

		const defaults = getDefaultSettings();
		const blockProps = useBlockProps({
			className: 'nxt-breadcrumb-block-editor'
		});

		// Helper: Get effective value (attribute or global default)
		const getEffectiveValue = (attrValue, defaultKey) => {
			if (attrValue === '' || attrValue === undefined) {
				return defaults[defaultKey] ?? '';
			}
			return attrValue;
		};

		// Build attributes for ServerSideRender
		const renderAttributes = {
			separator: separator,
			showHome: showHome,
			showParents: showParents,
			showCurrent: showCurrent,
			homeLabel: homeLabel,
			useHomeIcon: useHomeIcon
		};

		// Inspector Controls
		const inspectorControls = el(InspectorControls, {},
			el(PanelBody, {
				title: __('Breadcrumb Einstellungen', 'nxt-breadcrumb'),
				initialOpen: true
			},
				// Show Home Toggle
				el(ToggleControl, {
					label: __('Home anzeigen', 'nxt-breadcrumb'),
					help: showHome 
						? __('Home-Link wird angezeigt.', 'nxt-breadcrumb')
						: __('Home-Link wird ausgeblendet.', 'nxt-breadcrumb'),
					checked: showHome,
					onChange: (value) => setAttributes({ showHome: value })
				}),

				// Use Home Icon Toggle (nur wenn showHome aktiv)
				showHome && el(ToggleControl, {
					label: __('Home als Icon', 'nxt-breadcrumb'),
					help: useHomeIcon 
						? __('Zeigt ein Haus-Icon statt Text.', 'nxt-breadcrumb')
						: __('Zeigt Text-Label für Home.', 'nxt-breadcrumb'),
					checked: useHomeIcon,
					onChange: (value) => setAttributes({ useHomeIcon: value })
				}),

				// Home Label (nur wenn showHome aktiv und kein Icon)
				showHome && !useHomeIcon && el(TextControl, {
					label: __('Home-Label', 'nxt-breadcrumb'),
					help: __('Text für den Home-Link. Leer = globale Einstellung.', 'nxt-breadcrumb'),
					value: homeLabel,
					placeholder: defaults.home_label ?? 'Home',
					onChange: (value) => setAttributes({ homeLabel: value })
				}),

				// Show Parents Toggle
				el(ToggleControl, {
					label: __('Eltern-Seiten anzeigen', 'nxt-breadcrumb'),
					help: showParents 
						? __('Übergeordnete Seiten werden angezeigt.', 'nxt-breadcrumb')
						: __('Nur Home und aktuelle Seite.', 'nxt-breadcrumb'),
					checked: showParents,
					onChange: (value) => setAttributes({ showParents: value })
				}),

				// Show Current Toggle
				el(ToggleControl, {
					label: __('Aktuelle Seite anzeigen', 'nxt-breadcrumb'),
					help: showCurrent 
						? __('Aktuelle Seite am Ende anzeigen.', 'nxt-breadcrumb')
						: __('Aktuelle Seite ausblenden.', 'nxt-breadcrumb'),
					checked: showCurrent,
					onChange: (value) => setAttributes({ showCurrent: value })
				})
			),

			el(PanelBody, {
				title: __('Darstellung', 'nxt-breadcrumb'),
				initialOpen: false
			},
				// Separator
				el(TextControl, {
					label: __('Trennzeichen', 'nxt-breadcrumb'),
					help: __('Zeichen zwischen den Breadcrumb-Elementen. Leer = globale Einstellung.', 'nxt-breadcrumb'),
					value: separator,
					placeholder: defaults.separator ?? '»',
					onChange: (value) => setAttributes({ separator: value })
				})
			)
		);

		// Block Content with Live Preview
		const blockContent = el('div', blockProps,
			el(Disabled, {},
				el(ServerSideRender, {
					block: 'nxt/breadcrumb',
					attributes: renderAttributes,
					EmptyResponsePlaceholder: () => el(Placeholder, {
						icon: blockIcon,
						label: __('Breadcrumb', 'nxt-breadcrumb')
					}, el('p', {}, __('Keine Breadcrumb-Vorschau auf der Startseite verfügbar.', 'nxt-breadcrumb'))),
					ErrorResponsePlaceholder: () => el(Placeholder, {
						icon: blockIcon,
						label: __('Breadcrumb', 'nxt-breadcrumb')
					}, el('p', {}, __('Fehler beim Laden der Vorschau.', 'nxt-breadcrumb'))),
					LoadingResponsePlaceholder: () => el(Placeholder, {
						icon: blockIcon,
						label: __('Breadcrumb', 'nxt-breadcrumb')
					}, el(Spinner, {}))
				})
			)
		);

		return el(Fragment, {},
			inspectorControls,
			blockContent
		);
	};

	/**
	 * Register Block
	 */
	registerBlockType('nxt/breadcrumb', {
		icon: blockIcon,
		edit: Edit,
		save: () => null // Server-side rendering
	});

})();

