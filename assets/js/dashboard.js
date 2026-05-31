document.addEventListener('DOMContentLoaded', () => {
  const cards = document.querySelectorAll('.post-card');
  cards.forEach((card, index) => {
    card.style.animationDelay = `${index * 40}ms`;
  });
});