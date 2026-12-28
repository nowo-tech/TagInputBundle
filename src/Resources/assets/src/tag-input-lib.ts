/**
 * Tag input library shared by the custom element and the standalone IIFE.
 * Initializes Tagify on Symfony form fields enhanced with data-nowo-tag-input attributes.
 */

import Tagify from '@yaireo/tagify';

import { createBundleLogger } from './logger';
import type { BundleLogger } from './logger';

export const TAG_NOWO_TAG_INPUT = 'nowo-tag-input';
export const HOST_SELECTOR = `${TAG_NOWO_TAG_INPUT}, [data-nowo-tag-container="1"]`;
export const INPUT_SELECTOR =
  'input[data-controller*="nowo-tag-input"], textarea[data-controller*="nowo-tag-input"]';

export type TagifyInput = HTMLInputElement | HTMLTextAreaElement;

export type TagifySettings = {
  maxTags?: number;
  whitelist?: string[];
  pattern?: RegExp | null;
  duplicates?: boolean;
  dropdown?: {
    enabled: boolean;
    maxItems: number;
    closeOnSelect: boolean;
    highlightFirst: boolean;
  };
  placeholder?: string;
};

/** Marker on a field label whose click listener is already bound (one listener per label across re-mounts). */
export const LABEL_BOUND_ATTRIBUTE = 'data-nowo-tag-input-label-bound';

let bundleLogger: BundleLogger | null = null;

/**
 * @param logger - Bundle logger used by init helpers.
 */
export function setBundleLogger(logger: BundleLogger): void {
  bundleLogger = logger;
}

/**
 * @returns Active logger, or a silent fallback if the entry has not registered one.
 */
export function getLogger(): BundleLogger {
  if (bundleLogger !== null) {
    return bundleLogger;
  }

  return createBundleLogger('tag-input');
}

/**
 * @param value - Attribute/dataset flag.
 */
export function toBool(value: string | undefined): boolean {
  return value === '1' || value === 'true';
}

/**
 * @param raw - JSON array of allowed tags.
 */
export function parseWhitelist(raw: string | undefined): string[] | undefined {
  if (!raw) {
    return undefined;
  }

  try {
    const parsed = JSON.parse(raw) as unknown;
    if (!Array.isArray(parsed)) {
      return undefined;
    }

    return parsed.filter((item): item is string => typeof item === 'string');
  } catch {
    getLogger().warn('invalid whitelist JSON', { raw });
    return undefined;
  }
}

/**
 * @param raw - Regex source without delimiters.
 */
export function parsePattern(raw: string | undefined): RegExp | null {
  if (!raw) {
    return null;
  }

  try {
    return new RegExp(raw);
  } catch {
    getLogger().warn('invalid pattern regex', { raw });
    return null;
  }
}

/**
 * @param input - Native field Tagify wraps.
 */
export function buildSettings(input: TagifyInput): TagifySettings {
  const dataset = input.dataset;
  const maxTagsRaw = dataset.nowoTagInputMaxTagsValue;
  const settings: TagifySettings = {
    duplicates: toBool(dataset.nowoTagInputDuplicatesValue),
    dropdown: {
      enabled: toBool(dataset.nowoTagInputDropdownEnabledValue),
      maxItems: 20,
      closeOnSelect: true,
      highlightFirst: true,
    },
  };

  if (maxTagsRaw !== undefined && maxTagsRaw !== '') {
    const maxTags = Number.parseInt(maxTagsRaw, 10);
    if (!Number.isNaN(maxTags) && maxTags > 0) {
      settings.maxTags = maxTags;
    }
  }

  const whitelist = parseWhitelist(dataset.nowoTagInputWhitelistValue);
  if (whitelist !== undefined && whitelist.length > 0) {
    settings.whitelist = whitelist;
  }

  const pattern = parsePattern(dataset.nowoTagInputPatternValue);
  if (pattern !== null) {
    settings.pattern = pattern;
  }

  const placeholder = dataset.nowoTagInputPlaceholderValue;
  if (placeholder !== undefined && placeholder !== '') {
    settings.placeholder = placeholder;
  }

  // Tagify escapes the placeholder itself. The accessible name is never passed to Tagify (its input template
  // interpolates `a11y.inputAriaLabel` unescaped): applyAccessibleName sets it as an attribute after the build.

  return settings;
}

/**
 * Finds the visible label of a field: the element named by `data-nowo-tag-input-labelledby-value`, else
 * `label[for=<id>]` (given an id when it has none).
 *
 * @param input - Native field Tagify wraps.
 */
export function findLabel(input: TagifyInput): HTMLElement | null {
  const labelId = input.dataset.nowoTagInputLabelledbyValue;
  if (labelId !== undefined && labelId !== '') {
    const byId = document.getElementById(labelId);
    if (byId !== null) {
      return byId;
    }
  }

  if (input.id === '') {
    return null;
  }

  const byFor = Array.from(document.querySelectorAll<HTMLLabelElement>('label[for]')).find(
    (label) => label.htmlFor === input.id,
  );
  if (byFor === undefined) {
    return null;
  }
  if (byFor.id === '') {
    byFor.id = `${input.id}_label`;
  }

  return byFor;
}

/**
 * Binds one click listener per label: the default action would focus the hidden native field, so it is prevented
 * and the visible Tagify input named by the label (`aria-labelledby`) is focused instead. The input is looked up
 * at click time, so a re-mounted field reuses the listener.
 *
 * @param label - Field label.
 */
export function bindLabelFocus(label: HTMLElement): void {
  if (label.hasAttribute(LABEL_BOUND_ATTRIBUTE)) {
    return;
  }
  label.setAttribute(LABEL_BOUND_ATTRIBUTE, '1');
  label.addEventListener('click', (event) => {
    const visible = Array.from(document.querySelectorAll<HTMLElement>('.tagify__input')).find(
      (element) => element.getAttribute('aria-labelledby') === label.id,
    );
    if (visible === undefined) {
      return;
    }
    event.preventDefault();
    visible.focus();
  });
}

/**
 * Names the visible (contenteditable) Tagify input: an explicit label (`data-nowo-tag-input-aria-label-value`) is
 * set as the `aria-label` attribute (never through Tagify's unescaped template). Otherwise `aria-labelledby` points
 * at the field label, because `for` cannot target a contenteditable element; fallbacks are the native field's
 * aria-label, then the bundled text. `false` sets no data attribute, which keeps Tagify's default.
 *
 * @param input - Native field Tagify wraps.
 * @param visible - Tagify's visible input (`.tagify__input`).
 */
export function applyAccessibleName(input: TagifyInput, visible: HTMLElement): void {
  const dataset = input.dataset;
  const explicit = dataset.nowoTagInputAriaLabelValue;
  if (explicit !== undefined && explicit !== '') {
    visible.setAttribute('aria-label', explicit);

    return;
  }
  if (dataset.nowoTagInputLabelledbyValue === undefined && dataset.nowoTagInputDefaultAriaLabelValue === undefined) {
    return;
  }

  const label = findLabel(input);
  if (label !== null) {
    visible.setAttribute('aria-labelledby', label.id);
    bindLabelFocus(label);

    return;
  }

  const own = input.getAttribute('aria-label');
  if (own !== null && own !== '') {
    visible.setAttribute('aria-label', own);
  } else if (dataset.nowoTagInputDefaultAriaLabelValue !== undefined && dataset.nowoTagInputDefaultAriaLabelValue !== '') {
    visible.setAttribute('aria-label', dataset.nowoTagInputDefaultAriaLabelValue);
  }
}

/**
 * @param input - Native field to enhance.
 */
export function initTagInput(input: TagifyInput): void {
  if (input.dataset.nowoTagInputInitialized === '1') {
    return;
  }

  const settings = buildSettings(input);
  // Tagify mutates the input in place; the instance is owned by the host element.
  const tagify = new Tagify(input, settings);
  applyAccessibleName(input, tagify.DOM.input);
  input.dataset.nowoTagInputInitialized = '1';
}

/**
 * Initialize Tagify on a host custom element or legacy wrapper.
 *
 * @param host - `<nowo-tag-input>` or `[data-nowo-tag-container]`.
 */
export function initTagContainer(host: HTMLElement): void {
  const input = host.querySelector<TagifyInput>(INPUT_SELECTOR);
  if (input) {
    initTagInput(input);
  }
}

/**
 * Discover and initialize every tag field currently in the document.
 */
export function initAllTagInputs(): void {
  const inputs = Array.from(document.querySelectorAll<TagifyInput>(INPUT_SELECTOR));
  getLogger().info('initializing tag inputs', { count: inputs.length });
  inputs.forEach(initTagInput);
}

let observer: MutationObserver | null = null;

/**
 * Initialize existing hosts and watch for nodes added later (Turbo / live forms).
 */
export function runInitAndObserve(): void {
  initAllTagInputs();
  if (observer !== null || typeof MutationObserver === 'undefined' || document.body === null) {
    return;
  }

  observer = new MutationObserver((mutations) => {
    for (const mutation of mutations) {
      mutation.addedNodes.forEach((node) => {
        if (!(node instanceof HTMLElement)) {
          return;
        }
        if (node.matches(HOST_SELECTOR)) {
          initTagContainer(node);
        } else if (node.matches(INPUT_SELECTOR)) {
          initTagInput(node as TagifyInput);
        }
        node.querySelectorAll<HTMLElement>(HOST_SELECTOR).forEach(initTagContainer);
        node.querySelectorAll<TagifyInput>(INPUT_SELECTOR).forEach(initTagInput);
      });
    }
  });
  observer.observe(document.body, { childList: true, subtree: true });
}

/**
 * Disconnect the document observer. Used by tests when resetting modules.
 */
export function stopObserving(): void {
  observer?.disconnect();
  observer = null;
}
