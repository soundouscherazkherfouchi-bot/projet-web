
document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // 1. COUNTDOWN TIMER
    // =====================================

    const countdown = document.getElementById('countdown');

    if (countdown && countdown.dataset.date) {
        const dateValue = countdown.dataset.date.trim().replace(' ', 'T');
        const targetDate = new Date(dateValue).getTime();

        if (!isNaN(targetDate)) {

            function updateCountdown() {
                const difference = targetDate - Date.now();

                if (difference <= 0) {
                    countdown.innerHTML =
                        '<p class="countdown-ended">The conference has started!</p>';
                    clearInterval(timer);
                    return;
                }

                const values = {
                    days: Math.floor(difference / 86400000),
                    hours: Math.floor((difference / 3600000) % 24),
                    minutes: Math.floor((difference / 60000) % 60),
                    seconds: Math.floor((difference / 1000) % 60)
                };

                Object.keys(values).forEach(function (id) {
                    const element = document.getElementById(id);
                    if (element) {
                        element.textContent =
                            String(values[id]).padStart(2, '0');
                    }
                });
            }

            updateCountdown();
            const timer = setInterval(updateCountdown, 1000);
        }
    }


    // =====================================
    // 2. FAQ ACCORDION
    // =====================================

    document.querySelectorAll('.faq-question').forEach(function (question) {

        question.addEventListener('click', function () {
            const item = question.closest('.faq-item');
            if (!item) return;

            const answer = item.querySelector('.faq-answer');
            if (!answer) return;

            document.querySelectorAll('.faq-item').forEach(function (other) {
                if (other !== item) {
                    other.classList.remove('active');
                    const otherAnswer = other.querySelector('.faq-answer');
                    if (otherAnswer) otherAnswer.style.maxHeight = null;
                }
            });

            item.classList.toggle('active');

            answer.style.maxHeight = item.classList.contains('active')
                ? answer.scrollHeight + 'px'
                : null;
        });

    });


    // =====================================
    // 3. MOBILE NAVIGATION
    // =====================================

    const menuButton = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');

    if (menuButton && navLinks) {

        menuButton.addEventListener('click', function () {
            menuButton.classList.toggle('open');
            navLinks.classList.toggle('show');
        });

        navLinks.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                menuButton.classList.remove('open');
                navLinks.classList.remove('show');
            });
        });
    }


    // =====================================
    // 4. CONTACT FORM VALIDATION
    // =====================================

    const contactForm = document.querySelector('.contact-form form');

    if (contactForm) {
        contactForm.addEventListener('submit', function (event) {

            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const messageInput = document.getElementById('message');

            if (!nameInput || !emailInput || !messageInput) return;

            const name = nameInput.value.trim();
            const email = emailInput.value.trim();
            const message = messageInput.value.trim();

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (name.length < 2) {
                event.preventDefault();
                alert('Please enter a valid name.');
                nameInput.focus();
                return;
            }

            if (!emailPattern.test(email)) {
                event.preventDefault();
                alert('Please enter a valid email address.');
                emailInput.focus();
                return;
            }

            if (message.length < 10) {
                event.preventDefault();
                alert('Your message must contain at least 10 characters.');
                messageInput.focus();
                return;
            }
        });
    }


    // =====================================
    // 5. SMOOTH SCROLL
    // =====================================

    document.querySelectorAll('a[href^="#"]').forEach(function (link) {

        link.addEventListener('click', function (event) {
            const targetId = link.getAttribute('href');

            if (!targetId || targetId === '#') return;

            const target = document.querySelector(targetId);

            if (target) {
                event.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });


    // =====================================
    // 6. NAVBAR SCROLL EFFECT
    // =====================================

    const navbar = document.querySelector('.navbar');

    function updateNavbar() {
        if (navbar) {
            navbar.classList.toggle('scrolled', window.scrollY > 50);
        }
    }

    updateNavbar();
    window.addEventListener('scroll', updateNavbar);


    // =====================================
    // 7. GALLERY LIGHTBOX
    // =====================================

    document.querySelectorAll('.gallery-item img').forEach(function (img) {

        img.addEventListener('click', function () {

            const overlay = document.createElement('div');
            overlay.className = 'image-lightbox';

            const enlargedImage = document.createElement('img');
            enlargedImage.src = img.src;
            enlargedImage.alt = img.alt;

            overlay.appendChild(enlargedImage);
            document.body.appendChild(overlay);

            overlay.addEventListener('click', function () {
                overlay.remove();
            });

            document.addEventListener('keydown', function closeLightbox(event) {
                if (event.key === 'Escape') {
                    overlay.remove();
                    document.removeEventListener('keydown', closeLightbox);
                }
            });
        });
    });


    // =====================================
    // 8. ROBOTS ANIMATION
    // =====================================

    function createRobot(robotClass) {
        const robot = document.createElement('div');

        robot.className = 'tech-robot ' + robotClass;

        robot.innerHTML = `
            <div class="robot-antenna"></div>
            <div class="robot-head">
                <span class="robot-eye"></span>
                <span class="robot-eye"></span>
            </div>
            <div class="robot-arm left"></div>
            <div class="robot-arm right"></div>
            <div class="robot-body"></div>
            <div class="robot-shadow"></div>
        `;

        document.body.appendChild(robot);
    }

    createRobot('robot-one');
    createRobot('robot-two');


    // =====================================
    // 9. PAGE ENTRANCE ANIMATION
    // =====================================

    const entranceElements = document.querySelectorAll(
        '.hero-content, .section-heading, .program-header, ' +
        '.venue-card, .contact-info, .contact-form'
    );

    entranceElements.forEach(function (element, index) {
        element.classList.add('sky-enter');
        element.style.animationDelay = (index * 0.12) + 's';
    });


    // =====================================
    // 10. CARDS ANIMATION ON SCROLL
    // =====================================

    const cards = document.querySelectorAll(
        '.info-card, .team-card, .speaker-card, ' +
        '.program-card, .gallery-card, .faq-item'
    );

    if ('IntersectionObserver' in window) {

        const observer = new IntersectionObserver(function (entries) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {
                    const card = entry.target;
                    const index = Array.from(cards).indexOf(card);

                    card.classList.add('stagger-enter');
                    card.style.animationDelay = (index % 4 * 0.13) + 's';

                    observer.unobserve(card);
                }
            });

        }, { threshold: 0.12 });

        cards.forEach(function (card) {
            observer.observe(card);
        });

    } else {
        cards.forEach(function (card) {
            card.classList.add('stagger-enter');
        });
    }

});


