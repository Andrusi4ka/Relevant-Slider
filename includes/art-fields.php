<?php
/**
 * Art's settings (WP_Swiper_Art::fields(), merged into
 * WP_Swiper_Settings::fields()): for this effect only, named art_*. Read
 * inside WP_Swiper_Art::fields(), so `self::` is that class.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wp_swiper_art = array( self::EFFECT );
// Text mask (its own effect, drawn by Art: style_of() 'text'): Art's fields it
// uses too (data-styles still says which Styles of Art).
$wp_swiper_art_text = self::EFFECTS;

// The fields in this order, each file a part of the form (see its doc).
return array_merge(
	require __DIR__ . '/art-fields/style.php',
	require __DIR__ . '/art-fields/content.php',
	require __DIR__ . '/art-fields/text-mask.php'
);
