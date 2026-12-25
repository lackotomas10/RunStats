"use strict";

(() => {
    const slides = Array.from(document.querySelectorAll(".WrappedSlideDiv"));
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    const runningAnimations = new WeakMap();

    function toggleTarget(button) {
        const target = document.getElementById(button.dataset.toggleTarget);
        if (!target) {
            return;
        }

        const show = target.hidden;
        const currentAnimation = runningAnimations.get(target);
        if (currentAnimation) {
            currentAnimation.cancel();
        }

        target.hidden = false;
        button.setAttribute("aria-expanded", String(show));
        document.querySelectorAll("[data-toggle-target]").forEach((control) => {
            if (control.dataset.toggleTarget === target.id) {
                control.setAttribute("aria-expanded", String(show));
            }
        });

        if (reducedMotion) {
            target.hidden = !show;
            return;
        }

        const animation = target.animate(
            show
                ? [
                    { opacity: 0, transform: "translateY(12px)" },
                    { opacity: 1, transform: "translateY(0)" }
                ]
                : [
                    { opacity: 1, transform: "translateY(0)" },
                    { opacity: 0, transform: "translateY(12px)" }
                ],
            { duration: 220, easing: "ease-out" }
        );
        runningAnimations.set(target, animation);
        animation.finished.then(
            () => {
                if (runningAnimations.get(target) === animation) {
                    target.hidden = !show;
                    runningAnimations.delete(target);
                }
            },
            () => {}
        );
    }

    document.addEventListener("click", (event) => {
        const button = event.target instanceof Element ? event.target.closest("button") : null;
        if (!button) {
            return;
        }

        if (button.dataset.toggleTarget) {
            toggleTarget(button);
        } else if (button.dataset.checkStreak !== undefined) {
            const input = document.getElementById("TipRada");
            const result = document.getElementById("VysledekTipu");
            const guess = Number(input.value);
            result.hidden = false;
            if (input.value === "" || !Number.isInteger(guess) || guess < 0) {
                result.textContent = "Zadejte nezáporný počet týdnů.";
            } else if (guess === Number(button.dataset.checkStreak)) {
                result.textContent = "Přesně tak! Vaše nejdelší řada byla " + guess + " týdnů.";
            } else {
                result.textContent = "Bylo to " + button.dataset.checkStreak + " týdnů.";
            }
        }
    });

    if (!reducedMotion && "IntersectionObserver" in window) {
        const animatedSlides = new WeakSet();
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && !animatedSlides.has(entry.target)) {
                    animatedSlides.add(entry.target);
                    entry.target.animate(
                        [
                            { opacity: 0.45, transform: "translateY(18px)" },
                            { opacity: 1, transform: "translateY(0)" }
                        ],
                        { duration: 420, easing: "ease-out" }
                    );
                }
            });
        }, { threshold: 0.5 });
        slides.forEach((slide) => observer.observe(slide));
    }
})();
