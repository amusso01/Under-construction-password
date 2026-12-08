/**
 * Under Construction Password: logo picker on the settings screen.
 */
( function () {
	'use strict';

	const field = document.querySelector( '.ucpw-logo-field' );

	if ( ! field || ! window.wp || ! window.wp.media ) {
		return;
	}

	const input = field.querySelector( 'input[type="hidden"]' );
	const preview = field.querySelector( '.ucpw-logo-preview' );
	const selectButton = field.querySelector( '.ucpw-logo-select' );
	const removeButton = field.querySelector( '.ucpw-logo-remove' );
	let frame = null;

	function showLogo( url ) {
		const image = document.createElement( 'img' );
		image.src = url;
		image.alt = '';
		preview.replaceChildren( image );
		removeButton.hidden = false;
		selectButton.textContent = field.dataset.changeLabel;
	}

	function clearLogo() {
		input.value = '';
		preview.replaceChildren();
		removeButton.hidden = true;
		selectButton.textContent = field.dataset.selectLabel;
		selectButton.focus();
	}

	selectButton.addEventListener( 'click', function () {
		if ( ! frame ) {
			frame = window.wp.media( {
				title: field.dataset.frameTitle,
				button: { text: field.dataset.frameButton },
				library: { type: 'image' },
				multiple: false,
			} );

			frame.on( 'select', function () {
				const attachment = frame.state().get( 'selection' ).first().toJSON();
				const sizes = attachment.sizes || {};
				const url = sizes.medium ? sizes.medium.url : attachment.url;

				input.value = String( attachment.id );
				showLogo( url );
			} );
		}

		frame.open();
	} );

	removeButton.addEventListener( 'click', clearLogo );
} )();
