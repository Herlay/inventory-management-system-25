// Modal open/close
document.addEventListener('click', (e) => {
  if (e.target.matches('[data-open-modal]')) {
    const id = e.target.getAttribute('data-open-modal');
    document.querySelector(id)?.classList.add('show');
  }
  if (e.target.matches('[data-close-modal]') || e.target.closest('.modal')?.id && e.target.classList.contains('modal')) {
    e.target.closest('.modal')?.classList.remove('show');
  }
});
