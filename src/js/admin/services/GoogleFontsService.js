/**
 * Google Fonts Service
 * Fetches and caches Google Fonts from Official API
 *
 * File: src/js/admin/services/GoogleFontsService.js
 */

const CACHE_KEY = 'themeplus_google_fonts_v2';
const CACHE_DURATION = 7 * 24 * 60 * 60 * 1000; // 7 days

const POPULAR_FONTS = [
  'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Oswald', 'Raleway',
  'PT Sans', 'Lora', 'Roboto Condensed', 'Source Sans Pro', 'Poppins',
  'Merriweather', 'Ubuntu', 'Roboto Slab', 'Playfair Display', 'Noto Sans',
  'PT Serif', 'Mukta', 'Rubik', 'Work Sans', 'Noto Serif', 'Titillium Web',
  'Nunito', 'Nunito Sans', 'Heebo', 'Oxygen', 'Arimo', 'PT Sans Narrow',
  'Karla', 'Cabin', 'Bitter', 'Crimson Text', 'Anton', 'Abel',
  'Josefin Sans', 'Libre Baskerville', 'Quicksand', 'Archivo', 'Hind',
  'Inconsolata', 'Dosis', 'Bebas Neue', 'Libre Franklin', 'Exo 2',
  'Barlow', 'Prompt', 'Asap', 'Varela Round', 'Inter', 'DM Sans', 'Manrope',
];

/**
 * The css2 axis part for a font's variants, e.g. "ital,wght@0,400;0,700;1,400".
 * "regular" and "italic" are weight 400; a variant ending in "italic" is the italic style.
 */
function buildAxes(variants) {
  const upright = [];
  const italic = [];

  for (const variant of variants) {
    const weight = parseInt(variant, 10) || 400;

    if (variant.endsWith('italic')) {
      italic.push(weight);
    } else {
      upright.push(weight);
    }
  }

  upright.sort((a, b) => a - b);
  italic.sort((a, b) => a - b);

  if (italic.length === 0) {
    return `wght@${upright.join(';')}`;
  }

  const tuples = [
    ...upright.map(weight => `0,${weight}`),
    ...italic.map(weight => `1,${weight}`),
  ];

  return `ital,wght@${tuples.join(';')}`;
}

class GoogleFontsService {
  constructor() {
    this.fonts = [];
    this.variants = {};
    this.loading = false;
    this.loadedFonts = new Set();
  }

  getCachedFonts() {
    try {
      const cached = localStorage.getItem(CACHE_KEY);
      if (!cached) return null;

      const data = JSON.parse(cached);

      if (Date.now() - data.timestamp < CACHE_DURATION) {
        return data.items;
      }

      localStorage.removeItem(CACHE_KEY);
      return null;
    } catch (error) {
      return null;
    }
  }

  cacheFonts(items) {
    try {
      localStorage.setItem(CACHE_KEY, JSON.stringify({items, timestamp: Date.now()}));
    } catch (error) {
      // Storage full or blocked: the list is fetched again next time.
    }
  }

  /**
   * Fonts as [{family, variants}]. The popular fonts fallback has no variants.
   */
  async fetchFromJSON() {
    const fallback = POPULAR_FONTS.map(family => ({family, variants: []}));
    const jsonUrl = window.themePlusData?.googleFontsUrl;

    if (!jsonUrl) {
      return fallback;
    }

    try {
      const response = await fetch(jsonUrl);

      if (!response.ok) {
        throw new Error('Failed to load fonts JSON');
      }

      const data = await response.json();

      // Plain array of fonts, or Google's API format with an "items" key.
      const items = Array.isArray(data) ? data : data.items;

      return items.map(item => ({family: item.family, variants: item.variants ?? []}));
    } catch (error) {
      console.warn('Google Fonts JSON failed, using fallback:', error);
      return fallback;
    }
  }

  /**
   * Stores the family names for the picker and each font's variants for previews.
   */
  setFonts(items) {
    this.fonts = items.map(item => item.family);
    this.variants = {};

    for (const item of items) {
      this.variants[item.family] = item.variants;
    }
  }

  async loadFonts() {
    if (this.loading) {
      while (this.loading) {
        await new Promise(resolve => setTimeout(resolve, 100));
      }
      return this.fonts;
    }

    const cached = this.getCachedFonts();
    if (cached) {
      this.setFonts(cached);
      return this.fonts;
    }

    this.loading = true;

    try {
      const items = await this.fetchFromJSON();
      this.setFonts(items);
      this.cacheFonts(items);
    } finally {
      this.loading = false;
    }

    return this.fonts;
  }

  async getFonts() {
    if (this.fonts.length > 0) {
      return this.fonts;
    }
    return await this.loadFonts();
  }

  /**
   * Loads a font for the picker preview, with every weight and style it has.
   */
  loadFontPreview(fontFamily) {
    if (this.loadedFonts.has(fontFamily)) {
      return;
    }

    const variants = this.variants[fontFamily] ?? [];
    const axes = variants.length > 0 ? `:${buildAxes(variants)}` : '';
    const fontUrl = `https://fonts.googleapis.com/css2?family=${fontFamily.replace(/\s+/g, '+')}${axes}&display=swap`;
    const linkId = `google-font-${fontFamily.replace(/\s+/g, '-').toLowerCase()}`;

    const existingLink = document.getElementById(linkId);

    if (existingLink) {
      existingLink.href = fontUrl;
    } else {
      const link = document.createElement('link');
      link.id = linkId;
      link.rel = 'stylesheet';
      link.href = fontUrl;
      document.head.appendChild(link);
    }

    this.loadedFonts.add(fontFamily);
  }

  clearCache() {
    localStorage.removeItem(CACHE_KEY);
    this.fonts = [];
    this.loadedFonts.clear();
  }
}

export default new GoogleFontsService();