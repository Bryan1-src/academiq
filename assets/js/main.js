// assets/js/main.js

function openSidebar() {
  document.getElementById('sidebar').classList.add('open');
  document.getElementById('overlay-bg').classList.add('open');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('overlay-bg').classList.remove('open');
}

// Auto-close alerts after 4s
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.alert').forEach(el => {
    if (el.dataset.autohide !== 'false') {
      setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .5s'; setTimeout(() => el.remove(), 500); }, 4000);
    }
  });
});

// Confirm delete helpers
function confirmDelete(msg) {
  return confirm(msg || 'Are you sure you want to delete this record?');
}

// Chart defaults
if (typeof Chart !== 'undefined') {
  Chart.defaults.color = '#8b90a7';
  Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';
  Chart.defaults.font.family = "'DM Sans', sans-serif";
}
