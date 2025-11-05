// === FILE: public/assets/js/about.js ===
// JS cho trang giới thiệu Yumix
(function () {
  const modal = document.getElementById('aboutVideoModal');
  if (!modal) return;

  const iframe = modal.querySelector('iframe');
  const modalInstance = bootstrap.Modal.getOrCreateInstance(modal);

  modal.addEventListener('hidden.bs.modal', () => {
    if (iframe) {
      iframe.setAttribute('src', '');
    }
  });

  document.querySelectorAll('.video-play-button').forEach((button) => {
    button.addEventListener('click', () => {
      const videoUrl = button.getAttribute('data-video');
      if (!iframe || !videoUrl) return;
      const autoplayUrl = videoUrl.includes('?') ? `${videoUrl}&autoplay=1` : `${videoUrl}?autoplay=1`;
      iframe.setAttribute('src', autoplayUrl);
    });
  });

  // Enable smooth scrolling for in-page anchors on about page
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener('click', (event) => {
      const targetId = anchor.getAttribute('href');
      if (!targetId || targetId === '#') return;
      const target = document.querySelector(targetId);
      if (!target) return;
      event.preventDefault();
      window.scrollTo({
        top: target.offsetTop - 80,
        behavior: 'smooth'
      });
      if (modalInstance) {
        modalInstance.hide();
      }
    });
  });
})();
