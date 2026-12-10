'use strict';

const board = document.querySelector('[data-crm-board]');
let dragged = null;
board?.addEventListener('dragstart', (event) => {
  const card = event.target.closest('[data-lead-card]');
  if (!card || !event.dataTransfer) return;
  dragged = card;
  event.dataTransfer.setData('text/plain', card.dataset.leadCard);
  event.dataTransfer.effectAllowed = 'move';
});
board?.addEventListener('dragend', () => { dragged = null; });
board?.addEventListener('dragover', (event) => {
  if (dragged && event.target.closest('[data-crm-stage]')) event.preventDefault();
});
board?.addEventListener('drop', (event) => {
  const column = event.target.closest('[data-crm-stage]');
  if (!dragged || !column) return;
  event.preventDefault();
  const form = dragged.querySelector('form');
  const select = form.elements.namedItem('state');
  if (select.value === column.dataset.crmStage) return;
  select.value = column.dataset.crmStage;
  const appointment = form.elements.namedItem('appointment');
  appointment.required = false;
  if (select.value === 'appuntamento' && !appointment.value) {
    appointment.required = true;
    appointment.focus();
    appointment.reportValidity();
    return;
  }
  form.requestSubmit();
});
