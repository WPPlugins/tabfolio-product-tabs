/* global jQuery */
( function ( $ ) {
	'use strict';

	var nextIndex = 1000;

	function rows( $editor ) {
		return $editor.find( '.tabfolio-rows' );
	}

	$( document ).on( 'click', '.tabfolio-add', function ( e ) {
		e.preventDefault();
		var $editor = $( this ).closest( '.tabfolio-editor' );
		var prefix = $editor.data( 'prefix' ) || 'tabfolio_tabs';
		var $tpl = $editor.find( 'template.tabfolio-template' ).html();
		if ( ! $tpl ) {
			return;
		}

		var index = nextIndex++;
		var html = $tpl.replace( /tabfolio_tabs\[999\]/g, prefix + '[' + index + ']' )
			.replace( /tabfolio_global\[999\]/g, prefix + '[' + index + ']' );

		rows( $editor ).append( html );
		rows( $editor ).find( '.tabfolio-row' ).last().find( '.tabfolio-title' ).trigger( 'focus' );
	} );

	$( document ).on( 'click', '.tabfolio-remove', function ( e ) {
		e.preventDefault();
		$( this ).closest( '.tabfolio-row' ).remove();
	} );

	$( document ).on( 'click', '.tabfolio-move-up', function ( e ) {
		e.preventDefault();
		var $row = $( this ).closest( '.tabfolio-row' );
		$row.prev( '.tabfolio-row' ).before( $row );
	} );

	$( document ).on( 'click', '.tabfolio-move-down', function ( e ) {
		e.preventDefault();
		var $row = $( this ).closest( '.tabfolio-row' );
		$row.next( '.tabfolio-row' ).after( $row );
	} );
}( jQuery ) );
