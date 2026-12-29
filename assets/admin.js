/* Connection page: shows the fields of the chosen connection. */
( function () {
	'use strict';

	var choice = document.getElementById( 'ligtsmtp-connection' );
	if ( ! choice ) {
		return;
	}

	function sync() {
		var chosen = choice.querySelector( 'input:checked' );
		document.querySelectorAll( '[data-ligtsmtp-connection]' ).forEach( function ( panel ) {
			panel.hidden = ! chosen || panel.dataset.ligtsmtpConnection !== chosen.value;
		} );
	}

	choice.addEventListener( 'change', sync );
	choice.closest( 'form' ).addEventListener( 'reset', function () {
		setTimeout( sync, 0 );
	} );
	sync();

	// The usual port of the chosen encryption, unless somebody typed another one.
	var ports = { tls: '587', ssl: '465', none: '25' };
	var port = document.querySelector( '[name="ligtsmtp[smtp_port]"]' );
	document.querySelectorAll( '[name="ligtsmtp[smtp_encryption]"]' ).forEach( function ( radio ) {
		radio.addEventListener( 'change', function () {
			var usual = Object.keys( ports ).some( function ( key ) {
				return ports[ key ] === port.value;
			} );
			if ( usual && ! port.disabled ) {
				port.value = ports[ radio.value ];
				port.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
		} );
	} );
}() );
