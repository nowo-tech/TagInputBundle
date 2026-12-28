import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

async function flushMutations(): Promise<void> {
  await new Promise((resolve) => setTimeout(resolve, 0));
}

describe('tag-input-lib', () => {
  beforeEach(() => {
    vi.resetModules();
    document.body.innerHTML = '';
  });

  afterEach(async () => {
    const { stopObserving } = await import('./tag-input-lib');
    stopObserving();
    vi.restoreAllMocks();
  });

  it('falls back to a fresh logger when none was registered', async () => {
    const { getLogger, setBundleLogger } = await import('./tag-input-lib');
    const fallback = getLogger();
    expect(typeof fallback.warn).toBe('function');

    const custom = { ...fallback };
    setBundleLogger(custom);
    expect(getLogger()).toBe(custom);
  });

  it('parses flags, whitelist and pattern edge cases', async () => {
    const { toBool, parseWhitelist, parsePattern } = await import('./tag-input-lib');

    expect(toBool('1')).toBe(true);
    expect(toBool('true')).toBe(true);
    expect(toBool('0')).toBe(false);
    expect(toBool(undefined)).toBe(false);

    expect(parseWhitelist(undefined)).toBeUndefined();
    expect(parseWhitelist('')).toBeUndefined();
    expect(parseWhitelist('["a", 1, "b", null]')).toEqual(['a', 'b']);

    expect(parsePattern(undefined)).toBeNull();
    expect(parsePattern('^x$')?.test('x')).toBe(true);
  });

  it('ignores invalid, zero and empty max tags / empty whitelist / empty placeholder', async () => {
    const { buildSettings } = await import('./tag-input-lib');

    for (const raw of ['', 'abc', '0', '-2']) {
      const input = document.createElement('input');
      input.dataset.nowoTagInputMaxTagsValue = raw;
      input.dataset.nowoTagInputWhitelistValue = '[]';
      input.dataset.nowoTagInputPlaceholderValue = '';

      const settings = buildSettings(input);

      expect(settings.maxTags).toBeUndefined();
      expect(settings.whitelist).toBeUndefined();
      expect(settings.placeholder).toBeUndefined();
      expect(settings.pattern).toBeUndefined();
      expect(settings.duplicates).toBe(false);
      expect(settings.dropdown?.enabled).toBe(false);
    }
  });

  it('initTagContainer ignores hosts without a tag field', async () => {
    const { initTagContainer } = await import('./tag-input-lib');
    const host = document.createElement('div');
    host.innerHTML = '<input type="text" />';

    initTagContainer(host);

    expect(host.querySelector('.tagify')).toBeNull();
  });

  it('initializes fields added after load (host, bare input and nested descendants)', async () => {
    const { runInitAndObserve } = await import('./tag-input-lib');
    runInitAndObserve();
    // Second call must not register a second observer.
    runInitAndObserve();

    const host = document.createElement('div');
    host.setAttribute('data-nowo-tag-container', '1');
    host.innerHTML = '<input data-controller="nowo-tag-input" />';

    const bare = document.createElement('input');
    bare.setAttribute('data-controller', 'nowo-tag-input');

    const wrapper = document.createElement('section');
    wrapper.innerHTML = `
      <div data-nowo-tag-container="1"><textarea data-controller="nowo-tag-input"></textarea></div>
      <input data-controller="nowo-tag-input" />
    `;

    document.body.append(host, bare, wrapper, document.createTextNode('text node'));
    await flushMutations();

    const fields = Array.from(
      document.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>('[data-controller*="nowo-tag-input"]'),
    );
    expect(fields).toHaveLength(4);
    for (const field of fields) {
      expect(field.dataset.nowoTagInputInitialized).toBe('1');
    }
  });

  it('skips observing when MutationObserver is unavailable', async () => {
    const original = globalThis.MutationObserver;
    Object.defineProperty(globalThis, 'MutationObserver', { configurable: true, writable: true, value: undefined });
    try {
      const { runInitAndObserve } = await import('./tag-input-lib');
      expect(() => runInitAndObserve()).not.toThrow();

      const input = document.createElement('input');
      input.setAttribute('data-controller', 'nowo-tag-input');
      document.body.appendChild(input);
      await flushMutations();

      expect(input.dataset.nowoTagInputInitialized).toBeUndefined();
    } finally {
      Object.defineProperty(globalThis, 'MutationObserver', { configurable: true, writable: true, value: original });
    }
  });

  it('stopObserving is safe without an active observer', async () => {
    const { stopObserving } = await import('./tag-input-lib');
    expect(() => stopObserving()).not.toThrow();
  });

  describe('accessible name', () => {
    function mount(html: string): HTMLInputElement {
      document.body.innerHTML = html;
      return document.querySelector('input[data-controller*="nowo-tag-input"]') as HTMLInputElement;
    }

    it('sets an explicit aria label as an attribute, not through Tagify settings', async () => {
      const { buildSettings, initTagInput } = await import('./tag-input-lib');
      const input = mount('<input id="f" data-controller="nowo-tag-input" data-nowo-tag-input-aria-label-value="Skills" />');

      expect(buildSettings(input)).not.toHaveProperty('a11y');
      initTagInput(input);

      const visible = document.querySelector('.tagify__input') as HTMLElement;
      expect(visible.getAttribute('aria-label')).toBe('Skills');
      expect(visible.hasAttribute('aria-labelledby')).toBe(false);
    });

    it('keeps the Tagify default when no attribute is present (false)', async () => {
      const { buildSettings, initTagInput } = await import('./tag-input-lib');
      const input = mount('<label for="f">Label</label><input id="f" data-controller="nowo-tag-input" />');

      expect(buildSettings(input)).not.toHaveProperty('a11y');
      initTagInput(input);

      const visible = document.querySelector('.tagify__input') as HTMLElement;
      expect(visible.getAttribute('aria-label')).toBe('Tags input field');
      expect(visible.hasAttribute('aria-labelledby')).toBe(false);
    });

    it('names the visible input by the label id and focuses it on label click', async () => {
      const { initTagInput } = await import('./tag-input-lib');
      const input = mount(
        '<label id="f_label" for="f">Skills</label><input id="f" data-controller="nowo-tag-input" data-nowo-tag-input-labelledby-value="f_label" data-nowo-tag-input-default-aria-label-value="Tags" />',
      );
      initTagInput(input);

      const visible = document.querySelector('.tagify__input') as HTMLElement;
      expect(visible.getAttribute('aria-labelledby')).toBe('f_label');
      expect(document.getElementById(visible.getAttribute('aria-labelledby') as string)?.textContent).toBe('Skills');

      const focus = vi.spyOn(visible, 'focus');
      const label = document.getElementById('f_label') as HTMLElement;
      const click = new MouseEvent('click', { bubbles: true, cancelable: true });
      label.dispatchEvent(click);
      expect(focus).toHaveBeenCalledTimes(1);
      // The default action would focus the hidden native field.
      expect(click.defaultPrevented).toBe(true);
      expect(label.getAttribute('data-nowo-tag-input-label-bound')).toBe('1');
    });

    it('does not inject markup from an explicit aria label', async () => {
      const { initTagInput } = await import('./tag-input-lib');
      const payload = 'x"><img src=x onerror="window.__xss=1">';
      document.body.innerHTML = '<label for="f">Skills</label><input id="f" data-controller="nowo-tag-input" />';
      const input = document.getElementById('f') as HTMLInputElement;
      input.setAttribute('data-nowo-tag-input-aria-label-value', payload);
      input.setAttribute('placeholder', payload);
      initTagInput(input);
      await flushMutations();

      expect(document.querySelector('img')).toBeNull();
      expect((window as unknown as { __xss?: number }).__xss).toBeUndefined();
      const visible = document.querySelector('.tagify__input') as HTMLElement;
      expect(visible.getAttribute('aria-label')).toBe(payload);
      expect(visible.getAttribute('aria-placeholder')).toBe(payload);
    });

    it('binds one label listener across re-mounts and focuses the current input', async () => {
      const { initTagInput } = await import('./tag-input-lib');
      const field =
        '<input id="f" data-controller="nowo-tag-input" data-nowo-tag-input-labelledby-value="f_label" data-nowo-tag-input-default-aria-label-value="Tags" />';
      document.body.innerHTML = `<label id="f_label" for="f">Skills</label><div id="slot">${field}</div>`;
      const label = document.getElementById('f_label') as HTMLElement;
      const listen = vi.spyOn(label, 'addEventListener');
      initTagInput(document.getElementById('f') as HTMLInputElement);

      // Re-mount: the old widget goes away, a fresh field is enhanced.
      (document.getElementById('slot') as HTMLElement).innerHTML = field;
      initTagInput(document.getElementById('f') as HTMLInputElement);
      expect(listen).toHaveBeenCalledTimes(1);

      const visible = document.querySelector('.tagify__input') as HTMLElement;
      const focus = vi.spyOn(visible, 'focus');
      label.click();
      expect(focus).toHaveBeenCalledTimes(1);
    });

    it('leaves the label default action alone when no Tagify input is named by it', async () => {
      const { bindLabelFocus } = await import('./tag-input-lib');
      document.body.innerHTML = '<label id="lonely">Lonely</label>';
      const label = document.getElementById('lonely') as HTMLElement;
      bindLabelFocus(label);
      const click = new MouseEvent('click', { bubbles: true, cancelable: true });
      label.dispatchEvent(click);
      expect(click.defaultPrevented).toBe(false);
    });

    it('finds label[for] and gives it an id when the label has none', async () => {
      const { initTagInput } = await import('./tag-input-lib');
      const input = mount(
        '<label for="f">Skills</label><label for="other">Other</label><input id="f" data-controller="nowo-tag-input" data-nowo-tag-input-labelledby-value="missing" />',
      );
      initTagInput(input);

      const visible = document.querySelector('.tagify__input') as HTMLElement;
      expect(visible.getAttribute('aria-labelledby')).toBe('f_label');
      expect(document.querySelector('label[for="f"]')?.id).toBe('f_label');
    });

    it('copies the native aria-label when there is no label', async () => {
      const { initTagInput } = await import('./tag-input-lib');
      const input = mount(
        '<input id="f" aria-label="Drawer tags" data-controller="nowo-tag-input" data-nowo-tag-input-labelledby-value="f_label" data-nowo-tag-input-default-aria-label-value="Tags" />',
      );
      initTagInput(input);

      const visible = document.querySelector('.tagify__input') as HTMLElement;
      expect(visible.getAttribute('aria-label')).toBe('Drawer tags');
      expect(visible.hasAttribute('aria-labelledby')).toBe(false);
    });

    it('uses the bundled translated text without label or aria-label', async () => {
      const { initTagInput } = await import('./tag-input-lib');
      const input = mount(
        '<input id="f" data-controller="nowo-tag-input" data-nowo-tag-input-labelledby-value="f_label" data-nowo-tag-input-default-aria-label-value="Etiquetas" />',
      );
      initTagInput(input);

      expect((document.querySelector('.tagify__input') as HTMLElement).getAttribute('aria-label')).toBe('Etiquetas');
    });

    it('keeps the Tagify default when nothing names the field and the id is empty', async () => {
      const { initTagInput } = await import('./tag-input-lib');
      const input = mount(
        '<input data-controller="nowo-tag-input" data-nowo-tag-input-labelledby-value="" data-nowo-tag-input-default-aria-label-value="" />',
      );
      initTagInput(input);

      expect((document.querySelector('.tagify__input') as HTMLElement).getAttribute('aria-label')).toBe('Tags input field');
    });
  });
});
