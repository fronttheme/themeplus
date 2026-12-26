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
   * Google Fonts list shipped with the plugin, relative to the plugin folder.
   */
  private const FONTS_JSON = 'assets/data/google-fonts.json';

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

      // A field without a saved value uses its default from the theme's config.
      $value  = $options[$field['id']] ?? ($field['default'] ?? []);
      $family = is_array($value) ? ($value['font-family'] ?? '') : '';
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

    // The URL is cached, so the fonts list is read only when the chosen fonts or the plugin version change.
    $cache_key = 'themeplus_fonts_url_' . md5(implode('|', $families) . THEMEPLUS_VERSION);
    $font_url  = get_transient($cache_key);

    if ($font_url === false) {
      $font_url = self::build_google_fonts_url($families);

      // Only a working URL is cached, so an empty result is built again on the next page load.
      if ($font_url !== '') {
        set_transient($cache_key, $font_url, MONTH_IN_SECONDS);
      }
    }

    if ($font_url === '') {
      return;
    }

    wp_enqueue_style(
      'themeplus-google-fonts',
      $font_url,
      [],
      null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External Google Fonts URL; versioning is handled remotely, appending a local version parameter is not appropriate.
    );
  }

  /**
   * Builds one css2 URL for all families, with every weight and style each font has.
   *
   * @param string[] $families Font family names.
   * @return string The URL, or an empty string when no family is a Google Font.
   */
  private static function build_google_fonts_url(array $families): string {
    $variants = self::get_font_variants();
    $requests = [];

    foreach ($families as $family) {
      // Only fonts in the bundled list are Google Fonts; an unknown name would make Google reject the whole URL.
      if (empty($variants[$family])) {
        continue;
      }

      $requests[] = 'family=' . urlencode($family) . ':' . self::build_axes($variants[$family]);
    }

    if (empty($requests)) {
      return '';
    }

    return 'https://fonts.googleapis.com/css2?' . implode('&', $requests) . '&display=swap';
  }

  /**
   * Variants of every font in the bundled list, keyed by family name.
   *
   * @return array<string, string[]>
   */
  private static function get_font_variants(): array {
    $data = wp_json_file_decode(THEMEPLUS_PATH . self::FONTS_JSON, ['associative' => true]);

    if (!is_array($data)) {
      return [];
    }

    // The list is either a plain array of fonts or Google's API format with an "items" key.
    $items    = $data['items'] ?? $data;
    $variants = [];

    foreach ($items as $item) {
      if (isset($item['family'], $item['variants'])) {
        $variants[$item['family']] = $item['variants'];
      }
    }

    return $variants;
  }

  /**
   * The css2 axis part for a font's variants, e.g. "ital,wght@0,400;0,700;1,400".
   *
   * @param string[] $variants Variants from the fonts list, such as "regular", "700" or "700italic".
   */
  private static function build_axes(array $variants): string {
    $upright = [];
    $italic  = [];

    foreach ($variants as $variant) {
      // (int) reads the leading digits: "700italic" becomes 700, "regular" and "italic" become 0.
      $weight = (int)$variant;

      if ($weight === 0) {
        $weight = 400;
      }

      if (str_ends_with($variant, 'italic')) {
        $italic[] = $weight;
      } else {
        $upright[] = $weight;
      }
    }

    sort($upright);
    sort($italic);

    if (empty($italic)) {
      return 'wght@' . implode(';', $upright);
    }

    // css2 lists upright tuples (0,weight) first, then italic tuples (1,weight), each in ascending order.
    $tuples = [];

    foreach ($upright as $weight) {
      $tuples[] = '0,' . $weight;
    }

    foreach ($italic as $weight) {
      $tuples[] = '1,' . $weight;
    }

    return 'ital,wght@' . implode(';', $tuples);
  }

}