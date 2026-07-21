<?php
if ( ! defined( 'ABSPATH' ) || ! class_exists( '\\Bricks\\Element' ) ) exit;

class TV_GSAP_Bricks_Anchor extends \Bricks\Element {
	public $category = 'general';
	public $name = 'tv-gsap-anchor';
	public $icon = 'ti-control-play';
	public $nestable = true;

	public function get_label() { return esc_html__( 'TV GSAP Anchor', 'tv-gsap' ); }
	public function get_keywords() { return array( 'gsap', 'animation', 'timeline', 'trigger' ); }
	public function set_controls() {
		$this->controls['anchorName'] = array( 'tab' => 'content', 'label' => esc_html__( 'Anchor name', 'tv-gsap' ), 'type' => 'text', 'placeholder' => 'hero-title' );
		$this->controls['tag'] = array( 'tab' => 'content', 'label' => esc_html__( 'HTML tag', 'tv-gsap' ), 'type' => 'select', 'options' => array( 'div' => 'div', 'section' => 'section', 'span' => 'span' ), 'default' => 'div' );
	}
	public function render() {
		$name = isset( $this->settings['anchorName'] ) ? $this->settings['anchorName'] : '';
		$tag = isset( $this->settings['tag'] ) && in_array( $this->settings['tag'], array( 'div', 'section', 'span' ), true ) ? $this->settings['tag'] : 'div';
		$this->set_attribute( '_root', 'data-tv-gsap', sanitize_title( $name ) );
		$attributes = $this->render_attributes( '_root' );
		echo "<{$tag} {$attributes}>";
		echo \Bricks\Frontend::render_children( $this );
		echo "</{$tag}>";
	}
}
