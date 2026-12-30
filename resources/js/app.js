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

    /**
     * Shows a dashboard menu item only while its site section is on. The last save of the section switches wins over
     * older HTML: the page it was saved from, and pages restored by the Back and Forward buttons.
     */
    const lastSave = window.Alpine.reactive({ savedAt: 0, visibility: {} })

    window.addEventListener('site-sections-updated', ({ detail }) => Object.assign(lastSave, detail))

    window.Alpine.data('menuSection', (section, isVisible, renderedAt) => ({
        get isVisible() {
            return lastSave.savedAt > renderedAt ? lastSave.visibility[section] : isVisible
        },
    }))
})
