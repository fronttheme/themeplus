<?php
/**
 * ThemePlus Frontend
 * Handles frontend asset enqueuing
 *
 * @package ThemePlus
 */

if (!defined('ABSPATH')) {
  exit;
}

class ThemePlus_Frontend {

  /**
   * System and generic font names, never requested from Google.
   */
  private static array $system_fonts = [
    'Arial', 'Arial Black', 'Comic Sans MS', 'Courier New',
    'Georgia', 'Helvetica', 'Impact', 'Lucida Console',
    'Tahoma', 'Times New Roman', 'Trebuchet MS', 'Verdana',
    'system-ui', '-apple-system', 'BlinkMacSystemFont',
    'sans-serif', 'serif', 'monospace',
  ];

  /**
   * Every weight from 100 to 900, upright and italic.
   * Google returns only the styles a font has.
   */
  private const FONT_STYLES = '100,100italic,200,200italic,300,300italic,400,400italic,500,500italic,600,600italic,700,700italic,800,800italic,900,900italic';

  /**
   * Initialize frontend hooks
   */
  public static function init(): void {
    add_action('wp_enqueue_scripts', [self::class, 'enqueue_google_fonts']);
  }

  /**
   * Auto-enqueue Google Fonts from all typography fields
   */
  public static function enqueue_google_fonts(): void {
    $options    = ThemePlus_Settings::get_all_options();
    $all_fields = ThemePlus_Config::get_all_fields();
    $families   = [];

    // Names are compared in lowercase, so "arial" and "Arial" match.
    $system_fonts      = array_map('strtolower', self::$system_fonts);
    $custom_font_names = array_map(
      'strtolower',
      ThemePlus_Custom_Fonts_Manager::instance()->get_font_names()
    );

    foreach ($all_fields as $field) {
      if ($field['type'] !== 'typography') {
        continue;
      }

      $family = $options[$field['id']]['font-family'] ?? '';
      $name   = strtolower($family);

      // Skip empty values, system fonts and custom uploaded fonts.
      if ($family === '' || in_array($name, $system_fonts, true) || in_array($name, $custom_font_names, true)) {
        continue;
      }

      $families[] = $family;
    }

    // The same font chosen in several fields is requested once.
    $families = array_unique($families);

    if (empty($families)) {
      return;
    }

    wp_enqueue_style(
      'themeplus-google-fonts',
      self::build_google_fonts_url($families),
      [],
      null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External Google Fonts URL; versioning is handled remotely, appending a local version parameter is not appropriate.
    );
  }

  /**
   * Builds one Google Fonts URL for all families, with every weight and italic.
   *
   * @param string[] $families Font family names.
   */
  private static function build_google_fonts_url(array $families): string {
    $requests = [];

    foreach ($families as $family) {
      $requests[] = urlencode($family) . ':' . self::FONT_STYLES;
    }

    // The css API skips the styles a font does not have and separates fonts with "|".
    return 'https://fonts.googleapis.com/css?family=' . implode('|', $requests) . '&display=swap';
  }

}