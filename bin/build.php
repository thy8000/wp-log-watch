<?php
/**
 * Builds the production ZIP for the WordPress.org plugin directory.
 *
 * Usage: composer build
 *
 * The archive contains a top-level "thunay-audit-trail-monitor/" directory with the plugin
 * files that are not listed in .distignore.
 */

declare(strict_types=1);

$root      = dirname( __DIR__ );
$slug      = 'thunay-audit-trail-monitor';
$buildDir  = $root . '/build';
$mainFile  = $root . '/' . $slug . '.php';

if ( ! is_file( $mainFile ) ) {
	fwrite( STDERR, "Main plugin file not found: {$mainFile}\n" );
	exit( 1 );
}

if ( ! class_exists( 'ZipArchive' ) ) {
	fwrite( STDERR, "The PHP zip extension is required.\n" );
	exit( 1 );
}

$header = (string) file_get_contents( $mainFile );
if ( ! preg_match( '/^\s*\*\s*Version:\s*(.+)$/mi', $header, $matches ) ) {
	fwrite( STDERR, "Could not read the Version header from {$mainFile}.\n" );
	exit( 1 );
}

$version = trim( $matches[1] );

/**
 * @return string[]
 */
function read_distignore( string $path ): array {
	if ( ! is_file( $path ) ) {
		return array();
	}

	$lines    = file( $path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
	$patterns = array();

	foreach ( $lines === false ? array() : $lines as $line ) {
		$line = trim( $line );

		if ( $line === '' || str_starts_with( $line, '#' ) ) {
			continue;
		}

		$patterns[] = trim( $line, '/' );
	}

	return $patterns;
}

/**
 * @param string[] $patterns
 */
function is_excluded( string $relativePath, array $patterns ): bool {
	foreach ( $patterns as $pattern ) {
		if ( $relativePath === $pattern || str_starts_with( $relativePath, $pattern . '/' ) ) {
			return true;
		}
	}

	return false;
}

$patterns = read_distignore( $root . '/.distignore' );

$files     = array();
$iterator  = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS )
);

foreach ( $iterator as $file ) {
	if ( ! $file->isFile() ) {
		continue;
	}

	$absolutePath = $file->getPathname();
	$relativePath = str_replace( '\\', '/', substr( $absolutePath, strlen( $root ) + 1 ) );

	if ( is_excluded( $relativePath, $patterns ) ) {
		continue;
	}

	$files[ $relativePath ] = $absolutePath;
}

ksort( $files );

if ( ! is_dir( $buildDir ) && ! mkdir( $buildDir, 0777, true ) && ! is_dir( $buildDir ) ) {
	fwrite( STDERR, "Could not create the build directory: {$buildDir}\n" );
	exit( 1 );
}

$zipPath = sprintf( '%s/%s-%s.zip', $buildDir, $slug, $version );

if ( is_file( $zipPath ) && ! unlink( $zipPath ) ) {
	fwrite( STDERR, "Could not overwrite the previous archive: {$zipPath}\n" );
	exit( 1 );
}

$zip = new ZipArchive();

if ( $zip->open( $zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE ) !== true ) {
	fwrite( STDERR, "Could not create the archive: {$zipPath}\n" );
	exit( 1 );
}

foreach ( $files as $relativePath => $absolutePath ) {
	$zip->addFile( $absolutePath, $slug . '/' . $relativePath );
}

$required = array( $slug . '.php', 'readme.txt', 'uninstall.php' );

foreach ( $required as $file ) {
	if ( $zip->locateName( $slug . '/' . $file ) === false ) {
		$zip->close();
		fwrite( STDERR, "Required file missing from the archive: {$file}\n" );
		exit( 1 );
	}
}

$zip->close();

printf(
	"Built %s (%d files, %s)\n",
	$zipPath,
	count( $files ),
	size_format_human( (int) filesize( $zipPath ) )
);

function size_format_human( int $bytes ): string {
	$units = array( 'B', 'KB', 'MB', 'GB' );
	$power = $bytes > 0 ? (int) min( floor( log( $bytes, 1024 ) ), count( $units ) - 1 ) : 0;

	return sprintf( '%.1f %s', $bytes / ( 1024 ** $power ), $units[ $power ] );
}
