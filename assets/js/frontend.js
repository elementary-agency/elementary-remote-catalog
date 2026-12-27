/**
 * Elementary Remote Catalog Frontend Carousel Initializer
 * Reads `data-erc-config` on each `.erc-carousel-root` and mounts an isolated Swiper instance.
 */
( function () {
	'use strict';

	/**
	 * Clamps `slidesPerGroup` so Swiper 11 loop mode stays within available slides.
	 *
	 * @param {number}  group      Configured slidesPerGroup.
	 * @param {number}  perView    Configured slidesPerView.
	 * @param {number}  slideCount Total rendered slides.
	 * @param {boolean} isLooping  Whether loop mode is active.
	 * @return {number}
	 */
	function resolveGroup( group, perView, slideCount, isLooping ) {
		var safeGroup = Math.max( 1, parseInt( group, 10 ) || 1 );
		var safeView = Math.max( 1, parseInt( perView, 10 ) || 1 );

		if ( ! isLooping ) {
			return Math.min( safeGroup, Math.max( 1, slideCount ) );
		}

		// Swiper 11 loop requires totalSlides >= slidesPerView + slidesPerGroup.
		var maxAllowedGroup = Math.max( 1, slideCount - safeView );
		return Math.min( safeGroup, maxAllowedGroup );
	}

	/**
	 * Initializes a single `.erc-carousel-root` element idempotently.
	 *
	 * @param {HTMLElement} root Root catalog wrapper.
	 */
	function initCatalog( root ) {
		if ( ! root || root.getAttribute( 'data-erc-ready' ) === '1' ) {
			return;
		}

		if ( typeof window.Swiper !== 'function' ) {
			return;
		}

		var swiperEl = root.querySelector( '.erc-swiper' );
		if ( ! swiperEl || swiperEl.swiper ) {
			root.setAttribute( 'data-erc-ready', '1' );
			return;
		}

		var rawConfig = root.getAttribute( 'data-erc-config' );
		var cfg = {};

		if ( rawConfig ) {
			try {
				cfg = JSON.parse( rawConfig ) || {};
			} catch ( err ) {
				cfg = {};
			}
		}

		var slides = swiperEl.querySelectorAll( '.erc-slide' );
		var slideCount = slides.length;
		if ( slideCount === 0 ) {
			return;
		}

		var slidesDesktop = Math.max( 1, parseInt( cfg.slidesDesktop, 10 ) || 3 );
		var slidesTablet = Math.max( 1, parseInt( cfg.slidesTablet, 10 ) || 2 );
		var slidesMobile = Math.max( 1, parseInt( cfg.slidesMobile, 10 ) || 1 );

		var gapDesktop = Math.max( 0, parseInt( cfg.gapDesktop, 10 ) || 0 );
		var gapTablet = Math.max( 0, parseInt( cfg.gapTablet, 10 ) || 0 );
		var gapMobile = Math.max( 0, parseInt( cfg.gapMobile, 10 ) || 0 );

		var maxSlidesPerView = Math.max( slidesDesktop, slidesTablet, slidesMobile );
		var canLoop = Boolean( cfg.loop ) && slideCount > maxSlidesPerView;

		var groupDesktop = resolveGroup( cfg.groupDesktop, slidesDesktop, slideCount, canLoop );
		var groupTablet = resolveGroup( cfg.groupTablet, slidesTablet, slideCount, canLoop );
		var groupMobile = resolveGroup( cfg.groupMobile, slidesMobile, slideCount, canLoop );

		var prefersReducedMotion =
			window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		var speed = prefersReducedMotion ? 0 : Math.max( 100, parseInt( cfg.speed, 10 ) || 500 );

		var options = {
			slidesPerView: slidesMobile,
			slidesPerGroup: groupMobile,
			spaceBetween: gapMobile,
			speed: speed,
			loop: canLoop,
			watchOverflow: true,
			grabCursor: true,
			observer: true,
			observeParents: true,
			breakpoints: {
				768: {
					slidesPerView: slidesTablet,
					slidesPerGroup: groupTablet,
					spaceBetween: gapTablet,
				},
				1025: {
					slidesPerView: slidesDesktop,
					slidesPerGroup: groupDesktop,
					spaceBetween: gapDesktop,
				},
			},
		};

		// Accessibility labels.
		if ( cfg.i18n && typeof cfg.i18n === 'object' ) {
			options.a11y = {
				enabled: true,
				prevSlideMessage: cfg.i18n.prevSlide || 'Previous products',
				nextSlideMessage: cfg.i18n.nextSlide || 'Next products',
				firstSlideMessage: cfg.i18n.firstSlide || 'This is the first product card',
				lastSlideMessage: cfg.i18n.lastSlide || 'This is the last product card',
				paginationBulletMessage: cfg.i18n.paginationBullet || 'Go to page {{index}}',
			};
		}

		// Scoped navigation buttons.
		var prevBtn = root.querySelector( '.erc-nav-prev' );
		var nextBtn = root.querySelector( '.erc-nav-next' );
		if ( cfg.hasArrows && prevBtn && nextBtn ) {
			options.navigation = {
				prevEl: prevBtn,
				nextEl: nextBtn,
			};
		}

		// Scoped pagination dots.
		var paginationEl = root.querySelector( '.erc-pagination' );
		if ( cfg.hasDots && paginationEl ) {
			options.pagination = {
				el: paginationEl,
				clickable: true,
			};
		}

		// Autoplay (disabled automatically if user OS requests reduced motion).
		if ( cfg.autoplay && ! prefersReducedMotion && slideCount > 1 ) {
			options.autoplay = {
				delay: Math.max( 1000, parseInt( cfg.autoplayDelay, 10 ) || 4000 ),
				disableOnInteraction: false,
				pauseOnMouseEnter: Boolean( cfg.pauseOnHover ),
			};
		}

		root.setAttribute( 'data-erc-ready', '1' );
		new window.Swiper( swiperEl, options );
	}

	/**
	 * Scans a container (defaults to `document`) and initializes any unmounted catalogs.
	 *
	 * @param {ParentNode} [scope] Optional DOM container.
	 */
	function initAll( scope ) {
		var context = scope && typeof scope.querySelectorAll === 'function' ? scope : document;
		var roots = context.querySelectorAll( '.erc-carousel-root:not([data-erc-ready="1"])' );

		for ( var i = 0; i < roots.length; i++ ) {
			initCatalog( roots[ i ] );
		}
	}

	// Expose public API for custom AJAX / editor integrations.
	window.ElementaryRcFrontend = {
		initAll: initAll,
		initCatalog: initCatalog,
	};

	// 1. Standard page load.
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll( document );
		} );
	} else {
		initAll( document );
	}

	// 2. Elementor frontend / live editor widget ready hook.
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
				var el = $scope && $scope[ 0 ] ? $scope[ 0 ] : document;
				initAll( el );
			} );
		}
	} );

	// 3. Lightweight MutationObserver for AJAX popups, dynamic tabs, or block previews.
	if ( typeof window.MutationObserver === 'function' ) {
		var pendingScan = false;
		var observer = new window.MutationObserver( function ( mutations ) {
			if ( pendingScan ) {
				return;
			}

			for ( var i = 0; i < mutations.length; i++ ) {
				var added = mutations[ i ].addedNodes;
				for ( var j = 0; j < added.length; j++ ) {
					var node = added[ j ];
					if ( node.nodeType !== 1 ) {
						continue;
					}
					if (
						( node.matches && node.matches( '.erc-carousel-root' ) ) ||
						( node.querySelector && node.querySelector( '.erc-carousel-root' ) )
					) {
						pendingScan = true;
						window.requestAnimationFrame( function () {
							pendingScan = false;
							initAll( document );
						} );
						return;
					}
				}
			}
		} );

		var startObserving = function () {
			if ( document.body ) {
				observer.observe( document.body, { childList: true, subtree: true } );
			}
		};

		if ( document.body ) {
			startObserving();
		} else {
			document.addEventListener( 'DOMContentLoaded', startObserving );
		}
	}
} )();