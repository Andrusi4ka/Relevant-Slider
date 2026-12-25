// The preview's own scripts on a page of the site, as the preview's frame has
// them: every file of WP_Swiper_Preview::SCRIPTS for `name` ("collage",
// "art", "dev"), in that order. `base`: the plugin's URL.
const fs = require( 'fs' );
const path = require( 'path' );

async function addPreview( page, base, name ) {
	const php = fs.readFileSync( path.resolve( __dirname, '../../includes/class-wp-swiper-preview.php' ), 'utf8' );
	const files = [ ...php.matchAll( /'wp-swiper-preview-[\w-]+'\s*=> '(preview-[\w-]+\.js)'/g ) ].map( ( match ) => match[ 1 ] )
		.filter( ( file ) => file.replace( '.js', '' ).split( '-' )[ 1 ] === name );
	if ( ! files.length ) {
		throw new Error( 'No preview scripts: ' + name );
	}
	for ( const file of files ) {
		await page.addScriptTag( { url: base + 'assets/js/' + file } );
	}
}

module.exports = { addPreview };
