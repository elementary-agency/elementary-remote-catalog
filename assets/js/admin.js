/**
 * Elementary Remote Catalog Admin UI Controller
 * Handles tabs, conditional toggles, WP Color Picker (with rgba/CSS fallback),
 * shortcode clipboard copy, and live AJAX Store API synchronization.
 */
( function ( $ ) {
	'use strict';

	var config = window.elementaryRcAdmin || {};
	var i18n = config.i18n || {};

	/**
	 * 1. Tab Navigation with sessionStorage persistence per catalog post.
	 */
	function initTabs() {
		var $wrap = $( '.erc-admin-wrap' );
		if ( ! $wrap.length ) {
			return;
		}

		var postId = $wrap.attr( 'data-post-id' ) || '0';
		var storageKey = 'elementary_rc_tab_' + postId;

		function activateTab( tabId ) {
			var $targetBtn = $wrap.find( '.erc-tab-btn[data-erc-tab="' + tabId + '"]' );
			var $targetPanel = $wrap.find( '#' + tabId );

			if ( ! $targetBtn.length || ! $targetPanel.length ) {
				return;
			}

			$wrap.find( '.erc-tab-btn' ).removeClass( 'is-active' ).attr( 'aria-selected', 'false' );
			$wrap.find( '.erc-tab-panel' ).removeClass( 'is-active' );

			$targetBtn.addClass( 'is-active' ).attr( 'aria-selected', 'true' );
			$targetPanel.addClass( 'is-active' );

			try {
				window.sessionStorage.setItem( storageKey, tabId );
			} catch ( err ) {
				// Ignore storage quota / private mode errors.
			}
		}

		$wrap.on( 'click', '.erc-tab-btn', function () {
			var tabId = $( this ).attr( 'data-erc-tab' );
			if ( tabId ) {
				activateTab( tabId );
			}
		} );

		try {
			var savedTab = window.sessionStorage.getItem( storageKey );
			if ( savedTab ) {
				activateTab( savedTab );
			}
		} catch ( err ) {
			// Ignore storage read errors.
		}
	}

	/**
	 * 2. Conditional Field Visibility (Checkboxes & Read More Mode Select).
	 */
	function initConditionalFields() {
		$( '[data-erc-toggle-target]' ).each( function () {
			var $checkbox = $( this );
			var selector = $checkbox.attr( 'data-erc-toggle-target' );

			function syncToggle() {
				if ( $checkbox.is( ':checked' ) ) {
					$( selector ).show();
				} else {
					$( selector ).hide();
				}
			}

			$checkbox.on( 'change', syncToggle );
			syncToggle();
		} );

		var $rmMode = $( '#erc_readmore_mode' );
		if ( $rmMode.length ) {
			var syncReadMore = function () {
				var mode = $rmMode.val();
				$( '.erc-cond-rm-active' ).toggle( mode !== 'none' );
				$( '.erc-cond-rm-inline' ).toggle( mode === 'inline' );
				$( '.erc-cond-rm-button' ).toggle( mode === 'button' );
			};

			$rmMode.on( 'change', syncReadMore );
			syncReadMore();
		}
	}

	/**
	 * 3. Color Inputs: Initializes WP Color Picker for 3/6-digit hex values,
	 * while preserving rgba(), transparent, #8-digit-hex, and var(--wp--preset--*) tokens.
	 */
	function initColorPickers() {
		if ( ! $.fn.wpColorPicker ) {
			return;
		}

		var hexRegex = /^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/;

		$( '.erc-color-input' ).each( function () {
			var $input = $( this );
			var val = $.trim( $input.val() );

			if ( val === '' || hexRegex.test( val ) ) {
				$input.wpColorPicker();
				return;
			}

			// Non-hex CSS token (e.g. rgba(255, 255, 255, 0.92)): render live CSS swatch without corrupting value.
			var $wrap = $( '<div class="erc-css-color-wrap"></div>' );
			var $swatch = $( '<span class="erc-css-color-swatch"></span>' );
			var $fill = $( '<span class="erc-css-color-swatch-fill"></span>' ).css( 'background-color', val );
			var $paletteBtn = $( '<button type="button" class="button button-small"></button>' ).text(
				i18n.paletteBtn || 'Palette'
			);

			$swatch.append( $fill );
			$input.wrap( $wrap );
			$input.before( $swatch );
			$input.after( $paletteBtn );

			$input.on( 'input change', function () {
				$fill.css( 'background-color', '' );
				$fill.css( 'background-color', $.trim( $input.val() ) );
			} );

			$paletteBtn.on( 'click', function () {
				var fallbackHex = $input.attr( 'data-default-color' ) || '#ffffff';
				if ( ! hexRegex.test( $.trim( $input.val() ) ) ) {
					$input.val( fallbackHex );
				}
				var $parentWrap = $input.closest( '.erc-css-color-wrap' );
				$swatch.remove();
				$paletteBtn.remove();
				if ( $parentWrap.length ) {
					$input.unwrap();
				}
				$input.wpColorPicker();
			} );
		} );
	}

	/**
	 * 4. One-Click Shortcode Copy (Edit Screen & List Table).
	 */
	function initShortcodeCopy() {
		$( document ).on( 'click', '.erc-copy-shortcode', function () {
			var $btn = $( this );
			var text = $btn.attr( 'data-shortcode' ) || '';
			var copiedLabel = $btn.attr( 'data-copied-text' ) || i18n.copied || 'Copied';
			var originalLabel = $btn.data( 'erc-orig-label' ) || $btn.text();

			$btn.data( 'erc-orig-label', originalLabel );

			function showCopiedFeedback() {
				$btn.text( copiedLabel );
				window.setTimeout( function () {
					$btn.text( originalLabel );
				}, 1600 );
			}

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( showCopiedFeedback ).catch( function () {
					fallbackCopyText( text, showCopiedFeedback );
				} );
			} else {
				fallbackCopyText( text, showCopiedFeedback );
			}
		} );
	}

	function fallbackCopyText( text, callback ) {
		var temp = document.createElement( 'textarea' );
		temp.value = text;
		temp.setAttribute( 'readonly', 'readonly' );
		temp.style.position = 'fixed';
		temp.style.opacity = '0';
		document.body.appendChild( temp );
		temp.select();
		try {
			document.execCommand( 'copy' );
			if ( typeof callback === 'function' ) {
				callback();
			}
		} catch ( err ) {
			// Ignore clipboard restriction errors.
		}
		document.body.removeChild( temp );
	}

	/**
	 * Maps sync meta object to badge class and text.
	 *
	 * @param {Object} meta Sync metadata from server.
	 * @return {{className: string, label: string}}
	 */
	function resolveBadge( meta ) {
		var status = meta && meta.status ? meta.status : 'idle';
		var code = meta && meta.http_code ? parseInt( meta.http_code, 10 ) : 0;

		if ( status === 'ok' ) {
			return {
				className: 'erc-badge erc-badge-ok',
				label: code > 0 ? 'HTTP ' + code : ( i18n.badgeOk || 'Healthy' ),
			};
		}
		if ( status === 'warning' ) {
			return {
				className: 'erc-badge erc-badge-warning',
				label: i18n.badgeWarning || 'Preserved',
			};
		}
		if ( status === 'error' ) {
			return {
				className: 'erc-badge erc-badge-error',
				label: code > 0 ? 'HTTP ' + code : ( i18n.badgeError || 'Error' ),
			};
		}
		return {
			className: 'erc-badge erc-badge-idle',
			label: i18n.badgeIdle || 'Pending',
		};
	}

	/**
	 * Safely rebuilds the thumbnail preview grid using DOM APIs.
	 *
	 * @param {Array} items Normalized preview product items.
	 */
	function renderPreviewGrid( items ) {
		var container = document.getElementById( 'erc-preview-grid' );
		if ( ! container ) {
			return;
		}

		while ( container.firstChild ) {
			container.removeChild( container.firstChild );
		}

		if ( ! Array.isArray( items ) || items.length === 0 ) {
			var emptyEl = document.createElement( 'p' );
			emptyEl.className = 'erc-empty-preview';
			emptyEl.textContent = i18n.emptyPreview || 'No cached products yet.';
			container.appendChild( emptyEl );
			return;
		}

		items.forEach( function ( item ) {
			var card = document.createElement( 'div' );
			card.className = 'erc-preview-item';

			var thumb = document.createElement( 'div' );
			thumb.className = 'erc-preview-thumb';

			if ( item.image_url ) {
				var img = document.createElement( 'img' );
				img.src = item.image_url;
				img.alt = item.title || '';
				img.loading = 'lazy';
				thumb.appendChild( img );
			} else {
				var noImg = document.createElement( 'span' );
				noImg.className = 'erc-preview-noimg';
				noImg.textContent = i18n.noCover || 'No Cover';
				thumb.appendChild( noImg );
			}

			var caption = document.createElement( 'div' );
			caption.className = 'erc-preview-caption';

			var link = document.createElement( 'a' );
			link.href = item.url || '#';
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = item.title || '';

			caption.appendChild( link );
			card.appendChild( thumb );
			card.appendChild( caption );
			container.appendChild( card );
		} );
	}

	/**
	 * 5. Edit Screen Live AJAX Synchronization.
	 */
	function initEditScreenSync() {
		$( document ).on( 'click', '.erc-trigger-sync', function () {
			var $clicked = $( this );
			var catalogId = parseInt( $clicked.attr( 'data-catalog-id' ), 10 ) || 0;
			if ( ! catalogId || ! config.ajaxUrl ) {
				return;
			}

			var storeUrl = $.trim( $( '#erc_store_url' ).val() || '' );
			var $feedback = $( '#erc-sync-feedback' );

			if ( ! storeUrl ) {
				$( '.erc-tab-btn[data-erc-tab="tab-source"]' ).trigger( 'click' );
				$( '#erc_store_url' ).trigger( 'focus' );
				if ( $feedback.length ) {
					$feedback
						.removeClass( 'is-warning' )
						.addClass( 'is-error' )
						.text( i18n.missingUrl || 'Please enter a valid Target Store URL first.' )
						.prop( 'hidden', false );
				}
				return;
			}

			// Switch to Tab 2 so the user immediately sees live diagnostics and cover thumbnails.
			$( '.erc-tab-btn[data-erc-tab="tab-sync"]' ).trigger( 'click' );

			var $allButtons = $( '.erc-trigger-sync' );
			$allButtons.prop( 'disabled', true ).addClass( 'erc-is-spinning' );
			$allButtons.find( '.erc-btn-label' ).text( i18n.syncing || 'Syncing…' );

			var liveSettings = {
				store_url: storeUrl,
				categories: $( '#erc_categories' ).val() || '',
				limit: $( '#erc_limit' ).val() || '12',
				orderby: $( '#erc_orderby' ).val() || 'date_desc',
				in_stock_only: $( '#erc_in_stock_only' ).is( ':checked' ) ? '1' : '0',
				sync_interval: $( '#erc_sync_interval' ).val() || '4h',
				preserve_on_empty: $( '#erc_preserve_on_empty' ).is( ':checked' ) ? '1' : '0',
				purge_cache_on_change: $( '#erc_purge_cache_on_change' ).is( ':checked' ) ? '1' : '0',
			};

			$.post( config.ajaxUrl, {
				action: 'elementary_rc_sync_now',
				nonce: config.syncNonce,
				catalog_id: catalogId,
				live_settings: liveSettings,
			} )
				.done( function ( res ) {
					if ( ! res || ! res.success || ! res.data ) {
						var errMsg =
							( res && res.data && res.data.message ) ||
							i18n.syncError ||
							'Synchronization failed; existing cached items were preserved.';
						$feedback
							.removeClass( 'is-warning' )
							.addClass( 'is-error' )
							.text( errMsg )
							.prop( 'hidden', false );
						return;
					}

					var meta = res.data.meta || {};
					var badge = resolveBadge( meta );
					var countStr = String( meta.item_count || 0 );

					$( '#erc-stat-badge, #erc-side-badge' )
						.attr( 'class', badge.className )
						.text( badge.label );
					$( '#erc-stat-count, #erc-side-count' ).text( countStr );

					if ( res.data.last_success_human ) {
						$( '#erc-stat-last-success' ).text( res.data.last_success_human );
					}

					if ( meta.duration_ms ) {
						$( '#erc-stat-duration' ).text( meta.duration_ms + ' ms' );
					}

					if ( meta.status === 'ok' ) {
						var okMsg = meta.changed
							? ( i18n.syncChanged || i18n.syncSuccess )
							: ( i18n.syncUnchanged || i18n.syncSuccess );
						$feedback
							.removeClass( 'is-error is-warning' )
							.text( okMsg )
							.prop( 'hidden', false );
					} else if ( meta.status === 'warning' ) {
						$feedback
							.removeClass( 'is-error' )
							.addClass( 'is-warning' )
							.text( meta.error_message || i18n.badgeWarning )
							.prop( 'hidden', false );
					} else {
						$feedback
							.removeClass( 'is-warning' )
							.addClass( 'is-error' )
							.text( meta.error_message || i18n.syncError )
							.prop( 'hidden', false );
					}

					if ( Array.isArray( res.data.preview_items ) ) {
						renderPreviewGrid( res.data.preview_items );
					}
				} )
				.fail( function () {
					$feedback
						.removeClass( 'is-warning' )
						.addClass( 'is-error' )
						.text(
							i18n.syncError ||
								'Network error occurred; existing cached items were preserved.'
						)
						.prop( 'hidden', false );
				} )
				.always( function () {
					$allButtons.prop( 'disabled', false ).removeClass( 'erc-is-spinning' );
					$allButtons.find( '.erc-btn-label' ).text( i18n.syncNow || 'Sync Now' );
				} );
		} );
	}

	/**
	 * 6. List Table (`edit.php?post_type=elementary_rc`) Inline AJAX Sync.
	 */
	function initListTableSync() {
		$( document ).on( 'click', '.erc-inline-sync-btn', function ( e ) {
			if ( ! config.ajaxUrl ) {
				return;
			}

			e.preventDefault();

			var $btn = $( this );
			if ( $btn.hasClass( 'disabled' ) ) {
				return;
			}

			var catalogId = parseInt( $btn.attr( 'data-catalog-id' ), 10 ) || 0;
			var nonce = $btn.attr( 'data-nonce' ) || config.syncNonce || '';
			var origLabel = $btn.data( 'erc-orig-label' ) || $btn.text();

			$btn.data( 'erc-orig-label', origLabel );
			$btn.addClass( 'disabled' ).text( i18n.syncing || 'Syncing…' );

			$.post( config.ajaxUrl, {
				action: 'elementary_rc_sync_now',
				nonce: nonce,
				catalog_id: catalogId,
			} )
				.done( function ( res ) {
					if ( ! res || ! res.success || ! res.data || ! res.data.meta ) {
						return;
					}

					var meta = res.data.meta;
					var badge = resolveBadge( meta );
					var cell = document.querySelector( '[data-erc-status-cell="' + catalogId + '"]' );
					if ( ! cell ) {
						return;
					}

					while ( cell.firstChild ) {
						cell.removeChild( cell.firstChild );
					}

					var badgeSpan = document.createElement( 'span' );
					badgeSpan.className = badge.className;
					badgeSpan.textContent = badge.label;
					cell.appendChild( badgeSpan );
					cell.appendChild( document.createTextNode( ' ' ) );

					var countSpan = document.createElement( 'span' );
					countSpan.className = 'erc-sync-count';
					countSpan.textContent =
						res.data.items_count_label ||
						String( meta.item_count || 0 ) + ' ' + ( i18n.itemsSuffix || 'items' );
					cell.appendChild( countSpan );

					if ( res.data.last_success_ago ) {
						cell.appendChild( document.createElement( 'br' ) );
						var timeSpan = document.createElement( 'span' );
						timeSpan.className = 'erc-muted';
						timeSpan.textContent = res.data.last_success_ago;
						cell.appendChild( timeSpan );
					}

					if ( meta.status === 'error' && meta.error_message ) {
						cell.appendChild( document.createElement( 'br' ) );
						var errSpan = document.createElement( 'span' );
						errSpan.className = 'erc-error-note';
						errSpan.textContent = meta.error_message;
						cell.appendChild( errSpan );
					}
				} )
				.always( function () {
					$btn.removeClass( 'disabled' ).text( origLabel );
				} );
		} );
	}

	$( function () {
		initTabs();
		initConditionalFields();
		initColorPickers();
		initShortcodeCopy();
		initEditScreenSync();
		initListTableSync();
	} );
} )( jQuery );