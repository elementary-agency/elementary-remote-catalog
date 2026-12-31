/**
 * Elementary Remote Catalog Gutenberg Block (`elementary-remote-catalog/carousel`)
 * Vanilla WordPress block script (no-build, WP 6.5 – 7.2 compatible, free of deprecated components).
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.blockEditor || ! wp.components ) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var Placeholder = wp.components.Placeholder;
	var Button = wp.components.Button;

	var data = window.elementaryRcBlockData || {};
	var catalogs = Array.isArray( data.catalogs ) ? data.catalogs : [];
	var i18n = data.i18n || {};

	/**
	 * Builds the brand carousel SVG icon in the requested color.
	 *
	 * @param {string} color Hex color for strokes and fills.
	 * @return {Object} React/WP element.
	 */
	function createBrandIcon( color ) {
		return el(
			'svg',
			{
				xmlns: 'http://www.w3.org/2000/svg',
				viewBox: '0 0 24 24',
				width: '24',
				height: '24',
			},
			el( 'rect', {
				x: '2.25',
				y: '5',
				width: '3.75',
				height: '9',
				rx: '1',
				fill: 'none',
				stroke: color,
				strokeWidth: '1.5',
			} ),
			el( 'rect', {
				x: '8',
				y: '3',
				width: '8',
				height: '13',
				rx: '2',
				fill: color,
			} ),
			el( 'rect', {
				x: '18',
				y: '5',
				width: '3.75',
				height: '9',
				rx: '1',
				fill: 'none',
				stroke: color,
				strokeWidth: '1.5',
			} ),
			el( 'circle', {
				cx: '7.75',
				cy: '19.5',
				r: '0.85',
				fill: color,
			} ),
			el( 'rect', {
				x: '10',
				y: '18.75',
				width: '4',
				height: '1.5',
				rx: '0.75',
				fill: color,
			} ),
			el( 'circle', {
				cx: '16.25',
				cy: '19.5',
				r: '0.85',
				fill: color,
			} )
		);
	}

	var blockIcon = createBrandIcon( '#6431f6' );
	var badgeIcon = createBrandIcon( '#FFFFFF' );

	/**
	 * Looks up a catalog metadata object by numeric ID.
	 *
	 * @param {number} id Catalog post ID.
	 * @return {Object|null}
	 */
	function findCatalog( id ) {
		var target = parseInt( id, 10 ) || 0;
		if ( ! target ) {
			return null;
		}
		for ( var i = 0; i < catalogs.length; i++ ) {
			if ( parseInt( catalogs[ i ].id, 10 ) === target ) {
				return catalogs[ i ];
			}
		}
		return null;
	}

	/**
	 * Maps sync status key to pill class and text.
	 *
	 * @param {Object} catalog Catalog summary item.
	 * @return {{className: string, text: string}}
	 */
	function getStatusPill( catalog ) {
		var countText =
			catalog.countLabel ||
			String( catalog.itemCount || 0 ) + ' ' + ( i18n.itemsSuffix || 'items' );

		if ( catalog.syncStatus === 'ok' ) {
			return {
				className: 'erc-block-pill erc-block-pill-ok',
				text: ( i18n.statusOk || 'Healthy' ) + ' · ' + countText,
			};
		}
		if ( catalog.syncStatus === 'warning' ) {
			return {
				className: 'erc-block-pill erc-block-pill-warning',
				text: ( i18n.statusWarning || 'Preserved' ) + ' · ' + countText,
			};
		}
		if ( catalog.syncStatus === 'error' ) {
			return {
				className: 'erc-block-pill erc-block-pill-error',
				text: ( i18n.statusError || 'Error' ) + ' · ' + countText,
			};
		}
		return {
			className: 'erc-block-pill erc-block-pill-idle',
			text: ( i18n.statusIdle || 'Pending' ) + ' · ' + countText,
		};
	}

	registerBlockType( 'elementary-remote-catalog/carousel', {
		apiVersion: 3,
		title: i18n.blockTitle || 'Remote Catalog Carousel',
		description:
			i18n.blockDescription ||
			'Displays remote store product covers in a persistent-cached, responsive carousel.',
		icon: blockIcon,
		category: 'widgets',
		keywords: [ 'elementary', 'remote', 'catalog', 'carousel', 'slider' ],
		attributes: {
			catalogId: {
				type: 'number',
				default: 0,
			},
		},
		supports: {
			html: false,
		},

		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var catalogId = parseInt( attributes.catalogId, 10 ) || 0;
			var selectedCatalog = findCatalog( catalogId );
			var blockProps = useBlockProps();

			var selectOptions = [
				{
					label: i18n.selectOption || '— Select a catalog —',
					value: '0',
				},
			];

			catalogs.forEach( function ( c ) {
				var suffix = c.postStatus !== 'publish' ? ' (' + ( i18n.draftBadge || 'Draft' ) + ')' : '';
				selectOptions.push( {
					label: c.title + ' (#' + c.id + ')' + suffix,
					value: String( c.id ),
				} );
			} );

			function onSelectChange( nextVal ) {
				setAttributes( {
					catalogId: parseInt( nextVal, 10 ) || 0,
				} );
			}

			// Right sidebar Inspector Controls.
			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{
						title: i18n.panelTitle || 'Catalog Settings',
						initialOpen: true,
					},
					el( SelectControl, {
						label: i18n.selectLabel || 'Select Catalog',
						value: String( catalogId ),
						options: selectOptions,
						onChange: onSelectChange,
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el(
						'div',
						{
							style: {
								display: 'flex',
								flexWrap: 'wrap',
								gap: '8px',
								marginTop: '14px',
							},
						},
						selectedCatalog && selectedCatalog.editUrl
							? el(
									Button,
									{
										variant: 'secondary',
										href: selectedCatalog.editUrl,
										target: '_blank',
									},
									i18n.editCatalogBtn || 'Edit Catalog'
							  )
							: null,
						data.newCatalogUrl
							? el(
									Button,
									{
										variant: 'tertiary',
										href: data.newCatalogUrl,
										target: '_blank',
									},
									i18n.createCatalogBtn || 'Create New Catalog'
							  )
							: null
					)
				)
			);

			// State 1: No catalogs exist yet in WordPress.
			if ( catalogs.length === 0 ) {
				return el(
					Fragment,
					null,
					inspector,
					el(
						'div',
						blockProps,
						el(
							Placeholder,
							{
								icon: blockIcon,
								label: i18n.blockTitle || 'Remote Catalog Carousel',
								instructions:
									i18n.noCatalogsNotice ||
									'No Remote Catalog entries have been created yet.',
							},
							data.newCatalogUrl
								? el(
										Button,
										{
											variant: 'primary',
											href: data.newCatalogUrl,
											target: '_blank',
										},
										i18n.createCatalogBtn || 'Create New Catalog'
								  )
								: null
						)
					)
				);
			}

			// State 2: Catalog not selected yet or deleted.
			if ( ! selectedCatalog ) {
				var instructions =
					catalogId > 0
						? ( i18n.missingCatalog || 'The selected catalog could not be found or was deleted. Please select another catalog.' )
						: ( i18n.placeholderDesc || 'Choose a saved Remote Catalog showcase to display on the frontend.' );

				return el(
					Fragment,
					null,
					inspector,
					el(
						'div',
						blockProps,
						el(
							Placeholder,
							{
								icon: blockIcon,
								label: i18n.blockTitle || 'Remote Catalog Carousel',
								instructions: instructions,
							},
							el(
								'div',
								{ style: { minWidth: '260px', maxWidth: '380px', width: '100%' } },
								el( SelectControl, {
									label: i18n.selectLabel || 'Select Catalog',
									hideLabelFromVision: true,
									value: String( catalogId ),
									options: selectOptions,
									onChange: onSelectChange,
									__nextHasNoMarginBottom: true,
									__next40pxDefaultSize: true,
								} )
							)
						)
					)
				);
			}

			// State 3: Valid catalog selected — render summary & cached cover thumbnails.
			var pill = getStatusPill( selectedCatalog );
			var thumbs = Array.isArray( selectedCatalog.thumbs ) ? selectedCatalog.thumbs : [];

			return el(
				Fragment,
				null,
				inspector,
				el(
					'div',
					blockProps,
					el(
						'div',
						{ className: 'erc-block-card' },
						el(
							'div',
							{ className: 'erc-block-header' },
							el(
								'div',
								{ className: 'erc-block-title-wrap' },
								el( 'span', { className: 'erc-block-brand' }, badgeIcon ),
								el( 'strong', { className: 'erc-block-title' }, selectedCatalog.title ),
								selectedCatalog.postStatus !== 'publish'
									? el(
											'span',
											{ className: 'erc-block-pill erc-block-pill-draft' },
											i18n.draftBadge || 'Draft'
									  )
									: null,
								el( 'span', { className: pill.className }, pill.text )
							),
							selectedCatalog.editUrl
								? el(
										'a',
										{
											className: 'erc-block-edit-link',
											href: selectedCatalog.editUrl,
											target: '_blank',
											rel: 'noopener noreferrer',
										},
										i18n.editCatalogBtn || 'Edit Catalog'
								  )
								: null
						),
						el(
							'div',
							{ className: 'erc-block-meta' },
							el(
								'span',
								null,
								selectedCatalog.storeHost || ( i18n.noSource || 'Store URL not configured' )
							),
							el(
								'span',
								null,
								selectedCatalog.categories || ( i18n.allCategories || 'All categories' )
							),
							el( 'span', null, selectedCatalog.columns ),
							el( 'code', null, '[elementary_remote_catalog id="' + selectedCatalog.id + '"]' )
						),
						thumbs.length > 0
							? el(
									'div',
									{ className: 'erc-block-thumbs' },
									thumbs.map( function ( item, idx ) {
										return el(
											'div',
											{ className: 'erc-block-thumb', key: idx },
											el(
												'div',
												{ className: 'erc-block-thumb-media' },
												item.image_url
													? el( 'img', {
															src: item.image_url,
															alt: item.title || '',
													  } )
													: el(
															'span',
															{ className: 'erc-block-thumb-empty' },
															i18n.noCover || 'No Cover'
													  )
											),
											el(
												'div',
												{ className: 'erc-block-thumb-title' },
												item.title || ''
											)
										);
									} )
							  )
							: el(
									'div',
									{ className: 'erc-block-empty-note' },
									i18n.emptyCacheNote ||
										'No cached products in this catalog yet. Click "Sync Now" on the catalog edit screen.'
							  )
					)
				)
			);
		},

		save: function () {
			return null;
		},
	} );
} )( window.wp );