/**
 * ThemePlus Shortcode Field - With Paste Button
 *
 * File: src/js/admin/components/Fields/ShortcodeField.jsx
 */

import {__} from '@wordpress/i18n';
import {useState, useRef} from '@wordpress/element';
import Button from "../Common/Button";

function ShortcodeField({
                          id,
                          label,
                          value = '',
                          onChange,
                          placeholder = '[my-shortcode]',
                          help = '',
                        }) {
  const [pasted, setPasted]             = useState(false);
  const [pasteBlocked, setPasteBlocked] = useState(false);
  const inputRef                        = useRef(null);

  /**
   * Focuses the input and shows the keyboard shortcut instead.
   */
  const showManualPaste = () => {
    setPasteBlocked(true);
    inputRef.current?.focus();
  };

  /**
   * Paste from clipboard. The clipboard API exists only on HTTPS pages and localhost.
   */
  const handlePaste = async () => {
    if (!navigator.clipboard?.readText) {
      showManualPaste();
      return;
    }

    try {
      const text = await navigator.clipboard.readText();

      if (text) {
        onChange(text);
        setPasteBlocked(false);
        setPasted(true);
        setTimeout(() => setPasted(false), 2000);
      }
    } catch (error) {
      // The user or the browser denied clipboard access.
      showManualPaste();
    }
  };

  return (
    <div className="tpo-field tpo-field--shortcode">
      {label && (
        <div className="tpo-field__header">
          <label htmlFor={id} className="tpo-field__label">
            {label}
          </label>
        </div>
      )}

      <div className="tpo-field__body">
        <div className="tpo-shortcode tpo-field-has-btn">
          <input
            id={id}
            name={id}
            ref={inputRef}
            type="text"
            className="tpo-shortcode__input tpo-field-has-btn__input"
            value={value || ''}
            onChange={(e) => {
              onChange(e.target.value);
              setPasteBlocked(false);
            }}
            placeholder={placeholder}
            autoComplete="off"
          />
          <Button
            size="auto"
            onClick={handlePaste}
            title={__('Paste from clipboard', 'themeplus')}>
            {pasted ? (
              <>
                <i className="fas fa-check"/>
                <span>{__('Pasted!', 'themeplus')}</span>
              </>
            ) : (
              <>
                <i className="fas fa-paste"/>
                <span>{__('Paste', 'themeplus')}</span>
              </>
            )}
          </Button>
        </div>
      </div>

      {pasteBlocked && (
        <div className="tpo-field__help" role="status">
          {__('Paste with Ctrl+V (Cmd+V on Mac).', 'themeplus')}
        </div>
      )}

      {help && (
        <div className="tpo-field__help">
          {help}
        </div>
      )}
    </div>
  );
}

export default ShortcodeField;