/**
 * Loading skeleton for simple and advance product designer shells.
 *
 * @package CustomProductBuilderProWC
 */
( function ( $ ) {
	'use strict';

	/**
	 * Mark designer shell as ready after skeleton teardown.
	 *
	 * @param {jQuery} $scope Designer container.
	 */
	function finishDesignerShell( $scope ) {
		$scope
			.addClass( 'cpbpwc-designer-ready' )
			.removeClass( 'cpbpwc-is-loading' );
	}

	function isAdvancePage() {
		return $( 'body' ).hasClass( 'cpbpwc-advance-builder-page' );
	}

	function isDesignerContentReady( $root ) {
		if ( ! $root || ! $root.length ) {
			return false;
		}
		return (
			$root.hasClass( 'amm_loaded' ) ||
			$root.hasClass( 'cpbwc-empty-designer' )
		);
	}

	function hideDesignerSkeleton( $scope ) {
		var skeletonHidden = $scope.data( 'cpbpwcSkeletonHidden' );
		if ( skeletonHidden ) {
			return;
		}

		var tearDown = function () {
			if ( $scope.data( 'cpbpwcSkeletonHidden' ) ) {
				return;
			}
			$scope.data( 'cpbpwcSkeletonHidden', true );

			var $skeleton = $scope.find( '.cpbpwc-designer-skeleton' ).first();
			if ( ! $skeleton.length ) {
				finishDesignerShell( $scope );
				return;
			}

			$skeleton
				.removeClass( 'cpbpwc-skeleton-active' )
				.addClass( 'cpbpwc-skeleton-hiding' );

			window.setTimeout( function () {
				$skeleton.remove();
				finishDesignerShell( $scope );
			}, 260 );
		};

		var shownAt = $scope.data( 'cpbpwcSkeletonShownAt' ) || 0;
		if ( ! shownAt ) {
			tearDown();
			return;
		}

		var wait = Math.max( 0, 350 - ( Date.now() - shownAt ) );
		window.setTimeout( tearDown, wait );
	}

	function revealDesignerSkeleton( $scope ) {
		if ( $scope.data( 'cpbpwcSkeletonHidden' ) ) {
			return;
		}

		var $skeleton = $scope.find( '.cpbpwc-designer-skeleton' ).first();
		if ( ! $skeleton.length ) {
			return;
		}

		$scope.addClass( 'cpbpwc-shell-ready' );

		// PHP may already mark advance skeleton active for first paint.
		if ( ! $skeleton.hasClass( 'cpbpwc-skeleton-active' ) ) {
			$skeleton
				.addClass( 'cpbpwc-skeleton-active' )
				.css( { opacity: '', visibility: '', 'pointer-events': '' } );
		}

		if ( ! $scope.data( 'cpbpwcSkeletonShownAt' ) ) {
			$scope.data( 'cpbpwcSkeletonShownAt', Date.now() );
		}
	}

	function watchDesignerReady( $scope, $root ) {
		if ( isDesignerContentReady( $root ) ) {
			hideDesignerSkeleton( $scope );
			return;
		}

		var target = $root[ 0 ] || $scope[ 0 ];
		if ( target && window.MutationObserver ) {
			var observer = new MutationObserver( function () {
				if ( isDesignerContentReady( $root ) ) {
					observer.disconnect();
					hideDesignerSkeleton( $scope );
				}
			} );
			observer.observe( target, {
				attributes: true,
				attributeFilter: [ 'class' ],
				childList: false,
				subtree: false,
			} );
		}

		var polls = 0;
		var timer = window.setInterval( function () {
			polls += 1;
			if ( isDesignerContentReady( $root ) || polls >= 60 ) {
				window.clearInterval( timer );
				hideDesignerSkeleton( $scope );
			}
		}, 150 );

		window.setTimeout( function () {
			window.clearInterval( timer );
			hideDesignerSkeleton( $scope );
		}, 10000 );
	}

	function initAdvanceSkeleton() {
		var $scope = $( '.cpbpwc-designer-shell' ).first();
		if (
			! $scope.length ||
			! $scope.find( '.cpbpwc-designer-skeleton' ).length
		) {
			return;
		}

		if (
			parseInt(
				$( '.cpbpwc-advance-builder' ).data( 'show-saved-preview' ),
				10
			) === 1
		) {
			finishDesignerShell( $scope );
			$scope.find( '.cpbpwc-designer-skeleton' ).remove();
			return;
		}

		revealDesignerSkeleton( $scope );
		watchDesignerReady( $scope, $( '#product-designer' ) );
	}

	function initSimpleSkeletonApi() {
		window.cpbpwcDesignerSkeleton = {
			reveal: function ( $container ) {
				revealDesignerSkeleton( $container );
			},
			markShellReady: function ( $container ) {
				if ( ! $container || ! $container.length ) {
					return;
				}

				revealDesignerSkeleton( $container );

				var $staticImg = $container
					.find( '#cpbpwc-designed-static-img' )
					.first();
				if ( $staticImg.length ) {
					if ( $staticImg[ 0 ].complete ) {
						hideDesignerSkeleton( $container );
					} else {
						$staticImg.one( 'load error', function () {
							hideDesignerSkeleton( $container );
						} );
					}
					return;
				}

				watchDesignerReady(
					$container,
					$container.find( '#product-designer' ).first()
				);
			},
			hide: function ( $container ) {
				hideDesignerSkeleton( $container );
			},
			finishShell: finishDesignerShell,
		};
	}

	$( function () {
		initSimpleSkeletonApi();

		$(
			'.cpbpwc-main-designer-container.cpbpwc-is-loading.cpbpwc-shell-ready.cpbpwc-designer-placed'
		).each( function () {
			revealDesignerSkeleton( $( this ) );
		} );

		$( '.cpbpwc-main-designer-container, .cpbpwc-designer-shell' ).each(
			function () {
				var $scope = $( this );
				if ( ! $scope.find( '.cpbpwc-designer-skeleton' ).length ) {
					finishDesignerShell( $scope );
				}
			}
		);

		if ( isAdvancePage() ) {
			initAdvanceSkeleton();
		}

		window.setTimeout( function () {
			$( '.cpbpwc-designer-skeleton' ).each( function () {
				var $skeleton = $( this );
				var $scope = $skeleton.closest(
					'.cpbpwc-main-designer-container, .cpbpwc-designer-shell'
				);
				if ( ! $scope.length ) {
					$skeleton.remove();
					return;
				}
				var $root = $scope.find( '#product-designer' ).first();
				if ( isDesignerContentReady( $root ) || $scope.hasClass( 'cpbpwc-designer-ready' ) ) {
					hideDesignerSkeleton( $scope );
				}
			} );
		}, 15000 );
	} );
} )( jQuery );
