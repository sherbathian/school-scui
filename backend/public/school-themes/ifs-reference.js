document.addEventListener('DOMContentLoaded', () => {
      // 1. Mobile Navigation Toggle
      const mobileMenuBtn = document.getElementById('mobile-menu-btn');
      const mobileMenu = document.getElementById('mobile-menu');
      const menuIcon = document.getElementById('menu-icon');
      const mobileNavLinks = document.querySelectorAll('.mobile-nav-link');

      mobileMenuBtn.addEventListener('click', () => {
        const isHidden = mobileMenu.classList.toggle('hidden');
        mobileMenuBtn.setAttribute('aria-expanded', String(!isHidden));
        menuIcon.classList.toggle('fa-bars', isHidden);
        menuIcon.classList.toggle('fa-xmark', !isHidden);
      });

      mobileNavLinks.forEach(link => {
        link.addEventListener('click', () => {
          mobileMenu.classList.add('hidden');
          mobileMenuBtn.setAttribute('aria-expanded', 'false');
          menuIcon.classList.add('fa-bars');
          menuIcon.classList.remove('fa-xmark');
        });
      });

      // 2. Active Navigation Link Highlighting on Scroll & Back-to-Top Visibility
      const sections = document.querySelectorAll('section[id]');
      const navLinks = document.querySelectorAll('.nav-link');
      const backToTopBtn = document.getElementById('back-to-top');

      function handleScroll() {
        const scrollY = window.scrollY;

        // Back-to-top toggle
        if (scrollY > 450) {
          backToTopBtn.classList.remove('opacity-0', 'pointer-events-none');
        } else {
          backToTopBtn.classList.add('opacity-0', 'pointer-events-none');
        }

        // Active nav highlighting
        let currentId = 'home';
        sections.forEach(section => {
          const sectionTop = section.offsetTop - 130;
          if (scrollY >= sectionTop) {
            currentId = section.getAttribute('id');
          }
        });

        navLinks.forEach(link => {
          link.classList.remove('active');
          if (link.getAttribute('href') === `#${currentId}`) {
            link.classList.add('active');
          }
        });
      }

      handleScroll();
      window.addEventListener('scroll', handleScroll, { passive: true });
      backToTopBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });

      // 4. Gallery Lightbox
      const lightbox = document.getElementById('lightbox');
      const lightboxImg = document.getElementById('lightbox-img');
      const lightboxCaption = document.getElementById('lightbox-caption');
      const lightboxClose = document.getElementById('lightbox-close');
      const galleryItems = document.querySelectorAll('.gallery-item');

      let lastGalleryButton;
      galleryItems.forEach(item => {
        item.addEventListener('click', () => {
          lastGalleryButton = item;
          lightboxImg.src = item.dataset.src;
          lightboxImg.alt = item.querySelector('img').alt;
          lightboxCaption.textContent = item.dataset.caption;
          lightbox.classList.remove('hidden');
          lightbox.classList.add('flex');
          lightboxClose.focus();
          document.body.style.overflow = 'hidden';
        });
      });

      function closeLightbox() {
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
        lightboxImg.removeAttribute('src');
        lastGalleryButton?.focus();
        document.body.style.overflow = '';
      }

      lightboxClose.addEventListener('click', closeLightbox);
      lightbox.addEventListener('click', (e) => {
        if (e.target === lightbox) closeLightbox();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !lightbox.classList.contains('hidden')) {
          closeLightbox();
        }
      });

      // 5. Testimonials Carousel (EDITABLE TESTIMONIALS)
      const testimonials = JSON.parse(document.getElementById("ifs-testimonials").textContent);

      if (testimonials.length > 1) {
        let currentSlide = 0;
        const textEl = document.getElementById('testimonial-text');
        const authorEl = document.getElementById('testimonial-author');
        const roleEl = document.getElementById('testimonial-role');
        const dotsContainer = document.getElementById('testimonial-dots');

        function renderTestimonials() {
          const item = testimonials[currentSlide];
          textEl.textContent = item.text;
          authorEl.textContent = item.author;
          roleEl.textContent = item.role;

          dotsContainer.innerHTML = '';
          testimonials.forEach((_, idx) => {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.ariaLabel = `Go to testimonial ${idx + 1}`;
            dot.className = `h-2.5 rounded-full transition-all ${idx === currentSlide ? 'w-7 bg-primary' : 'w-2.5 bg-slate-300 hover:bg-primary/50'}`;
            dot.addEventListener('click', () => {
              currentSlide = idx;
              renderTestimonials();
            });
            dotsContainer.appendChild(dot);
          });
        }

        document.getElementById('prev-testimonial').addEventListener('click', () => {
          currentSlide = (currentSlide - 1 + testimonials.length) % testimonials.length;
          renderTestimonials();
        });

        document.getElementById('next-testimonial').addEventListener('click', () => {
          currentSlide = (currentSlide + 1) % testimonials.length;
          renderTestimonials();
        });

        renderTestimonials();

      }

      // 6. Contact Form Submission (WhatsApp & Mailto)
      const contactForm = document.getElementById('contact-form');
      const sendEmailBtn = document.getElementById('send-email-btn');

      function getFormData() {
        const name = document.getElementById('sender-name').value.trim();
        const phone = document.getElementById('sender-phone').value.trim();
        const email = document.getElementById('sender-email').value.trim();
        const message = document.getElementById('sender-message').value.trim();
        return { name, phone, email, message };
      }

      contactForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const { name, phone, email, message } = getFormData();
        const whatsappText = `Assalam-o-Alaikum Islamic Foundation School,%0A%0A*Name:* ${encodeURIComponent(name)}%0A*Phone:* ${encodeURIComponent(phone)}${email ? `%0A*Email:* ${encodeURIComponent(email)}` : ''}%0A*Message:* ${encodeURIComponent(message)}`;
        window.open(`https://wa.me/923009873973?text=${whatsappText}`, '_blank', 'noopener,noreferrer');
      });

      sendEmailBtn.addEventListener('click', () => {
        if (!contactForm.reportValidity()) return;
        const { name, phone, email, message } = getFormData();
        const subject = encodeURIComponent(`School Inquiry from ${name}`);
        const body = encodeURIComponent(`Name: ${name}\nPhone: ${phone}\nEmail: ${email || 'N/A'}\n\nMessage:\n${message}`);
        window.location.href = `mailto:ifs.bharakahu@gmail.com?subject=${subject}&body=${body}`;
      });
    });
