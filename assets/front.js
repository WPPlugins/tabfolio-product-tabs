( function () {
	'use strict';

	function init( root ) {
		var navs = root.querySelectorAll( '.tabfolio-nav' );

		Array.prototype.forEach.call( navs, function ( nav ) {
			if ( nav.dataset.tabfolioBound ) {
				return;
			}
			nav.dataset.tabfolioBound = '1';

			nav.addEventListener( 'click', function ( event ) {
				var button = event.target.closest( '.tabfolio-nav-item' );
				if ( ! button ) {
					return;
				}

				var wrap = nav.closest( '.tabfolio-standalone' );
				if ( ! wrap ) {
					return;
				}

				Array.prototype.forEach.call( nav.querySelectorAll( '.tabfolio-nav-item' ), function ( item ) {
					item.classList.toggle( 'is-active', item === button );
					item.setAttribute( 'aria-selected', item === button ? 'true' : 'false' );
				} );

				Array.prototype.forEach.call( wrap.querySelectorAll( '.tabfolio-standalone-panel' ), function ( panel ) {
					panel.hidden = panel.id !== button.dataset.tabfolioTarget;
				} );
			} );
		} );
	}

	if ( document.readyState !== 'loading' ) {
		init( document );
	} else {
		document.addEventListener( 'DOMContentLoaded', function () {
			init( document );
		} );
	}
}() );
