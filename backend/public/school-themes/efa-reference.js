document.addEventListener('DOMContentLoaded', () => {
      // 1. Dynamic Copyright Year
      const yearEl = document.getElementById('current-year');
      if (yearEl) yearEl.textContent = new Date().getFullYear();

      // 2. Dismissible Announcement Bar
      const announcementBar = document.getElementById('announcement-bar');
      const closeAnnouncementBtn = document.getElementById('close-announcement');
      if (closeAnnouncementBtn && announcementBar) {
        closeAnnouncementBtn.addEventListener('click', () => {
          announcementBar.style.display = 'none';
        });
      }

      // 3. Dark / Light Mode Toggle
      const themeToggleBtn = document.getElementById('theme-toggle');
      if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
          const isDark = document.documentElement.classList.toggle('dark');
          localStorage.setItem('efa-theme', isDark ? 'dark' : 'light');
        });
      }

      // 4. Sticky Navbar Blur & Shadow Enhancement on Scroll
      const navbar = document.getElementById('navbar');
      window.addEventListener('scroll', () => {
        if (window.scrollY > 20) {
          navbar.classList.add('backdrop-blur-md', 'shadow-soft', 'bg-white/85', 'dark:bg-navy-950/85');
        } else {
          navbar.classList.remove('backdrop-blur-md', 'shadow-soft', 'bg-white/85', 'dark:bg-navy-950/85');
        }
      }, { passive: true });

      // 5. Mobile Slide-In Drawer Menu
      const mobileMenuBtn = document.getElementById('mobile-menu-btn');
      const closeDrawerBtn = document.getElementById('close-drawer-btn');
      const mobileDrawer = document.getElementById('mobile-drawer');
      const drawerBackdrop = document.getElementById('mobile-drawer-backdrop');
      const mobileNavLinks = document.querySelectorAll('.mobile-nav-link');

      function openDrawer() {
        drawerBackdrop.classList.remove('hidden');
        requestAnimationFrame(() => {
          drawerBackdrop.classList.remove('opacity-0');
          mobileDrawer.classList.remove('translate-x-full');
        });
        mobileMenuBtn.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
      }

      function closeDrawer() {
        drawerBackdrop.classList.add('opacity-0');
        mobileDrawer.classList.add('translate-x-full');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        setTimeout(() => {
          drawerBackdrop.classList.add('hidden');
        }, 300);
      }

      if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', openDrawer);
      if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', closeDrawer);
      if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);
      mobileNavLinks.forEach(link => link.addEventListener('click', closeDrawer));

      // 6. "Apply Now" Buttons Smooth Scroll & Focus Student Input
      const applyButtons = document.querySelectorAll('[data-open-apply]');
      const admissionsSection = document.getElementById('admissions');
      const studentNameInput = document.getElementById('student-name');

      applyButtons.forEach(btn => {
        btn.addEventListener('click', () => {
          closeDrawer();
          if (admissionsSection) {
            admissionsSection.scrollIntoView({ behavior: 'smooth' });
            setTimeout(() => {
              if (studentNameInput) studentNameInput.focus();
            }, 600);
          }
        });
      });

      // 8. Gallery Category Filtering & Lightbox Modal
      const filterButtons = document.querySelectorAll('.gallery-filter-btn');
      const galleryItems = document.querySelectorAll('.gallery-item');
      const lightboxModal = document.getElementById('lightbox-modal');
      const lightboxImg = document.getElementById('lightbox-img');
      const lightboxCaption = document.getElementById('lightbox-caption');
      const closeLightboxBtn = document.getElementById('close-lightbox');

      filterButtons.forEach(btn => {
        btn.addEventListener('click', () => {
          const filter = btn.getAttribute('data-filter');

          filterButtons.forEach(b => {
            b.classList.remove('bg-navy', 'text-white', 'shadow-sm');
            b.classList.add('bg-white', 'dark:bg-navy', 'text-slate-700', 'dark:text-slate-300');
          });
          btn.classList.add('bg-navy', 'text-white', 'shadow-sm');
          btn.classList.remove('bg-white', 'dark:bg-navy', 'text-slate-700', 'dark:text-slate-300');

          galleryItems.forEach(item => {
            const category = item.getAttribute('data-category');
            if (filter === 'all' || category === filter) {
              item.classList.remove('hidden');
            } else {
              item.classList.add('hidden');
            }
          });
        });
      });

      galleryItems.forEach(item => {
        item.addEventListener('click', () => {
          const img = item.querySelector('img');
          const caption = item.querySelector('p');
          if (img && lightboxModal) {
            lightboxImg.src = img.src;
            lightboxImg.alt = img.alt;
            lightboxCaption.textContent = caption ? caption.textContent : '';
            lightboxModal.classList.remove('hidden');
            lightboxModal.classList.add('flex');
          }
        });
      });

      function closeLightbox() {
        if (lightboxModal) {
          lightboxModal.classList.add('hidden');
          lightboxModal.classList.remove('flex');
        }
      }

      if (closeLightboxBtn) closeLightboxBtn.addEventListener('click', closeLightbox);
      if (lightboxModal) {
        lightboxModal.addEventListener('click', (e) => {
          if (e.target === lightboxModal) closeLightbox();
        });
      }

      const admissionForm = document.getElementById('admission-form');
      admissionForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const fields = new FormData(admissionForm);
        const draft = [
          'Admissions inquiry for EFA School System, Stadium Road Campus',
          'Student: ' + fields.get('studentName'),
          'Parent or guardian: ' + fields.get('parentName'),
          'Phone: ' + fields.get('phone'),
          'Class or wing: ' + fields.get('grade'),
          'Purpose: ' + fields.get('purpose'),
          fields.get('visitDate') ? 'Preferred visit date: ' + fields.get('visitDate') : '',
          fields.get('notes') ? 'Notes: ' + fields.get('notes') : '',
        ].filter(Boolean).join('\n');
        window.open('https://wa.me/923005101514?text=' + encodeURIComponent(draft), '_blank', 'noopener,noreferrer');
      });
    });
