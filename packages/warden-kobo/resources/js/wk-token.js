// The one-time connection token of the console's "Connect your own AI" drawer (design 19.13). It lives in this object only:
// never in a Livewire property, localStorage or sessionStorage, so a reload clears it.
document.addEventListener('alpine:init', () => {
    Alpine.store('wkToken', { value: null });
    window.addEventListener('wk-token-issued', (event) => {
        Alpine.store('wkToken').value = (event.detail ?? {}).token ?? null;
    });
    // Revoking clears the copy on screen too.
    window.addEventListener('wk-token-cleared', () => {
        Alpine.store('wkToken').value = null;
    });
});
