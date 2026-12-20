import "./bootstrap"

/**
 * `$copy(text, label)` copies text to the clipboard and reports the result through the app's toast.
 */
document.addEventListener('alpine:init', () => {
    const toast = (message, type) => window.dispatchEvent(new CustomEvent('show-message', { detail: { message, type } }))

    // The Clipboard API only exists in secure contexts (https or localhost); treat its absence as a failed copy.
    window.Alpine.magic('copy', () => (text, label = 'Email') => Promise.resolve().then(() => navigator.clipboard.writeText(text)).then(
        () => toast(`${label} copied.`, 'success'),
        () => toast(`Could not copy the ${label.toLowerCase()}.`, 'error'),
    ))
})
