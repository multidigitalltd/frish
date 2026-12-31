/** The second picture of a product, loaded only when the pointer comes to its card. */
document.addEventListener('pointerover', (event) => {
  const card = event.pointerType === 'mouse' && event.target.closest('[data-second]');
  if (!card) return;
  const image = new Image();
  image.alt = '';
  image.className = 'card__second';
  image.onload = () => {
    card.querySelector('.card__picture').append(image);
    image.getBoundingClientRect(); // The change from hidden to shown has to be seen.
    image.classList.add('is-ready');
  };
  image.src = card.dataset.second;
  delete card.dataset.second;
});
