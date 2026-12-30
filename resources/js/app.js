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
     * Shows a dashboard menu item only while its site section is on. Saving the section switches updates it, and the
     * last save is kept for pages restored by the Back and Forward buttons, whose HTML can be older than that save.
     */
    let lastSave = null

    window.addEventListener('site-sections-updated', ({ detail }) => { lastSave = detail })

    window.Alpine.data('menuSection', (section, isVisible, renderedAt) => ({
        isVisible: lastSave?.savedAt > renderedAt ? lastSave.visibility[section] : isVisible,
        update({ visibility }) {
            this.isVisible = visibility[section]
        },
    }))
})
