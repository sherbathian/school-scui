document.addEventListener('DOMContentLoaded', () => {
      // Set current year dynamically
      const yearEl = document.getElementById('current-year');
      if (yearEl) yearEl.textContent = new Date().getFullYear();

      // -------------------------------------------------------------------
      // 1. DARK / LIGHT MODE TOGGLE (with localStorage persistence)
      // -------------------------------------------------------------------
      const htmlRoot = document.documentElement;
      const themeToggleBtn = document.getElementById('theme-toggle');
      const savedTheme = localStorage.getItem('mehria-theme');

      if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
        htmlRoot.classList.add('dark');
      }

      themeToggleBtn.addEventListener('click', () => {
        htmlRoot.classList.toggle('dark');
        const isDark = htmlRoot.classList.contains('dark');
        localStorage.setItem('mehria-theme', isDark ? 'dark' : 'light');
      });

      // -------------------------------------------------------------------
      // 2. MOBILE HAMBURGER MENU
      // -------------------------------------------------------------------
      const mobileMenuBtn = document.getElementById('mobile-menu-btn');
      const mobileMenu = document.getElementById('mobile-menu');
      const iconOpen = document.getElementById('hamburger-open');
      const iconClose = document.getElementById('hamburger-close');
      const mobileLinks = document.querySelectorAll('.mobile-link');

      function toggleMobileMenu(forceClose = false) {
        const isCurrentlyOpen = !mobileMenu.classList.contains('hidden');
        const shouldOpen = forceClose ? false : !isCurrentlyOpen;

        mobileMenu.classList.toggle('hidden', !shouldOpen);
        iconOpen.classList.toggle('hidden', shouldOpen);
        iconClose.classList.toggle('hidden', !shouldOpen);
        mobileMenuBtn.setAttribute('aria-expanded', String(shouldOpen));
      }

      mobileMenuBtn.addEventListener('click', () => toggleMobileMenu());
      mobileLinks.forEach(link => {
        link.addEventListener('click', () => toggleMobileMenu(true));
      });

      // -------------------------------------------------------------------
      // 4. INTERACTIVE PROGRAMS TABS
      // -------------------------------------------------------------------
      const programTabs = document.querySelectorAll('.program-tab');
      const programPanels = document.querySelectorAll('.program-panel');

      programTabs.forEach(tab => {
        tab.addEventListener('click', () => {
          const selected = tab.getAttribute('data-program');

          programTabs.forEach(t => {
            t.setAttribute('aria-selected', 'false');
            t.tabIndex = -1;
            t.classList.remove('bg-royal-600', 'text-white', 'shadow-lg', 'shadow-royal-600/25');
            t.classList.add('bg-white', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'border', 'border-royal-100', 'dark:border-slate-700');
          });

          tab.setAttribute('aria-selected', 'true');
          tab.tabIndex = 0;
          tab.classList.remove('bg-white', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-200', 'border', 'border-royal-100', 'dark:border-slate-700');
          tab.classList.add('bg-royal-600', 'text-white', 'shadow-lg', 'shadow-royal-600/25');

          programPanels.forEach(panel => {
            if (panel.id === `panel-${selected}`) {
              panel.classList.remove('hidden');
              panel.classList.add('grid');
            } else {
              panel.classList.add('hidden');
              panel.classList.remove('grid');
            }
          });
        });
      });

      const tabs = Array.from(programTabs);
      tabs.forEach((tab, index) => {
        tab.addEventListener('keydown', event => {
          const targetIndex = {
            ArrowLeft: (index - 1 + tabs.length) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
          }[event.key];

          if (!Number.isInteger(targetIndex)) return;
          event.preventDefault();
          tabs[targetIndex].click();
          tabs[targetIndex].focus();
        });
      });

      if (document.body.classList.contains('mehria-school-home')) {
        const gallery = document.getElementById('branch-photo-gallery');
        if (gallery) initBranchGallery(gallery);
        return;
      }

      // -------------------------------------------------------------------
      // 5. CAMPUS LIFE CATEGORY FILTER
      // -------------------------------------------------------------------
      const campusFilterBtns = document.querySelectorAll('.campus-filter-btn');
      const campusCards = document.querySelectorAll('.campus-card');

      campusFilterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
          const filter = btn.getAttribute('data-campus-filter');

          campusFilterBtns.forEach(b => {
            b.classList.remove('bg-royal-600', 'text-white');
            b.classList.add('bg-skybg', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-300');
          });
          btn.classList.remove('bg-skybg', 'dark:bg-slate-800', 'text-slate-700', 'dark:text-slate-300');
          btn.classList.add('bg-royal-600', 'text-white');

          campusCards.forEach(card => {
            const cat = card.getAttribute('data-campus-cat');
            if (filter === 'all' || cat === filter) {
              card.classList.remove('hidden');
            } else {
              card.classList.add('hidden');
            }
          });
        });
      });

      // -------------------------------------------------------------------
      // 6. GALLERY LIGHTBOX MODAL
      // -------------------------------------------------------------------
      const galleryItems = Array.from(document.querySelectorAll('.gallery-item'));
      const lightbox = document.getElementById('lightbox');
      const lightboxImg = document.getElementById('lightbox-img');
      const lightboxCaption = document.getElementById('lightbox-caption');
      const lightboxClose = document.getElementById('lightbox-close');
      const lightboxPrev = document.getElementById('lightbox-prev');
      const lightboxNext = document.getElementById('lightbox-next');
      let currentLightboxIndex = 0;

      function openLightbox(index) {
        currentLightboxIndex = (index + galleryItems.length) % galleryItems.length;
        const item = galleryItems[currentLightboxIndex];
        const img = item.querySelector('img');
        const caption = item.querySelector('span')?.textContent || img.alt;

        lightboxImg.src = img.src;
        lightboxImg.alt = img.alt;
        lightboxCaption.textContent = caption;
        lightbox.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
      }

      function closeLightbox() {
        lightbox.classList.add('hidden');
        document.body.style.overflow = '';
      }

      galleryItems.forEach((item, idx) => {
        item.addEventListener('click', () => openLightbox(idx));
      });

      lightboxClose.addEventListener('click', closeLightbox);
      lightboxPrev.addEventListener('click', () => openLightbox(currentLightboxIndex - 1));
      lightboxNext.addEventListener('click', () => openLightbox(currentLightboxIndex + 1));

      lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) closeLightbox();
      });

      document.addEventListener('keydown', (e) => {
        if (lightbox.classList.contains('hidden')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') openLightbox(currentLightboxIndex - 1);
        if (e.key === 'ArrowRight') openLightbox(currentLightboxIndex + 1);
      });

      // -------------------------------------------------------------------
      // 8. FAQ ACCORDION
      // -------------------------------------------------------------------
      const faqTriggers = document.querySelectorAll('.faq-trigger');

      faqTriggers.forEach(trigger => {
        trigger.addEventListener('click', () => {
          const item = trigger.closest('.faq-item');
          const content = item.querySelector('.faq-content');
          const icon = item.querySelector('.faq-icon');
          const isOpen = trigger.getAttribute('aria-expanded') === 'true';

          // Close all other items for clean single-open behavior
          faqTriggers.forEach(otherTrigger => {
            const otherItem = otherTrigger.closest('.faq-item');
            otherTrigger.setAttribute('aria-expanded', 'false');
            otherItem.querySelector('.faq-content').classList.add('hidden');
            otherItem.querySelector('.faq-icon').classList.remove('rotate-180');
          });

          if (!isOpen) {
            trigger.setAttribute('aria-expanded', 'true');
            content.classList.remove('hidden');
            icon.classList.add('rotate-180');
          }
        });
      });

      // -------------------------------------------------------------------
      // 9. WHATSAPP CONTACT FORM HANDLER
      // -------------------------------------------------------------------
      const whatsappForm = document.getElementById('whatsapp-form');
      const formFeedback = document.getElementById('form-feedback');

      whatsappForm.addEventListener('submit', (e) => {
        e.preventDefault();

        const parentName = document.getElementById('parent-name').value.trim();
        const studentName = document.getElementById('student-name').value.trim();
        const gradeLevel = document.getElementById('grade-level').value.trim();
        const inquiryType = document.getElementById('inquiry-type').value.trim();
        const parentMessage = document.getElementById('parent-message').value.trim();

        if (!parentName || !studentName || !gradeLevel) {
          formFeedback.className = 'mb-5 p-4 rounded-2xl text-sm font-semibold bg-vibrant-50 dark:bg-vibrant-900/30 text-vibrant-700 dark:text-vibrant-300 border border-vibrant-200 dark:border-vibrant-800';
          formFeedback.textContent = 'Please fill in Parent Name, Student Name, and Grade Applying For before sending.';
          formFeedback.classList.remove('hidden');
          return;
        }

        const formattedText = [
          `Assalam-o-Alaikum Mehria Quality!`,
          `*Inquiry Type:* ${inquiryType}`,
          `*Parent Name:* ${parentName}`,
          `*Student Name:* ${studentName}`,
          `*Grade Level:* ${gradeLevel}`,
          parentMessage ? `*Message:* ${parentMessage}` : ''
        ].filter(Boolean).join('\n');

        const whatsappNumber = '923044523627';
        const whatsappUrl = `https://wa.me/${whatsappNumber}?text=${encodeURIComponent(formattedText)}`;

        formFeedback.className = 'mb-5 p-4 rounded-2xl text-sm font-semibold bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800';
        formFeedback.textContent = 'Opening WhatsApp to send your inquiry to +92 304 4523627...';
        formFeedback.classList.remove('hidden');

        window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
      });
    });


function initBranchGallery(gallery) {
  const dialog = document.getElementById('branch-gallery-dialog');
  const links = Array.from(gallery.querySelectorAll('a'));
  const image = dialog.querySelector('img');
  const caption = dialog.querySelector('figcaption');
  let current = 0;

  function showPhoto(index) {
    current = (index + links.length) % links.length;
    const link = links[current];
    image.src = link.href;
    image.alt = link.querySelector('img').alt;
    caption.textContent = link.dataset.caption || image.alt;
  }

  links.forEach((link, index) => {
    link.addEventListener('click', event => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || !dialog.showModal) return;
      event.preventDefault();
      showPhoto(index);
      dialog.showModal();
    });
  });

  dialog.querySelectorAll('[data-gallery-step]').forEach(button => {
    button.addEventListener('click', () => showPhoto(current + Number(button.dataset.galleryStep)));
  });

  dialog.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    showPhoto(current + (event.key === 'ArrowLeft' ? -1 : 1));
  });
}
