/**
 * Alpine component factory for the guided public demo (BL-001 / BL-070).
 * One short welcome layer, then the real workspace. Role choice stays a
 * functional modal (not a tour step). Intermediate coachmarks are no-ops.
 */
export function registerDemoGuide(Alpine) {
    Alpine.data('demoGuide', (config) => ({
        open: false,
        mode: 'info',
        title: '',
        bodyLines: [],
        aside: '',
        cta: 'Begrepen',
        metaLabel: '',
        dismissible: true,
        currentStep: null,
        pathChooseUrl: config.pathChooseUrl,
        csrf: config.csrf,
        createUrl: config.createUrl || null,
        storageKey: 'intake-demo-guide-dismissed',

        init() {
            const step = config.initialStep;
            if (!step) {
                return;
            }
            // BL-070: only welcome + branch (role choice) open a layer.
            if (!['welcome', 'branch'].includes(step)) {
                return;
            }
            if (this.wasDismissed(step) && step !== 'branch') {
                return;
            }
            this.show(step);
        },

        wasDismissed(step) {
            try {
                const raw = sessionStorage.getItem(this.storageKey);
                const list = raw ? JSON.parse(raw) : [];
                return Array.isArray(list) && list.includes(step);
            } catch {
                return false;
            }
        },

        markDismissed(step) {
            try {
                const raw = sessionStorage.getItem(this.storageKey);
                const list = raw ? JSON.parse(raw) : [];
                const next = Array.isArray(list) ? list : [];
                if (!next.includes(step)) {
                    next.push(step);
                }
                sessionStorage.setItem(this.storageKey, JSON.stringify(next));
            } catch {
                // sessionStorage may be unavailable; ignore.
            }
        },

        show(step) {
            const copy = this.copyFor(step);
            if (!copy) {
                return;
            }
            this.mode = copy.mode;
            this.title = copy.title;
            this.bodyLines = copy.bodyLines || [];
            this.aside = copy.aside || '';
            this.cta = copy.cta || 'Begrepen';
            this.metaLabel = copy.meta;
            this.dismissible = true;
            this.currentStep = step;
            this.open = true;
            document.body.classList.add('overflow-y-hidden');
        },

        close() {
            this.open = false;
            document.body.classList.remove('overflow-y-hidden');
        },

        acknowledge() {
            if (this.currentStep) {
                this.markDismissed(this.currentStep);
            }
            this.close();

            if (this.currentStep === 'welcome' && !config.hasIntake && this.createUrl) {
                window.location.href = this.createUrl;
            }
        },

        copyFor(step) {
            const ttl = config.ttlHours || 2;
            // Schildersdemo (K3): eigen welkomsttekst, geen installateurs-/airco-uitleg.
            const welcome = config.isSchilders
                ? {
                    mode: 'info',
                    meta: 'Hoe het werkt',
                    title: 'Zo werkt de Digitale Opname',
                    bodyLines: [
                        "Je klant vult via een link binnen of buiten, onderdelen, staat, foto's en periode in.",
                        'Jij kiest daarna: offerte, extra foto of langsgaan.',
                    ],
                    aside: `Tijdelijke demosessie (${ttl} uur). Geen echte klant, geen mail.`,
                    cta: 'Start met nieuwe opname',
                }
                : {
                    mode: 'info',
                    meta: 'Hoe het werkt',
                    title: 'Zo werkt de Digitale Opname',
                    bodyLines: [
                        'Je krijgt een aanvraag binnen. Vul in eigen woorden in wat je al weet.',
                        'De AI haalt woninggegevens op en vult aan wat zeker genoeg is. Alleen open punten blijven over.',
                        'Jij beoordeelt de opname en maakt sneller een offerte — vaak zonder voorbezoek.',
                    ],
                    aside: `Tijdelijke demosessie (${ttl} uur). Geen echte klant, geen mail.`,
                    cta: 'Start met nieuwe opname',
                };
            const map = {
                welcome,
                branch: {
                    mode: 'branch',
                    meta: 'Hoe wil je verder?',
                    title: config.isSchilders ? 'Kies hoe je verder wilt' : 'Adresgegevens staan al in de opname',
                    bodyLines: [
                        'Doe de opname zelf, of bekijk wat de klant ziet.',
                    ],
                    aside: '',
                },
            };

            return map[step] || null;
        },
    }));
}
