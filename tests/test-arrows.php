<?php
/**
 * The arrows' own icon (Swiper 12 draws one only in those it moves itself)
 * and the Swiper the plugin brings.
 */

class Test_WP_Swiper_Arrows extends WP_Swiper_TestCase {

	/**
	 * Every arrow of a slider's markup, with its icon.
	 *
	 * @param array $settings Settings.
	 * @return int How many arrows.
	 */
	private function arrows( $settings ) {
		$html = $this->render( $settings );
		$all  = preg_match_all( '#class="swiper-button-(?:prev|next)"#', $html );
		$this->assertSame( $all, preg_match_all( '#class="swiper-button-(?:prev|next)" aria-label="[^"]+"><svg class="wp-swiper__arrow"[^>]*aria-hidden="true"#', $html ) );
		return $all;
	}

	public function test_every_arrow_has_its_icon() {
		$this->assertSame( 2, $this->arrows( array( 'effect' => 'slide', 'navigation' => true ) ) );
		// Moved by slider.js, not Swiper: on the strip.
		$this->assertSame( 2, $this->arrows( array( 'effect' => 'thumbs', 'navigation' => true ) ) );
		$this->assertSame( 0, $this->arrows( array( 'effect' => 'slide', 'navigation' => false ) ) );
	}

	public function test_swiper_is_the_version_named_and_past_its_security_fix() {
		foreach ( array( 'js', 'css' ) as $type ) {
			$file = file_get_contents( WP_SWIPER_DIR . 'assets/vendor/swiper/swiper-bundle.min.' . $type );
			$this->assertStringContainsString( 'Swiper ' . WP_SWIPER_SWIPER_VERSION, substr( $file, 0, 200 ), $type );
		}
		// CVE-2026-27212.
		$this->assertTrue( version_compare( WP_SWIPER_SWIPER_VERSION, '12.1.2', '>=' ) );
	}

	/**
	 * Swiper 12's own CSS is nested, which Safari before 17.2 and Chrome before
	 * 120 do not read: the plugin's copy is flat (docs/decisions.md, "Swiper 12").
	 */
	public function test_swiper_css_has_no_nesting() {
		$css = file_get_contents( WP_SWIPER_DIR . 'assets/vendor/swiper/swiper-bundle.min.css' );
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$this->assertStringNotContainsString( '&', $css );
		// A rule in a rule: only @media, @supports and @keyframes hold others.
		$this->assertSame( 0, preg_match( '#(?:^|[};])[^@{};]+\{[^{}]*\{#', preg_replace( '#@(?:-webkit-)?keyframes[^{]+\{(?:[^{}]+\{[^{}]*\})*\}#', '', $css ) ) );
	}

	/**
	 * Without its targets lightningcss writes (max-width: 767px) as
	 * (width<=767px), which Safari before 16.4 does not read; for Chrome 87 it
	 * would write :is() as :-webkit-any(), which weighs more.
	 */
	public function test_the_release_css_is_built_for_older_browsers() {
		$workflow = file_get_contents( WP_SWIPER_DIR . '.github/workflows/release.yml' );
		$this->assertStringContainsString( '--minify --targets "safari 14, chrome 88, firefox 78"', $workflow );
	}
}
