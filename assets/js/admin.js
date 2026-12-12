/**
 * Karina Product Publisher for Bale settings page: connection test, live message preview and template helpers.
 */
( function () {
	'use strict';

	var config = window.balepressAdmin || {};
	var i18n = config.i18n || {};
	var preview = config.preview || { values: {}, image: '' };
	var captionLimit = parseInt( config.captionLimit, 10 ) || 1024;
	var PRICE_KEYS = [ 'price', 'regular_price', 'sale_price' ];
	var PERSIAN_DIGITS = '۰۱۲۳۴۵۶۷۸۹';

	function byId( id ) {
		return document.getElementById( id );
	}

	function format( text ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		return String( text ).replace( /%(\d+)\$s/g, function ( match, index ) {
			return args[ index - 1 ];
		} );
	}

	/* Connection test ---------------------------------------------------- */

	function showResult( state, message, lines ) {
		var box = byId( 'balepress-test-result' );
		if ( ! box ) {
			return;
		}

		box.className = 'bp-test-result is-' + state;
		box.textContent = '';

		if ( message ) {
			var paragraph = document.createElement( 'p' );
			paragraph.textContent = message;
			box.appendChild( paragraph );
		}

		if ( lines && lines.length ) {
			var list = document.createElement( 'ul' );
			lines.forEach( function ( line ) {
				var item = document.createElement( 'li' );
				item.textContent = line;
				list.appendChild( item );
			} );
			box.appendChild( list );
		}
	}

	function setBusy( busy, activeButton ) {
		[ 'balepress-test-connection', 'balepress-send-test' ].forEach( function ( id ) {
			var button = byId( id );
			if ( button ) {
				button.disabled = busy;
				button.classList.toggle( 'is-busy', busy && button === activeButton );
			}
		} );
	}

	function runTest( sendTest, button ) {
		var body = new FormData();
		body.append( 'action', config.action );
		body.append( 'nonce', config.nonce );
		body.append( 'token', byId( 'balepress-bot-token' ).value );
		body.append( 'chat_id', byId( 'balepress-chat-id' ).value );
		if ( sendTest ) {
			body.append( 'send_test', '1' );
		}

		setBusy( true, button );
		showResult( 'loading', sendTest ? i18n.sending : i18n.testing );

		fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				var data = json && json.data ? json.data : {};
				if ( json && json.success ) {
					showResult( 'success', '', data.lines );
				} else {
					showResult( 'error', data.message || i18n.requestFailed, data.lines );
				}
			} )
			.catch( function () {
				showResult( 'error', i18n.requestFailed );
			} )
			.then( function () {
				setBusy( false );
			} );
	}

	/* Live preview ------------------------------------------------------- */

	// Mirrors TemplateRenderer::render(): drops lines whose known placeholders are all empty.
	function renderTemplate( template, values ) {
		var lines = [];

		template.replace( /\r\n?/g, '\n' ).split( '\n' ).forEach( function ( line ) {
			var names = ( line.match( /\{[a-z0-9_]+\}/g ) || [] )
				.map( function ( token ) {
					return token.slice( 1, -1 );
				} )
				.filter( function ( name ) {
					return Object.prototype.hasOwnProperty.call( values, name );
				} );

			var allEmpty = names.length && names.every( function ( name ) {
				return '' === String( values[ name ] ).trim();
			} );

			if ( allEmpty ) {
				return;
			}

			lines.push(
				line
					.replace( /\{([a-z0-9_]+)\}/g, function ( match, name ) {
						return Object.prototype.hasOwnProperty.call( values, name ) ? values[ name ] : match;
					} )
					.replace( /\s+$/, '' )
			);
		} );

		return lines.join( '\n' ).replace( /\n{3,}/g, '\n\n' ).trim();
	}

	function escapeHtml( text ) {
		return text.replace( /[&<>"']/g, function ( char ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ char ];
		} );
	}

	// Approximates Bale's Markdown: links, bare URLs, hashtags, *bold* and _italic_.
	function toHtml( text ) {
		var tokens = [];
		function keep( html ) {
			tokens.push( html );
			return '\u0000' + ( tokens.length - 1 ) + '\u0000';
		}

		var html = escapeHtml( text )
			.replace( /\[([^\]\n]+)\]\((https?:\/\/[^)\s]+)\)/g, function ( match, label, url ) {
				return keep( '<a href="' + url + '" target="_blank" rel="noopener">' + label + '</a>' );
			} )
			.replace( /https?:\/\/[^\s\u0000]+/g, function ( url ) {
				return keep( '<a href="' + url + '" target="_blank" rel="noopener">' + url + '</a>' );
			} )
			.replace( /(^|\s)(#[^\s#\u0000]+)/g, function ( match, space, tag ) {
				return space + keep( '<span class="bp-hashtag">' + tag + '</span>' );
			} )
			.replace( /\*([^*\n]+)\*/g, '<strong>$1</strong>' )
			.replace( /(^|\s)_([^_\n]+)_(?=\s|$)/g, '$1<em>$2</em>' );

		return html.replace( /\u0000(\d+)\u0000/g, function ( match, index ) {
			return tokens[ index ];
		} );
	}

	function previewValues() {
		var values = {};
		var persian = byId( 'balepress-persian-digits' );

		Object.keys( preview.values || {} ).forEach( function ( key ) {
			values[ key ] = String( preview.values[ key ] );
		} );

		if ( persian && persian.checked ) {
			PRICE_KEYS.forEach( function ( key ) {
				if ( values[ key ] ) {
					values[ key ] = values[ key ].replace( /\d/g, function ( digit ) {
						return PERSIAN_DIGITS.charAt( digit );
					} );
				}
			} );
		}

		return values;
	}

	function updatePreview() {
		var template = byId( 'balepress-template' );
		var textBox = byId( 'balepress-preview-text' );
		if ( ! template || ! textBox ) {
			return;
		}

		var text = renderTemplate( template.value, previewValues() );
		var withImage = byId( 'balepress-include-image' ).checked;
		var withButton = byId( 'balepress-include-button' ).checked;
		var buttonText = byId( 'balepress-button-text' ).value.trim();
		var imageBox = byId( 'balepress-preview-image' );
		var buttonBox = byId( 'balepress-preview-button' );
		var counter = byId( 'balepress-counter' );
		var length = Array.from( text ).length;

		textBox.innerHTML = toHtml( text );
		imageBox.hidden = ! withImage;
		buttonBox.hidden = ! withButton || '' === buttonText;
		buttonBox.textContent = buttonText;
		byId( 'balepress-button-text-field' ).classList.toggle( 'is-hidden', ! withButton );

		var tooLong = withImage && length > captionLimit;
		counter.classList.toggle( 'is-long', tooLong );
		counter.textContent = format( i18n.characters, length, captionLimit ) + ( tooLong ? ' — ' + i18n.longCaption : '' );
	}

	function setupPreviewImage() {
		var imageBox = byId( 'balepress-preview-image' );
		if ( ! imageBox || ! preview.image ) {
			return;
		}

		var image = document.createElement( 'img' );
		image.src = preview.image;
		image.alt = '';
		imageBox.textContent = '';
		imageBox.appendChild( image );
	}

	/* Template helpers --------------------------------------------------- */

	function insertAtCursor( textarea, text ) {
		var start = textarea.selectionStart;
		var end = textarea.selectionEnd;

		textarea.value = textarea.value.slice( 0, start ) + text + textarea.value.slice( end );
		textarea.focus();
		textarea.selectionStart = textarea.selectionEnd = start + text.length;
		textarea.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	/* Wiring ------------------------------------------------------------- */

	var form = byId( 'balepress-form' );
	var template = byId( 'balepress-template' );
	var resetButton = byId( 'balepress-reset-template' );
	var tokenInput = byId( 'balepress-bot-token' );
	var tokenToggle = byId( 'balepress-toggle-token' );
	var dirtyNotice = byId( 'balepress-dirty' );

	[ 'balepress-test-connection', 'balepress-send-test' ].forEach( function ( id ) {
		var button = byId( id );
		if ( button ) {
			button.addEventListener( 'click', function () {
				runTest( 'balepress-send-test' === id, button );
			} );
		}
	} );

	if ( tokenInput && tokenToggle ) {
		tokenToggle.addEventListener( 'click', function () {
			var show = 'password' === tokenInput.type;
			tokenInput.type = show ? 'text' : 'password';
			tokenToggle.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
			tokenToggle.querySelector( '.dashicons' ).className = 'dashicons dashicons-' + ( show ? 'hidden' : 'visibility' );
			tokenToggle.querySelector( '.screen-reader-text' ).textContent = show ? i18n.hideToken : i18n.showToken;
		} );
	}

	if ( template ) {
		document.querySelectorAll( '.bp-chip' ).forEach( function ( chip ) {
			chip.addEventListener( 'click', function () {
				insertAtCursor( template, chip.getAttribute( 'data-placeholder' ) );
			} );
		} );
	}

	if ( template && resetButton ) {
		resetButton.addEventListener( 'click', function () {
			if ( window.confirm( i18n.confirmReset ) ) {
				template.value = resetButton.getAttribute( 'data-default' );
				template.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
		} );
	}

	if ( form ) {
		form.addEventListener( 'input', updatePreview );
		form.addEventListener( 'change', updatePreview );

		if ( dirtyNotice ) {
			var markDirty = function () {
				dirtyNotice.hidden = false;
			};
			form.addEventListener( 'input', markDirty );
			form.addEventListener( 'change', markDirty );
		}
	}

	setupPreviewImage();
	updatePreview();
} )();
