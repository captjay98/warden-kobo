// The "Buyer's codes" store of the judge console (design 18.6). Plaintext lives in this object only: no browser storage
// and no cookie, so a reload clears it. Registered once; the console layout holds it outside
// any Livewire-managed region (wire:ignore).
document.addEventListener('alpine:init', () => {
    Alpine.store('wkCodes', {
        byDeal: {},

        set(dealId, release, reject) {
            // Replaces whatever was there: a reissue makes the old pair worthless.
            this.byDeal = { ...this.byDeal, [dealId]: { release, reject } };
        },

        get(dealId) {
            return this.byDeal[dealId] ?? null;
        },

        clear(dealId) {
            const next = { ...this.byDeal };
            delete next[dealId];
            this.byDeal = next;
        },
    });

    window.addEventListener('codes-revealed', (event) => {
        const d = event.detail ?? {};
        Alpine.store('wkCodes').set(d.dealId, d.release, d.reject);
    });

    window.addEventListener('deal-state-changed', (event) => {
        const d = event.detail ?? {};
        if (d.state !== 'arrived') {
            Alpine.store('wkCodes').clear(d.dealId);
        }
    });
});
