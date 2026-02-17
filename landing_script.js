/**
 * VANTA V2 - Enhanced Landing Page Script
 * Awwwards-Style Transition Effects & Animations
 * Author: MiniMax Agent
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    // ================================================
    // CUSTOM CURSOR
    // ================================================
    const cursorDot = document.querySelector('.cursor-dot');
    const cursorOutline = document.querySelector('.cursor-outline');

    let mouseX = 0;
    let mouseY = 0;
    let outlineX = 0;
    let outlineY = 0;

    // Smooth cursor animation
    function animateCursor() {
        const dx = mouseX - outlineX;
        const dy = mouseY - outlineY;

        outlineX += dx * 0.15;
        outlineY += dy * 0.15;

        if (cursorDot && cursorOutline) {
            cursorDot.style.left = `${mouseX}px`;
            cursorDot.style.top = `${mouseY}px`;
            cursorOutline.style.left = `${outlineX}px`;
            cursorOutline.style.top = `${outlineY}px`;
        }

        requestAnimationFrame(animateCursor);
    }

    // Track mouse position
    document.addEventListener('mousemove', (e) => {
        mouseX = e.clientX;
        mouseY = e.clientY;
    });

    // Start cursor animation
    animateCursor();

    // Cursor hover effects
    const hoverElements = document.querySelectorAll('a, button, [data-magnetic]');

    hoverElements.forEach(el => {
        el.addEventListener('mouseenter', () => {
            if (cursorDot && cursorOutline) {
                cursorDot.classList.add('hover');
                cursorOutline.classList.add('hover');
            }
        });

        el.addEventListener('mouseleave', () => {
            if (cursorDot && cursorOutline) {
                cursorDot.classList.remove('hover');
                cursorOutline.classList.remove('hover');
            }
        });
    });

    // ================================================
    // MAGNETIC BUTTON EFFECT
    // ================================================
    const magneticElements = document.querySelectorAll('.magnetic');

    magneticElements.forEach(element => {
        element.addEventListener('mousemove', (e) => {
            const rect = element.getBoundingClientRect();
            const x = e.clientX - rect.left - rect.width / 2;
            const y = e.clientY - rect.top - rect.height / 2;

            // Apply magnetic effect
            element.style.transform = `translate(${x * 0.2}px, ${y * 0.2}px)`;
        });

        element.addEventListener('mouseleave', () => {
            element.style.transform = '';
        });
    });

    // ================================================
    // SCROLL PROGRESS INDICATOR
    // ================================================
    const scrollProgress = document.querySelector('[data-scroll-progress]');

    function updateScrollProgress() {
        const scrollTop = window.pageYOffset;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const scrollPercent = (scrollTop / docHeight) * 100;

        if (scrollProgress) {
            scrollProgress.style.width = `${scrollPercent}%`;
        }
    }

    window.addEventListener('scroll', updateScrollProgress, { passive: true });
    updateScrollProgress();

    // ================================================
    // NAVIGATION SCROLL EFFECT
    // ================================================
    const nav = document.querySelector('.nav');

    function updateNav() {
        if (window.scrollY > 50) {
            nav.classList.add('scrolled');
        } else {
            nav.classList.remove('scrolled');
        }
    }

    window.addEventListener('scroll', updateNav, { passive: true });
    updateNav();

    // ================================================
    // PARALLAX EFFECT
    // ================================================
    const parallaxElements = document.querySelectorAll('[data-parallax]');

    function handleParallax() {
        const scrolled = window.pageYOffset;

        parallaxElements.forEach(el => {
            const speed = parseFloat(el.dataset.parallax) || 0.5;
            const rect = el.parentElement.getBoundingClientRect();
            const isVisible = rect.top < window.innerHeight && rect.bottom > 0;

            if (isVisible) {
                const yPos = (scrolled - rect.top) * speed * 0.1;
                el.style.transform = `translate3d(0, ${yPos}px, 0)`;
            }
        });
    }

    window.addEventListener('scroll', handleParallax, { passive: true });

    // ================================================
    // SCROLL-REVEAL ANIMATIONS
    // ================================================
    const revealElements = document.querySelectorAll('[data-reveal], [data-reveal-section]');
    const animatedElements = document.querySelectorAll('[data-animate]');

    // Create observer for reveal animations
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const delay = entry.target.dataset.delay || 0;
                setTimeout(() => {
                    entry.target.classList.add('revealed');
                }, delay);
                revealObserver.unobserve(entry.target);
            }
        });
    }, {
        root: null,
        rootMargin: '0px',
        threshold: 0.1
    });

    revealElements.forEach(el => revealObserver.observe(el));

    // Observer for staggered animations
    const staggerObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry, index) => {
            if (entry.isIntersecting) {
                const delay = index * 80;
                setTimeout(() => {
                    entry.target.classList.add('animate-in');
                }, delay);
                staggerObserver.unobserve(entry.target);
            }
        });
    }, {
        root: null,
        rootMargin: '0px',
        threshold: 0.1
    });

    animatedElements.forEach(el => staggerObserver.observe(el));

    // ================================================
    // SMOOTH SCROLL FOR ANCHOR LINKS
    // ================================================
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));

            if (target) {
                const headerOffset = 80;
                const elementPosition = target.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }
        });
    });

    // ================================================
    // FAQ ACCORDION
    // ================================================
    const faqItems = document.querySelectorAll('.faq-item');

    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');

        question.addEventListener('click', () => {
            // Close other open items
            faqItems.forEach(otherItem => {
                if (otherItem !== item && otherItem.hasAttribute('open')) {
                    otherItem.removeAttribute('open');
                }
            });
        });
    });

    // ================================================
    // MOBILE NAVIGATION TOGGLE
    // ================================================
    const navToggle = document.querySelector('.nav-toggle');
    const navMenu = document.querySelector('.nav-menu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            const isExpanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', !isExpanded);
            navMenu.classList.toggle('active');
            document.body.style.overflow = isExpanded ? '' : 'hidden';
        });

        // Close menu when clicking a link
        navMenu.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                navToggle.setAttribute('aria-expanded', 'false');
                navMenu.classList.remove('active');
                document.body.style.overflow = '';
            });
        });
    }

    // ================================================
    // CARD TILT EFFECT
    // ================================================
    const tiltCards = document.querySelectorAll('[data-tilt]');

    tiltCards.forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            const centerX = rect.width / 2;
            const centerY = rect.height / 2;

            const rotateX = (y - centerY) / 20;
            const rotateY = (centerX - x) / 20;

            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-4px)`;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });

    // ================================================
    // WORD REVEAL ANIMATION
    // ================================================
    const wordWrappers = document.querySelectorAll('.word-wrapper');

    const wordObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const words = entry.target.querySelectorAll('.word');
                words.forEach((word, index) => {
                    word.style.animationDelay = `${index * 0.1}s`;
                    word.style.animationName = 'wordReveal';
                });
                wordObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    wordWrappers.forEach(wrapper => wordObserver.observe(wrapper));

    // ================================================
    // CHARACTER REVEAL ANIMATION
    // ================================================
    const charReveals = document.querySelectorAll('[data-char-reveal]');

    const charObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const chars = entry.target.querySelectorAll('.title-char');
                chars.forEach((char, index) => {
                    char.style.animationDelay = `${index * 0.05}s`;
                    char.style.animationName = 'charReveal';
                });
                charObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    charReveals.forEach(el => charObserver.observe(el));

    // ================================================
    // ICON REVEAL ANIMATION
    // ================================================
    const iconReveals = document.querySelectorAll('[data-icon-reveal]');

    const iconObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationName = 'iconReveal';
                entry.target.style.animationDuration = '0.6s';
                entry.target.style.animationTimingFunction = 'cubic-bezier(0.2, 0.8, 0.2, 1)';
                entry.target.style.animationFillMode = 'forwards';
                iconObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });

    iconReveals.forEach(el => iconObserver.observe(el));

    // ================================================
    // HERO TITLE STAGGER
    // ================================================
    const heroTitle = document.querySelector('[data-hero-title]');

    if (heroTitle) {
        const chars = heroTitle.querySelectorAll('.title-char');
        const titleObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    chars.forEach((char, index) => {
                        char.style.animationDelay = `${index * 0.08}s`;
                    });
                    titleObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        titleObserver.observe(heroTitle);
    }

    // ================================================
    // STAGGER CONTAINER ANIMATION
    // ================================================
    const staggerContainers = document.querySelectorAll('[data-stagger]');

    staggerContainers.forEach(container => {
        const children = container.children;
        Array.from(children).forEach((child, index) => {
            child.style.animationDelay = `${index * 0.1 + (parseInt(container.dataset.delay) || 0)}ms`;
        });
    });

    // ================================================
    // SCROLL INDICATOR ANIMATION
    // ================================================
    const scrollIndicator = document.querySelector('[data-scroll-indicator]');

    if (scrollIndicator) {
        const scrollObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) {
                    scrollIndicator.style.opacity = '0';
                    scrollIndicator.style.transform = 'translateX(-50%) translateY(20px)';
                } else {
                    scrollIndicator.style.opacity = '1';
                    scrollIndicator.style.transform = 'translateX(-50%) translateY(0)';
                }
            });
        }, { threshold: 0 });

        scrollObserver.observe(document.querySelector('.capabilities'));
    }

    // ================================================
    // PERFORMANCE MODE TOGGLE
    // ================================================
    // Check for performance mode in localStorage
    const perfMode = localStorage.getItem('perfMode') === 'true';

    if (perfMode) {
        document.body.classList.add('perf-mode');
    }

    // Listen for performance mode toggle
    document.addEventListener('keydown', (e) => {
        if (e.key === 'p' && e.shiftKey && e.ctrlKey) {
            document.body.classList.toggle('perf-mode');
            const isPerf = document.body.classList.contains('perf-mode');
            localStorage.setItem('perfMode', isPerf);
        }
    });

    // ================================================
    // REDUCED MOTION SUPPORT
    // ================================================
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReducedMotion) {
        document.documentElement.style.setProperty('--transition-instant', '0ms');
        document.documentElement.style.setProperty('--transition-fast', '0ms');
        document.documentElement.style.setProperty('--transition-base', '0ms');
        document.documentElement.style.setProperty('--transition-smooth', '0ms');
        document.documentElement.style.setProperty('--transition-slow', '0ms');
        document.documentElement.style.setProperty('--transition-bounce', '0ms');
        document.documentElement.style.setProperty('--transition-elastic', '0ms');

        // Disable cursor on reduced motion
        if (cursorDot && cursorOutline) {
            cursorDot.style.display = 'none';
            cursorOutline.style.display = 'none';
        }

        document.documentElement.style.cursor = 'auto';
        document.body.style.cursor = 'auto';
    }

    // ================================================
    // TEXT HOVER EFFECT
    // ================================================
    const hoverTextElements = document.querySelectorAll('[data-hover-text]');

    hoverTextElements.forEach(el => {
        const originalText = el.textContent;
        el.dataset.hoverText = originalText;

        el.addEventListener('mouseenter', () => {
            // Text is handled by CSS, this is for JS effects if needed
        });
    });

    // ================================================
    // FOOTER REVEAL ANIMATION
    // ================================================
    const footerContent = document.querySelector('.footer-content');
    const footerBottom = document.querySelector('.footer-bottom');

    if (footerContent && footerBottom) {
        const footerObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    footerContent.classList.add('revealed');
                    setTimeout(() => {
                        footerBottom.classList.add('animate-in');
                    }, 200);
                    footerObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        footerObserver.observe(footerContent);
    }

    // ================================================
    // HERO CENTER ANIMATION SEQUENCE
    // ================================================
    const heroCenter = document.querySelector('.hero-center');
    const mainContent = document.querySelector('.main-content');

    function runHeroAnimationSequence() {
        // Wait for logo animation to complete (2.5s), then fade out hero-center
        setTimeout(() => {
            if (heroCenter) {
                heroCenter.classList.add('hidden');
            }

            // After hero-center fades out, reveal main content
            setTimeout(() => {
                if (mainContent) {
                    mainContent.classList.add('visible');
                }

                // Hide hero-center completely after transition
                setTimeout(() => {
                    if (heroCenter) {
                        heroCenter.style.display = 'none';
                    }
                }, 800);
            }, 800);
        }, 2500); // Wait for logo entrance animation to complete
    }

    // Start hero animation sequence on page load
    runHeroAnimationSequence();

    // ================================================
    // SCROLL-LINKED STORYTELLING - ENHANCED
    // ================================================
    const scrollySection = document.querySelector('.scrollytelling');
    const narrativeBlocks = document.querySelectorAll('.narrative-block');
    const storyVisuals = document.querySelectorAll('.story-visual');
    const scenes = ['conversation', 'code', 'reasoning', 'documents'];

    // Elements to animate within each scene
    const chatBubbles = document.querySelectorAll('.chat-bubble');
    const codeLines = document.querySelectorAll('.code-line');
    const graphNodes = document.querySelectorAll('.graph-node');
    const graphLines = document.querySelectorAll('.graph-line');
    const graphPulses = document.querySelectorAll('.graph-pulse');
    const docLines = document.querySelectorAll('.doc-line');
    const docStamp = document.querySelector('.doc-stamp');

    // Track scene state
    let currentSceneIndex = -1;
    let hasEnteredSection = false;

    function initScrollytelling() {
        if (!scrollySection) return;

        // Check for reduced motion preference
        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (prefersReducedMotion) {
            initReducedMotionMode();
            return;
        }

        const sectionHeight = scrollySection.offsetHeight;
        const viewportHeight = window.innerHeight;
        const scrollableDistance = sectionHeight - viewportHeight;

        function updateScrollytelling() {
            const rect = scrollySection.getBoundingClientRect();
            const sectionTop = rect.top;

            // Check if section is in viewport
            const isInViewport = rect.top < viewportHeight && rect.bottom > 0;
            if (!isInViewport) return;

            // Calculate progress: 0 = just entered, 1 = reached end
            let scrollProgress;
            if (sectionTop >= 0) {
                scrollProgress = 0;
            } else if (sectionTop <= -scrollableDistance) {
                scrollProgress = 1;
            } else {
                scrollProgress = -sectionTop / scrollableDistance;
            }

            // Clamp progress
            scrollProgress = Math.max(0, Math.min(1, scrollProgress));

            // Determine scene index (0-3) - each scene gets 25% of scroll range
            let sceneIndex = Math.floor(scrollProgress * 4);
            sceneIndex = Math.max(0, Math.min(3, sceneIndex));

            // Update active scene if changed
            if (sceneIndex !== currentSceneIndex) {
                currentSceneIndex = sceneIndex;
                activateScene(scenes[currentSceneIndex]);
            }

            // Calculate progress within current scene
            const sceneProgress = (scrollProgress * 4) - currentSceneIndex;
            animateSceneElements(scenes[currentSceneIndex], sceneProgress);
        }

        // Use IntersectionObserver to detect when section enters viewport
        const sectionObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !hasEnteredSection) {
                    hasEnteredSection = true;
                    if (currentSceneIndex === -1) {
                        currentSceneIndex = 0;
                        activateScene(scenes[0]);
                    }
                }
            });
        }, {
            threshold: 0,
            rootMargin: '-10% 0px -10% 0px'
        });

        sectionObserver.observe(scrollySection);

        // Scroll handler with RAF
        let ticking = false;
        window.addEventListener('scroll', () => {
            if (!ticking) {
                requestAnimationFrame(() => {
                    updateScrollytelling();
                    ticking = false;
                });
                ticking = true;
            }
        }, { passive: true });

        // Initial activation of first scene
        activateScene(scenes[0]);
        currentSceneIndex = 0;
    }

    function activateScene(sceneName) {
        // Deactivate all narratives and visuals with explicit styles
        narrativeBlocks.forEach(block => {
            block.classList.remove('active');
            block.style.opacity = '0';
            block.style.visibility = 'hidden';
        });

        storyVisuals.forEach(visual => {
            visual.classList.remove('active');
            visual.style.opacity = '0';
            visual.style.visibility = 'hidden';
        });

        // Activate current scene's narrative
        const currentNarrative = document.querySelector(`.narrative-block[data-scene="${sceneName}"]`);
        if (currentNarrative) {
            requestAnimationFrame(() => {
                currentNarrative.classList.add('active');
                currentNarrative.style.opacity = '1';
                currentNarrative.style.visibility = 'visible';
            });
        }

        // Activate current scene's visual
        const currentVisual = document.querySelector(`.story-visual[data-scene="${sceneName}"]`);
        if (currentVisual) {
            requestAnimationFrame(() => {
                currentVisual.classList.add('active');
                currentVisual.style.opacity = '1';
                currentVisual.style.visibility = 'visible';
                triggerSceneAnimations(sceneName);
            });
        }
    }

    function triggerSceneAnimations(sceneName) {
        // Reset all animations first
        chatBubbles.forEach(bubble => bubble.classList.remove('active'));
        codeLines.forEach(line => line.classList.remove('active'));
        graphNodes.forEach(node => node.classList.remove('active'));
        graphLines.forEach(line => line.classList.remove('active'));
        graphPulses.forEach(pulse => pulse.classList.remove('active'));
        docLines.forEach(line => line.classList.remove('active'));
        if (docStamp) docStamp.classList.remove('active');

        // Trigger animations for current scene
        switch (sceneName) {
            case 'conversation':
                chatBubbles.forEach((bubble, index) => {
                    setTimeout(() => {
                        bubble.classList.add('active');
                    }, 100 + index * 150);
                });
                break;

            case 'code':
                codeLines.forEach((line, index) => {
                    setTimeout(() => {
                        line.classList.add('active');
                    }, 100 + index * 100);
                });
                break;

            case 'reasoning':
                graphLines.forEach((line, index) => {
                    setTimeout(() => {
                        line.classList.add('active');
                    }, 100 + index * 150);
                });
                graphNodes.forEach((node, index) => {
                    setTimeout(() => {
                        node.classList.add('active');
                    }, 300 + index * 150);
                });
                graphPulses.forEach((pulse, index) => {
                    setTimeout(() => {
                        pulse.classList.add('active');
                    }, 600 + index * 300);
                });
                break;

            case 'documents':
                docLines.forEach((line, index) => {
                    setTimeout(() => {
                        line.classList.add('active');
                    }, 100 + index * 150);
                });
                if (docStamp) {
                    setTimeout(() => {
                        docStamp.classList.add('active');
                    }, 600);
                }
                break;
        }
    }

    function animateSceneElements(sceneName, progress) {
        switch (sceneName) {
            case 'conversation':
                const conversationVisual = document.querySelector('.story-conversation');
                if (conversationVisual && conversationVisual.classList.contains('active')) {
                    const bubbles = conversationVisual.querySelectorAll('.chat-bubble.active');
                    bubbles.forEach((bubble, i) => {
                        const offset = Math.sin((Date.now() / 1000) + i) * 2;
                        bubble.style.transform = `translateY(${offset}px)`;
                    });
                }
                break;
        }
    }

    function initReducedMotionMode() {
        // Show all scenes without scroll animation
        narrativeBlocks.forEach((block) => {
            block.classList.add('active');
            block.style.opacity = '1';
            block.style.visibility = 'visible';
            block.style.position = 'relative';
            block.style.transform = 'none';
            block.style.marginBottom = '2rem';
        });

        storyVisuals.forEach((visual) => {
            visual.classList.add('active');
            visual.style.opacity = '1';
            visual.style.visibility = 'visible';
            visual.style.position = 'relative';
        });
    }

    // Initialize scrollytelling
    setTimeout(initScrollytelling, 100);

    // ================================================
    // LOADING COMPLETE
    // ================================================
    window.addEventListener('load', () => {
        document.body.classList.add('loaded');

        // Trigger hero animations
        const heroContent = document.querySelector('.hero-content');
        if (heroContent) {
            heroContent.classList.add('loaded');
        }
    });

    // ================================================
    // HERO CODE BLOCK - 3D TILT + PROXIMITY PARALLAX
    // The dramatic spike interaction
    // ================================================
    const heroCodeBlock = document.querySelector('[data-hero-tilt]');
    const heroCodeTerminal = heroCodeBlock ? heroCodeBlock.querySelector('.code-block-terminal') : null;
    const heroCodeHeadline = document.querySelector('.hero-code-headline');
    const heroCodeWhispers = document.querySelectorAll('.hero-code-whisper');
    const heroCodeLines = document.querySelectorAll('.hero-code-line');
    const heroCodeSection = document.querySelector('.hero-code-section');

    if (heroCodeBlock && heroCodeTerminal) {
        // 3D Perspective Tilt based on cursor position
        const tiltConfig = {
            maxRotateX: 8,   // degrees
            maxRotateY: 12,  // degrees
            perspective: 1200,
            scale: 1.02,
            transitionSpeed: '0.15s'
        };

        heroCodeBlock.addEventListener('mousemove', (e) => {
            const rect = heroCodeBlock.getBoundingClientRect();
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;
            const mouseX = e.clientX;
            const mouseY = e.clientY;

            // Normalize to -1 to 1
            const normalX = (mouseX - centerX) / (rect.width / 2);
            const normalY = (mouseY - centerY) / (rect.height / 2);

            // Clamp
            const clampedX = Math.max(-1, Math.min(1, normalX));
            const clampedY = Math.max(-1, Math.min(1, normalY));

            const rotateY = clampedX * tiltConfig.maxRotateY;
            const rotateX = -clampedY * tiltConfig.maxRotateX;

            heroCodeTerminal.style.transform = `rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale(${tiltConfig.scale})`;

            // Move glow to follow cursor
            const glowEl = heroCodeBlock.querySelector('.code-block-glow');
            if (glowEl) {
                const glowX = ((mouseX - rect.left) / rect.width) * 100;
                const glowY = ((mouseY - rect.top) / rect.height) * 100;
                glowEl.style.background = `radial-gradient(circle at ${glowX}% ${glowY}%, rgba(212, 165, 116, 0.3) 0%, rgba(212, 165, 116, 0.05) 40%, transparent 70%)`;
            }
        });

        heroCodeBlock.addEventListener('mouseleave', () => {
            heroCodeTerminal.style.transform = 'rotateX(0deg) rotateY(0deg) scale(1)';
            heroCodeBlock.classList.remove('active');
        });

        heroCodeBlock.addEventListener('mouseenter', () => {
            heroCodeBlock.classList.add('active');
        });

        // Micro drift: barely-visible sin-based float
        // Turns the code block from UI into artifact
        let driftFrame;
        function microDrift() {
            const t = Date.now() / 1000;
            const driftY = Math.sin(t * 0.6) * 4;
            const driftRotX = Math.sin(t * 0.4) * 0.4;
            const driftRotY = Math.cos(t * 0.3) * 0.2;

            // Only apply drift when NOT being hovered (tilt takes over on hover)
            if (!heroCodeBlock.classList.contains('active')) {
                heroCodeTerminal.style.transform = `translateY(${driftY}px) rotateX(${driftRotX}deg) rotateY(${driftRotY}deg)`;
            }
            driftFrame = requestAnimationFrame(microDrift);
        }
        microDrift();

        // Proximity-based parallax: code block shifts slightly based on scroll
        if (heroCodeSection) {
            window.addEventListener('scroll', () => {
                const rect = heroCodeSection.getBoundingClientRect();
                const viewH = window.innerHeight;
                if (rect.top < viewH && rect.bottom > 0) {
                    const progress = 1 - (rect.top / viewH);
                    const clampedProgress = Math.max(0, Math.min(1, progress));
                    const parallaxY = (clampedProgress - 0.5) * -30; // subtle shift
                    heroCodeBlock.style.transform = `translateY(${parallaxY}px)`;
                }
            }, { passive: true });
        }
    }

    // Hero code section reveal observer
    if (heroCodeSection) {
        const heroCodeObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    // Reveal headline
                    if (heroCodeHeadline) {
                        heroCodeHeadline.classList.add('revealed');
                    }

                    // Reveal whispers
                    heroCodeWhispers.forEach(w => w.classList.add('revealed'));

                    // Staggered code line reveal
                    heroCodeLines.forEach((line, index) => {
                        setTimeout(() => {
                            line.classList.add('active');
                        }, 600 + index * 120);
                    });

                    heroCodeObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.3 });

        heroCodeObserver.observe(heroCodeSection);
    }

    // ================================================
    // SCROLL NARRATIVE PACING
    // Fog density, speed, color temperature per phase
    // ================================================
    function initNarrativePacing() {
        const phases = [
            { name: 'mystery', fogDensity: 0.8, speed: 1.0, zoom: 0.8, highlight: 0xb08050, midtone: 0x151515 },
            { name: 'reveal', fogDensity: 0.5, speed: 1.8, zoom: 1.0, highlight: 0xc49060, midtone: 0x1a1a1a },
            { name: 'dominance', fogDensity: 0.3, speed: 3.0, zoom: 1.4, highlight: 0xd4a574, midtone: 0x202020 },
            { name: 'calm', fogDensity: 0.15, speed: 0.6, zoom: 1.6, highlight: 0xa08060, midtone: 0x181818 }
        ];

        const phaseSections = document.querySelectorAll('[data-scroll-phase]');
        let currentPhase = 'mystery';
        let targetPhase = phases[0];
        let lerpFactor = 0;

        const phaseObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const phaseName = entry.target.dataset.scrollPhase;
                    if (phaseName !== currentPhase) {
                        currentPhase = phaseName;
                        targetPhase = phases.find(p => p.name === phaseName) || phases[0];
                        lerpFactor = 0;
                    }
                }
            });
        }, { threshold: 0.3 });

        phaseSections.forEach(s => phaseObserver.observe(s));

        // Smooth interpolation loop for Vanta fog parameters
        function lerpPacing() {
            if (!vantaEffect || !targetPhase) {
                requestAnimationFrame(lerpPacing);
                return;
            }

            lerpFactor = Math.min(1, lerpFactor + 0.02);

            // Smoothly transition fog parameters
            const currentSpeed = vantaEffect.options.speed || 1;
            const currentZoom = vantaEffect.options.zoom || 1;

            vantaEffect.options.speed += (targetPhase.speed - currentSpeed) * 0.03;
            vantaEffect.options.zoom += (targetPhase.zoom - currentZoom) * 0.03;

            // Update blur factor based on fog density
            vantaEffect.options.blurFactor = 0.3 + (targetPhase.fogDensity * 0.5);

            requestAnimationFrame(lerpPacing);
        }

        // Start after Vanta initializes
        setTimeout(lerpPacing, 500);
    }

    initNarrativePacing();

    // ================================================
    // VANTA BACKGROUND INITIALIZATION & ADVANCED EFFECTS
    // ================================================
    let vantaEffect = null;

    // Effect Configuration
    const vantaConfig = {
        baseSpeed: 1.5,
        maxSpeed: 4.0,
        baseZoom: 1.0,
        maxZoom: 1.8,
        color: 0xd4a574 // Gold
    };



    function initVanta() {
        const vantaBg = document.getElementById('vanta-bg');

        if (vantaBg && window.VANTA) {
            try {
                vantaEffect = window.VANTA.FOG({
                    el: vantaBg,
                    mouseControls: true,
                    touchControls: true,
                    gyroControls: false,
                    minHeight: 200,
                    minWidth: 200,
                    highlightColor: vantaConfig.color,
                    midtoneColor: 0x202020,
                    lowlightColor: 0x0a0a0a,
                    baseColor: 0x0a0a0a,
                    blurFactor: 0.6,
                    speed: vantaConfig.baseSpeed,
                    zoom: vantaConfig.baseZoom
                });

                initAdvancedEffects();

            } catch (e) {
                console.warn('Vanta effect initialization failed:', e);
            }
        }
    }

    function initAdvancedEffects() {
        if (!vantaEffect) return;

        let currentScroll = 0;
        let targetSpeed = vantaConfig.baseSpeed;
        let mouseDisturbance = 0;

        // 1. SCROLL-BASED DENSITY & COLOR SHIFT
        window.addEventListener('scroll', () => {
            const scrolled = window.scrollY;
            const viewHeight = window.innerHeight;
            const docHeight = document.body.scrollHeight - viewHeight;
            const scrollPct = Math.min(scrolled / docHeight, 1);

            // Interaction zones
            // 0 - 0.2: Intro
            // 0.2+: Main UI

            // Density (Zoom) - now handled by narrative pacing system
            // vantaEffect.options.zoom = vantaConfig.baseZoom + (scrollPct * 0.8);

            currentScroll = scrolled;
        }, { passive: true });

        // 2. CURSOR DISTURBANCE logic
        // We'll hook into the EXISTING animateCursor loop if possible, or start our own
        // Since animateCursor is local, we'll start a small loop here for Vanta updates

        function updateVantaFrame() {
            if (!vantaEffect) return;

            // Decay disturbance
            mouseDisturbance *= 0.95;
            if (mouseDisturbance < 0.01) mouseDisturbance = 0;

            // Apply disturbance to speed
            // Base speed + mouse chaos + scroll velocity could be added here
            const currentSpeed = vantaConfig.baseSpeed + mouseDisturbance;
            vantaEffect.options.speed = currentSpeed;

            requestAnimationFrame(updateVantaFrame);
        }
        updateVantaFrame();

        document.addEventListener('mousemove', (e) => {
            // Add disturbance based on movement
            // Simple: just kick it up a bit on every move
            if (mouseDisturbance < 2.0) {
                mouseDisturbance += 0.1;
            }
        });

        // 3. SECTION TRANSITION "SWELL"
        const sections = document.querySelectorAll('section');
        const sectionObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    // SWELL EFFECT: Temporary boost to speed/zoom
                    mouseDisturbance += 1.5; // Kick the speed
                }
            });
        }, { threshold: 0.2 });

        sections.forEach(s => sectionObserver.observe(s));
    }

    // Initialize Vanta after a short delay to ensure DOM is ready
    setTimeout(initVanta, 100);

    // Initialize second Vanta fog for hero code section
    let heroCodeVantaEffect = null;

    function initHeroCodeVanta() {
        const heroCodeBg = document.getElementById('hero-code-vanta-bg');

        if (heroCodeBg && window.VANTA) {
            try {
                heroCodeVantaEffect = window.VANTA.FOG({
                    el: heroCodeBg,
                    mouseControls: true,
                    touchControls: true,
                    gyroControls: false,
                    minHeight: 200,
                    minWidth: 200,
                    highlightColor: 0xd4a574,
                    midtoneColor: 0x1a1a1a,
                    lowlightColor: 0x0a0a0a,
                    baseColor: 0x0a0a0a,
                    blurFactor: 0.4,
                    speed: 2.5,
                    zoom: 1.2
                });
            } catch (e) {
                console.warn('Hero code Vanta effect initialization failed:', e);
            }
        }
    }

    setTimeout(initHeroCodeVanta, 200);

    // Cleanup on page unload
    window.addEventListener('beforeunload', () => {
        if (vantaEffect) {
            vantaEffect.destroy();
        }
        if (heroCodeVantaEffect) {
            heroCodeVantaEffect.destroy();
        }
    });

    // ================================================
    // UTILITY FUNCTIONS
    // ================================================

    // Debounce function for performance
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Throttle function for scroll events
    function throttle(func, limit) {
        let inThrottle;
        return function (...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

}); // End DOMContentLoaded
