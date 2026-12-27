<?php
// Test photos with markers on every edge, so any cropping is obvious.
$out = $argv[1];
$specs = array(
	'tall.jpg' => array( 600, 1100, array( 233, 160, 70 ) ),
	'wide.jpg' => array( 1500, 700, array( 70, 140, 180 ) ),
	'square.jpg' => array( 900, 900, array( 150, 110, 190 ) ),
	'tall2.jpg' => array( 700, 1200, array( 120, 170, 90 ) ),
	'wide2.jpg' => array( 1600, 900, array( 200, 90, 90 ) ),
	'cat.jpg' => array( 800, 1000, array( 90, 90, 110 ) ),
);
foreach ( $specs as $name => $s ) {
	list( $w, $h, $c ) = $s;
	$im = imagecreatetruecolor( $w, $h );
	imagefill( $im, 0, 0, imagecolorallocate( $im, $c[0], $c[1], $c[2] ) );
	$white = imagecolorallocate( $im, 255, 255, 255 );
	$red = imagecolorallocate( $im, 220, 20, 60 );
	imagesetthickness( $im, 14 );
	imagerectangle( $im, 7, 7, $w - 8, $h - 8, $red );
	imagefilledellipse( $im, (int) ( $w / 2 ), (int) ( $h / 2 ), (int) ( min( $w, $h ) * .5 ), (int) ( min( $w, $h ) * .5 ), $white );
	foreach ( array( array( 'TOP', $w / 2 - 15, 24 ), array( 'BOTTOM', $w / 2 - 30, $h - 40 ), array( 'LEFT', 24, $h / 2 ), array( 'RIGHT', $w - 70, $h / 2 ) ) as $t ) {
		imagestring( $im, 5, (int) $t[1], (int) $t[2], $t[0], $white );
	}
	imagejpeg( $im, $out . '/' . $name, 85 );
}
echo "ok\n";
