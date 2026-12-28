import { test, expect } from '@playwright/test';

test.describe('TagInput accessible name', () => {
  test('a click on the field label focuses the visible Tagify input', async ({ page }) => {
    await page.goto('/demo/tags/basic');
    const host = page.locator('nowo-tag-input').first();
    const visible = host.locator('span.tagify__input').first();
    await expect(visible).toBeVisible();

    const labelId = await visible.getAttribute('aria-labelledby');
    expect(labelId).toBeTruthy();
    const label = page.locator(`[id="${labelId}"]`);
    await expect(label).toBeVisible();

    await label.click();
    await expect(visible).toBeFocused();
    expect(
      await page.evaluate(() => {
        const active = document.activeElement;
        return active instanceof HTMLElement && active.matches('span.tagify__input');
      }),
    ).toBe(true);

    await page.keyboard.type('labelfocus');
    await expect(visible).toHaveText('labelfocus');
  });

  test('an explicit aria label is set as text, never parsed as markup', async ({ page }) => {
    await page.goto('/demo/tags/basic');
    await expect(page.locator('nowo-tag-input span.tagify__input').first()).toBeVisible();

    const payload = 'x"><img src=x onerror="window.__xss=1">';
    await page.evaluate((label) => {
      const input = document.createElement('input');
      input.id = 'xss_probe';
      input.setAttribute('data-controller', 'nowo-tag-input');
      input.setAttribute('data-nowo-tag-input-aria-label-value', label);
      input.setAttribute('placeholder', label);
      const wrapper = document.createElement('div');
      wrapper.id = 'xss_probe_wrapper';
      wrapper.appendChild(input);
      document.body.appendChild(wrapper);
      (window as unknown as { NowoTagInput: { initTagInput: (el: HTMLInputElement) => void } }).NowoTagInput.initTagInput(input);
    }, payload);

    const probe = page.locator('#xss_probe_wrapper span.tagify__input');
    await expect(probe).toHaveAttribute('aria-label', payload);
    // Give a would-be onerror handler time to run.
    await page.waitForTimeout(300);
    expect(await page.locator('#xss_probe_wrapper img').count()).toBe(0);
    expect(await page.evaluate(() => (window as unknown as { __xss?: number }).__xss)).toBeUndefined();
  });
});
