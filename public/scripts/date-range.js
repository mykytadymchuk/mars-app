const rangeToggle = document.getElementById('range-toggle');
const rangeForm = document.getElementById('range-form');

rangeToggle.addEventListener('click', () => {
  rangeForm.hidden = !rangeForm.hidden;
  rangeToggle.setAttribute('aria-expanded', String(!rangeForm.hidden));
});
