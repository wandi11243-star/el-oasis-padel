/** Elements that handle their own click, so the surrounding row or card must not. */
const OWN_CLICK =
    'a, button, input, select, textarea, label, summary, [role="button"], [role="menuitem"], [data-no-row-click]';

/**
 * True when a click on a clickable row or card should run its main action.
 * Mouse convenience only: keyboard users use the button inside the row.
 */
export function isAreaClick(event: MouseEvent): boolean {
    if (event.defaultPrevented || event.button !== 0) return false;
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
        return false;
    }

    const area = event.currentTarget as Element;
    const target = event.target as Element;

    // Dropdowns and dialogs are teleported: Vue bubbles them, the DOM does not.
    if (!area.contains(target)) return false;

    const control = target.closest(OWN_CLICK);

    if (control && control !== area && area.contains(control)) return false;

    // Dragging to copy a name or phone number must not open the record.
    return !window.getSelection()?.toString();
}
