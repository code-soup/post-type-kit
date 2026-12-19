<?php
/**
 * Fail CI when library clover line coverage is below 100%.
 *
 * Expects coverage-clover.xml from phpunit.coverage.xml.
 *
 * @package CodeSoup\PostTypeKit
 */

declare( strict_types=1 );

$clover = $argv[1] ?? 'coverage-clover.xml';

if ( ! is_readable( $clover ) ) {
	fwrite( STDERR, "Coverage gate: missing clover report at {$clover}\n" );
	exit( 1 );
}

$xml = simplexml_load_file( $clover );
if ( false === $xml ) {
	fwrite( STDERR, "Coverage gate: could not parse {$clover}\n" );
	exit( 1 );
}

$covered   = 0;
$total     = 0;
$uncovered = array();

foreach ( $xml->project->file as $file ) {
	$metrics      = $file->metrics;
	$file_covered = (int) $metrics['coveredstatements'];
	$file_total   = (int) $metrics['statements'];
	if ( $file_total <= 0 ) {
		continue;
	}

	$covered += $file_covered;
	$total   += $file_total;

	$miss = $file_total - $file_covered;
	if ( $miss > 0 ) {
		$uncovered[] = sprintf(
			'%d uncovered — %s',
			$miss,
			(string) $file['name']
		);
	}
}

if ( 0 === $total ) {
	fwrite( STDERR, "Coverage gate: clover report has zero statements\n" );
	exit( 1 );
}

$pct = round( 100 * $covered / $total, 4 );

if ( $covered !== $total ) {
	fwrite(
		STDERR,
		sprintf(
			"Coverage gate failed: %s%% lines (%d/%d). Uncovered files:\n%s\n",
			$pct,
			$covered,
			$total,
			implode( "\n", $uncovered )
		)
	);
	exit( 1 );
}

fwrite( STDOUT, sprintf( "Coverage gate passed: 100%% lines (%d/%d)\n", $covered, $total ) );
exit( 0 );