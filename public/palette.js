/* Keeps the native colour picker, the hex input and the contrast badge in step.
   The form posts the hex input, so everything still works with this file absent. */
(() => {
  const lum = (hex) => {
    const v = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
      .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
    return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
  };
  const contrast = (a, b) => {
    const x = lum(a);
    const y = lum(b);
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
  };

  document.querySelectorAll('[data-colorfield]').forEach((field) => {
    const pick = field.querySelector('[data-color-pick]');
    const hex = field.querySelector('[data-color-hex]');
    const badge = field.querySelector('[data-color-contrast]');
    const against = field.dataset.against || '#ffffff';
    if (!pick || !hex) return;

    const sync = (value, from) => {
      const v = value.toLowerCase();
      if (!/^#[0-9a-f]{6}$/.test(v)) return;
      if (from !== 'pick') pick.value = v;
      if (from !== 'hex') hex.value = v;
      if (badge) {
        const ratio = contrast(v, against);
        badge.textContent = `${ratio.toFixed(1).replace('.', ',')}:1 ${ratio >= 4.5 ? 'AA' : '< AA'}`;
        badge.classList.toggle('ok', ratio >= 4.5);
        badge.classList.toggle('low', ratio < 4.5);
      }
    };

    pick.addEventListener('input', () => sync(pick.value, 'pick'));
    hex.addEventListener('input', () => sync(hex.value, 'hex'));
    hex.addEventListener('blur', () => sync(pick.value, 'pick'));
  });
})();
