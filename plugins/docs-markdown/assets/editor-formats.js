( function ( wp ) {
	if ( ! wp || ! wp.domReady || ! wp.data || ! wp.richText ) {
		return;
	}

	var allowed = {
		'core/bold': true,
		'core/italic': true,
		'core/link': true,
		'core/code': true,
		'core/strikethrough': true,
	};

	wp.domReady( function () {
		var formats = wp.data.select( 'core/rich-text' ).getFormatTypes();
		formats.forEach( function ( format ) {
			if ( format.name.indexOf( 'core/' ) === 0 && ! allowed[ format.name ] ) {
				wp.richText.unregisterFormatType( format.name );
			}
		} );
	} );
}( window.wp ) );
