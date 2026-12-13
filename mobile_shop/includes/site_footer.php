<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-section footer-intro">
            <a href="index.php" class="footer-brand">
                <span aria-hidden="true">📱</span>
                <strong>MobileHub</strong>
            </a>
            <p>Find your next phone with confidence. Great devices, clear prices, and a smoother way to shop.</p>
        </div>
        <div class="footer-section">
            <h3>Shop</h3>
            <ul>
                <li><a href="index.php">All mobiles</a></li>
                <li><a href="search.php">Search products</a></li>
                <li><a href="cart.php">Your cart</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Need help?</h3>
            <ul>
                <li><a href="checkout.php">Delivery and checkout</a></li>
                <li><a href="login.php">Your account</a></li>
                <li><a href="register.php">Create an account</a></li>
            </ul>
        </div>
        <div class="footer-section footer-promise">
            <h3>Shop with confidence</h3>
            <p>Secure checkout <span aria-hidden="true">·</span> Trusted devices <span aria-hidden="true">·</span> Helpful support</p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> MobileHub. All rights reserved.</p>
    </div>
</footer>

<?php if (isset($_GET['added']) && $_GET['added'] === '1'): ?>
    <div class="cart-toast" role="status" aria-live="polite">
        <span aria-hidden="true">✓</span> Added to cart
    </div>
<?php endif; ?>

<button class="back-to-top" type="button" aria-label="Back to top">
    <span aria-hidden="true">↑</span>
</button>

<script>
    (function () {
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var navbar = document.querySelector('[data-sticky-nav]');
        var backToTop = document.querySelector('.back-to-top');
        var toast = document.querySelector('.cart-toast');
        var exploreButtons = document.querySelectorAll('[data-scroll-products]');

        function updateScrollControls() {
            var hasScrolled = window.scrollY > 24;
            if (navbar) {
                navbar.classList.toggle('is-scrolled', hasScrolled);
            }
            if (backToTop) {
                backToTop.classList.toggle('is-visible', hasScrolled);
            }
        }

        window.addEventListener('scroll', updateScrollControls, { passive: true });
        updateScrollControls();

        if (backToTop) {
            backToTop.addEventListener('click', function () {
                window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
            });
        }

        exploreButtons.forEach(function (exploreButton) {
            exploreButton.addEventListener('click', function () {
                var products = document.getElementById('products');
                if (products) {
                    products.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth' });
                }
            });
        });

        var homeIntro = document.querySelector('[data-home-intro]');
        if (homeIntro && document.documentElement.classList.contains('show-home-intro')) {
            var homeIntroSkip = homeIntro.querySelector('[data-home-intro-skip]');
            var homeIntroTimer = null;

            function closeHomeIntro() {
                if (!document.documentElement.classList.contains('show-home-intro')) {
                    return;
                }
                if (homeIntroTimer !== null) {
                    window.clearTimeout(homeIntroTimer);
                }
                homeIntro.classList.add('is-leaving');
                homeIntro.setAttribute('aria-hidden', 'true');
                document.documentElement.classList.remove('show-home-intro');
                document.documentElement.classList.add('home-intro-complete');
                window.setTimeout(function () {
                    homeIntro.remove();
                }, 500);
            }

            if (homeIntroSkip) {
                homeIntroSkip.addEventListener('click', closeHomeIntro);
                homeIntroSkip.focus();
            }
            homeIntroTimer = window.setTimeout(closeHomeIntro, 2500);
        }

        document.querySelectorAll('[data-auth-taglines]').forEach(function (rotator) {
            var taglines = Array.prototype.slice.call(rotator.querySelectorAll('span'));
            if (reducedMotion || taglines.length < 2) {
                return;
            }
            var activeTagline = 0;
            window.setInterval(function () {
                taglines[activeTagline].classList.remove('is-active');
                activeTagline = (activeTagline + 1) % taglines.length;
                taglines[activeTagline].classList.add('is-active');
            }, 3200);
        });

        document.querySelectorAll('[data-count-up]').forEach(function (counter) {
            var target = parseFloat(counter.getAttribute('data-count-up'));
            var decimals = parseInt(counter.getAttribute('data-count-decimals'), 10) || 0;
            var suffix = counter.getAttribute('data-count-suffix') || '';
            if (!isFinite(target)) {
                return;
            }

            if (reducedMotion) {
                counter.textContent = target.toFixed(decimals) + suffix;
                return;
            }

            var startTime = null;
            var duration = 1400;
            function updateCounter(timestamp) {
                if (startTime === null) {
                    startTime = timestamp;
                }
                var progress = Math.min((timestamp - startTime) / duration, 1);
                var easedProgress = 1 - Math.pow(1 - progress, 3);
                counter.textContent = (target * easedProgress).toFixed(decimals) + suffix;
                if (progress < 1) {
                    window.requestAnimationFrame(updateCounter);
                }
            }
            window.requestAnimationFrame(updateCounter);
        });

        document.querySelectorAll('[data-toggle-password]').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                var input = document.getElementById(toggle.getAttribute('data-toggle-password'));
                if (!input) {
                    return;
                }
                var showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                toggle.textContent = showPassword ? 'Hide' : 'Show';
                toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                toggle.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
            });
        });

        var passwordInput = document.querySelector('[data-password-strength-input]');
        var passwordStrength = document.querySelector('[data-password-strength]');
        if (passwordInput && passwordStrength) {
            var strengthBar = passwordStrength.querySelector('.auth-strength-track span');
            var strengthLabel = passwordStrength.querySelector('.auth-strength-label');

            passwordInput.addEventListener('input', function () {
                var value = passwordInput.value;
                var score = 0;
                if (value.length >= 8) {
                    score += 1;
                }
                if (/[a-z]/i.test(value) && /[0-9]/.test(value)) {
                    score += 1;
                }
                if (/[a-z]/.test(value) && /[A-Z]/.test(value)) {
                    score += 1;
                }
                if (/[^a-zA-Z0-9]/.test(value)) {
                    score += 1;
                }

                var labels = ['Password strength', 'Weak', 'Fair', 'Good', 'Strong'];
                passwordStrength.setAttribute('data-strength-level', String(score));
                if (strengthBar) {
                    strengthBar.style.width = (score * 25) + '%';
                }
                if (strengthLabel) {
                    strengthLabel.textContent = value === '' ? labels[0] : labels[score];
                }
            });
        }

        var confirmPassword = document.querySelector('[data-confirm-password]');
        var passwordMatch = document.querySelector('[data-password-match]');
        if (confirmPassword && passwordMatch) {
            var registrationPassword = document.getElementById('password');
            var updatePasswordMatch = function () {
                if (confirmPassword.value === '') {
                    passwordMatch.textContent = '';
                    passwordMatch.classList.remove('is-match', 'is-mismatch');
                    return;
                }
                var matches = registrationPassword && confirmPassword.value === registrationPassword.value;
                passwordMatch.textContent = matches ? 'Passwords match' : 'Passwords do not match';
                passwordMatch.classList.toggle('is-match', Boolean(matches));
                passwordMatch.classList.toggle('is-mismatch', !matches);
            };
            confirmPassword.addEventListener('input', updatePasswordMatch);
            if (registrationPassword) {
                registrationPassword.addEventListener('input', updatePasswordMatch);
            }
        }

        document.querySelectorAll('.auth-form').forEach(function (form) {
            form.addEventListener('submit', function () {
                var submitButton = form.querySelector('[data-auth-submit]');
                if (submitButton) {
                    submitButton.classList.add('is-loading');
                    submitButton.setAttribute('aria-busy', 'true');
                }
            });
        });

        var heroSlider = document.querySelector('[data-hero-slider]');
        if (heroSlider) {
            var slides = Array.prototype.slice.call(heroSlider.querySelectorAll('[data-hero-slide]'));
            var slideDots = Array.prototype.slice.call(heroSlider.querySelectorAll('[data-slide-to]'));
            var activeSlide = 0;
            var sliderTimer = null;
            var touchStartX = null;

            function pauseSlider() {
                if (sliderTimer !== null) {
                    window.clearInterval(sliderTimer);
                    sliderTimer = null;
                }
            }

            function showSlide(nextIndex) {
                if (slides.length < 1) {
                    return;
                }
                activeSlide = (nextIndex + slides.length) % slides.length;
                slides.forEach(function (slide, index) {
                    var isActive = index === activeSlide;
                    slide.classList.toggle('is-active', isActive);
                    slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
                });
                slideDots.forEach(function (dot, index) {
                    var isActive = index === activeSlide;
                    dot.classList.toggle('is-active', isActive);
                    dot.setAttribute('aria-current', isActive ? 'true' : 'false');
                });
            }

            function startSlider() {
                pauseSlider();
                if (!reducedMotion
                    && slides.length > 1
                    && !document.hidden
                    && !heroSlider.matches(':hover')
                    && !heroSlider.contains(document.activeElement)) {
                    sliderTimer = window.setInterval(function () {
                        showSlide(activeSlide + 1);
                    }, 4000);
                }
            }

            heroSlider.querySelector('[data-slide-previous]').addEventListener('click', function () {
                showSlide(activeSlide - 1);
            });
            heroSlider.querySelector('[data-slide-next]').addEventListener('click', function () {
                showSlide(activeSlide + 1);
            });
            slideDots.forEach(function (dot) {
                dot.addEventListener('click', function () {
                    showSlide(parseInt(dot.getAttribute('data-slide-to'), 10));
                });
            });
            heroSlider.addEventListener('mouseenter', pauseSlider);
            heroSlider.addEventListener('mouseleave', startSlider);
            heroSlider.addEventListener('focusin', pauseSlider);
            heroSlider.addEventListener('focusout', function (event) {
                if (!heroSlider.contains(event.relatedTarget)) {
                    window.setTimeout(startSlider, 0);
                }
            });
            heroSlider.addEventListener('touchstart', function (event) {
                touchStartX = event.changedTouches[0].clientX;
            }, { passive: true });
            heroSlider.addEventListener('touchend', function (event) {
                if (touchStartX === null) {
                    return;
                }
                var swipeDistance = event.changedTouches[0].clientX - touchStartX;
                if (Math.abs(swipeDistance) > 45) {
                    showSlide(activeSlide + (swipeDistance < 0 ? 1 : -1));
                }
                touchStartX = null;
            }, { passive: true });
            document.addEventListener('visibilitychange', function () {
                if (document.hidden) {
                    pauseSlider();
                } else {
                    startSlider();
                }
            });

            var initialActiveSlide = slides.findIndex(function (slide) {
                return slide.classList.contains('is-active');
            });
            showSlide(initialActiveSlide < 0 ? 0 : initialActiveSlide);
            startSlider();
        }

        var countdown = document.querySelector('[data-deal-countdown]');
        if (countdown) {
            var countdownHours = countdown.querySelector('[data-countdown-hours]');
            var countdownMinutes = countdown.querySelector('[data-countdown-minutes]');
            var countdownSeconds = countdown.querySelector('[data-countdown-seconds]');
            var countdownDeadline = new Date();
            countdownDeadline.setHours(24, 0, 0, 0);

            function formatCountdownPart(value) {
                return value < 10 ? '0' + value : String(value);
            }

            function updateCountdown() {
                var remaining = Math.max(0, countdownDeadline.getTime() - Date.now());
                var totalSeconds = Math.floor(remaining / 1000);
                if (countdownHours) {
                    countdownHours.textContent = formatCountdownPart(Math.floor(totalSeconds / 3600));
                }
                if (countdownMinutes) {
                    countdownMinutes.textContent = formatCountdownPart(Math.floor((totalSeconds % 3600) / 60));
                }
                if (countdownSeconds) {
                    countdownSeconds.textContent = formatCountdownPart(totalSeconds % 60);
                }
                if (remaining === 0) {
                    countdownDeadline.setDate(countdownDeadline.getDate() + 1);
                    countdownDeadline.setHours(24, 0, 0, 0);
                }
            }

            updateCountdown();
            window.setInterval(updateCountdown, 1000);
        }

        var trendingTrack = document.querySelector('[data-trending-track]');
        if (trendingTrack) {
            document.querySelectorAll('[data-trending-scroll]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var direction = parseInt(button.getAttribute('data-trending-scroll'), 10);
                    trendingTrack.scrollBy({
                        left: direction * Math.max(240, trendingTrack.clientWidth * 0.75),
                        behavior: reducedMotion ? 'auto' : 'smooth'
                    });
                });
            });
        }

        if (toast) {
            window.requestAnimationFrame(function () {
                toast.classList.add('is-visible');
            });
            window.setTimeout(function () {
                toast.classList.remove('is-visible');
            }, 3800);
        }

        var revealItems = document.querySelectorAll('[data-scroll-reveal]');
        if (reducedMotion || !('IntersectionObserver' in window)) {
            revealItems.forEach(function (item) {
                item.classList.add('is-revealed');
            });
            return;
        }

        var revealObserver = new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealItems.forEach(function (item) {
            item.classList.add('reveal-on-scroll');
            revealObserver.observe(item);
        });
    }());
</script>
