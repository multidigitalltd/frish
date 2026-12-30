/** Plus and minus around the quantity field of a form. */
export default function quantity(form) {
  const box = form.querySelector('.quantity');
  const input = box && box.querySelector('input.qty');
  if (!input || input.type === 'hidden' || input.readOnly) return;
  const add = (label, sign, step) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'quantity__button';
    button.textContent = sign;
    button.setAttribute('aria-label', label);
    button.addEventListener('click', () => {
      // An empty or partly typed number would make the step fail.
      if (input.value === '') input.value = input.min || 1;
      if (step > 0) input.stepUp();
      else input.stepDown();
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
    return button;
  };
  input.before(add('הפחתת הכמות', '−', -1));
  input.after(add('הגדלת הכמות', '+', 1));
}
