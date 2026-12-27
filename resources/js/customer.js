/**
 * Customer wizard runtime (no Alpine — Livewire owns the single Alpine instance).
 * Loads BL-128/BL-143/BL-148 upload resilience + client photo downscale.
 */

import {
    registerLivewireUploadResilience,
    registerLivewireUpdateResilience,
    registerPollPauseWhileBusy,
} from './livewire-resilience';
import { registerClientPhotoDownscale } from './photo-downscale';

registerLivewireUploadResilience();
registerLivewireUpdateResilience();
registerPollPauseWhileBusy();
registerClientPhotoDownscale();

/**
 * BL-163: Vorige mag geen tekstselectie/klembord-side-effect hebben.
 * De klantwizard schrijft nergens naar het klembord; wel kan een geselecteerd
 * invoerveld bij blur/morph per ongeluk in het klembord belanden.
 */
window.__intakeClearWizardSelection = () => {
    try {
        const active = document.activeElement;
        if (active instanceof HTMLElement && typeof active.blur === 'function') {
            active.blur();
        }
    } catch {
        // Soft-fail: navigatie mag nooit blokkeren.
    }
    try {
        const selection = window.getSelection?.();
        selection?.removeAllRanges?.();
    } catch {
        // Soft-fail.
    }
};

document.addEventListener(
    'click',
    (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (! target) {
            return;
        }
        if (target.closest('[data-testid="footer-previous"], [data-testid="footer-previous-link"]')) {
            window.__intakeClearWizardSelection();
        }
    },
    true,
);

/**
 * BL-187: scrollpositie van de wizard.
 * - Nieuwe stap → terug naar boven (Volgende/Vorige/auto/goToMissing).
 * - Autosave (zelfde data-wizard-step) → positie behouden.
 * - Validatiefout → foutmelding/veld in beeld.
 */
const wizardScrollEl = () => document.querySelector('[data-testid="customer-wizard-scroll"]');

window.__intakeWizardScrollTop = () => {
    const scroll = wizardScrollEl();
    if (scroll instanceof HTMLElement) {
        scroll.scrollTop = 0;
    }
    // Korte viewport / toetsenbord: document-scroll-modus (overflow visible).
    try {
        window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
    } catch {
        window.scrollTo(0, 0);
    }
};

window.__intakeWizardScrollIntoView = (target, options = {}) => {
    if (! (target instanceof HTMLElement)) {
        return;
    }
    const scroll = wizardScrollEl();
    const behavior = options.behavior === 'smooth' ? 'smooth' : 'auto';
    if (scroll instanceof HTMLElement && scroll.contains(target) && getComputedStyle(scroll).overflowY !== 'visible') {
        const delta = target.getBoundingClientRect().top - scroll.getBoundingClientRect().top;
        const top = Math.max(0, scroll.scrollTop + delta - (typeof options.offset === 'number' ? options.offset : 12));
        scroll.scrollTo({ top, behavior });
        return;
    }
    target.scrollIntoView({
        behavior,
        block: options.block === 'start' ? 'start' : 'center',
    });
};

window.__intakeWizardScrollToError = () => {
    const scroll = wizardScrollEl();
    if (scroll instanceof HTMLElement && scroll.getAttribute('data-keep-heading-on-error') === '1') {
        scroll.scrollTo({ top: 0, behavior: 'smooth' });
        return true;
    }
    const target =
        document.querySelector('[data-testid="step-missing-alert"]')
        || document.querySelector('[data-testid="must-accept-refusal"]')
        || document.querySelector('[data-testid="footer-mismatch-warning"]')
        || document.querySelector('[data-testid="customer-wizard-scroll"] [role="alert"]')
        || document.querySelector('[data-testid="customer-wizard-scroll"] .text-\\[\\#a84832\\]');
    if (! (target instanceof HTMLElement)) {
        return false;
    }
    window.__intakeWizardScrollIntoView(target, { behavior: 'smooth', block: 'center' });
    return true;
};

(() => {
    let lastStep = null;

    const syncWizardStepScroll = () => {
        const scroll = wizardScrollEl();
        if (! (scroll instanceof HTMLElement)) {
            return;
        }
        const step = scroll.getAttribute('data-wizard-step') || '';
        if (step === lastStep) {
            return;
        }
        const hadStep = lastStep !== null && lastStep !== '';
        lastStep = step;
        // Eerste paint / lege stap: niet forceren. Stapwissel: wel naar boven.
        if (hadStep && step !== '') {
            window.__intakeWizardScrollTop();
        }
    };

    const bind = () => {
        if (typeof Livewire === 'undefined' || typeof Livewire.hook !== 'function') {
            return;
        }
        if (window.__intakeWizardStepScrollBound) {
            return;
        }
        window.__intakeWizardStepScrollBound = true;
        Livewire.hook('morph.updated', () => {
            queueMicrotask(syncWizardStepScroll);
        });
        Livewire.hook('commit', ({ succeed }) => {
            succeed(() => {
                queueMicrotask(syncWizardStepScroll);
                requestAnimationFrame(syncWizardStepScroll);
            });
        });
    };

    document.addEventListener('livewire:init', bind);
    if (typeof Livewire !== 'undefined') {
        bind();
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncWizardStepScroll);
    } else {
        syncWizardStepScroll();
    }
})();
