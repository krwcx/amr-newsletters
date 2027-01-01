( function () {
	'use strict';

	function ready( fn ) {
		if ( document.readyState !== 'loading' ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	ready( function () {
		var config = window.amrNewsletters || {};

		document.querySelectorAll( '.amr-nl-form' ).forEach( function ( form ) {
			var message = form.querySelector( '.amr-nl-message' );
			var button = form.querySelector( '.amr-nl-button' );

			form.addEventListener( 'submit', function ( event ) {
				if ( ! config.ajaxUrl || ! config.nonce ) {
					return; // Let the non-JS fallback handle it.
				}

				event.preventDefault();

				var emailInput = form.querySelector( '.amr-nl-email' );
				var nameInput = form.querySelector( '.amr-nl-name' );

				if ( ! emailInput || ! emailInput.value ) {
					setMessage( message, config.error || 'Error', false );
					return;
				}

				if ( message ) {
					message.textContent = '';
					message.classList.remove( 'is-error', 'is-success' );
				}

				if ( button ) {
					button.disabled = true;
				}

				var body = new URLSearchParams();
				body.append( 'action', 'amr_newsletters_subscribe' );
				body.append( 'nonce', config.nonce );
				body.append( 'email', emailInput.value );
				if ( nameInput ) {
					body.append( 'name', nameInput.value );
				}

				fetch( config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body.toString()
				} )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( json ) {
						if ( json && json.success && json.data ) {
							setMessage( message, json.data.message, true );
							form.reset();
						} else {
							var msg = ( json && json.data && json.data.message ) || config.error;
							setMessage( message, msg, false );
						}
					} )
					.catch( function () {
						setMessage( message, config.error, false );
					} )
					.finally( function () {
						if ( button ) {
							button.disabled = false;
						}
					} );
			} );
		} );

		document.querySelectorAll( '.amr-nl-notice-close' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var notice = button.closest( '.amr-nl-notice' );
				if ( notice ) {
					notice.remove();
				}
			} );
		} );

		function setMessage( el, text, success ) {
			if ( ! el ) {
				return;
			}
			el.textContent = text || '';
			el.classList.toggle( 'is-success', !! success );
			el.classList.toggle( 'is-error', ! success );
		}
	} );
} )();
