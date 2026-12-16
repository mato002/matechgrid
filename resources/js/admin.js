import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.Swal = Swal;

const initializeProfileTabs = () => {
    const tabList = document.querySelector('[data-profile-tabs]');
    if (!tabList || tabList.dataset.initialized === 'true') return;

    const tabs = Array.from(tabList.querySelectorAll('[role="tab"]'));
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls'))).filter(Boolean);
    if (!tabs.length || !panels.length) return;

    const activateTab = (selectedTab, moveFocus = false) => {
        tabs.forEach((tab) => {
            const isSelected = tab === selectedTab;
            tab.setAttribute('aria-selected', String(isSelected));
            tab.tabIndex = isSelected ? 0 : -1;
            const panel = document.getElementById(tab.getAttribute('aria-controls'));
            if (panel) panel.hidden = !isSelected;
        });

        if (moveFocus) selectedTab.focus();
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateTab(tab));
        tab.addEventListener('keydown', (event) => {
            let nextIndex = null;
            if (event.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
            if (event.key === 'Home') nextIndex = 0;
            if (event.key === 'End') nextIndex = tabs.length - 1;
            if (nextIndex === null) return;

            event.preventDefault();
            activateTab(tabs[nextIndex], true);
        });
    });

    tabList.dataset.initialized = 'true';
    const priorityPanel = panels.find((panel) => panel.querySelector('.admin-profile-error, .admin-alert-error, .admin-recovery-codes, .admin-security-setup'));
    const priorityTab = tabs.find((tab) => tab.getAttribute('aria-controls') === priorityPanel?.id);
    activateTab(priorityTab || tabs[0]);
};

const initializeAdminPage = () => {
    initializeProfileTabs();

    document.querySelectorAll('.admin-table tbody tr').forEach((row) => {
        if (row.dataset.adminActionsReady === 'true') return;
        const actionCell = row.lastElementChild;
        const actionForm = actionCell?.querySelector('form[action]');
        if (!actionForm) return;

        const actionUrl = new URL(actionForm.action, window.location.href);
        const path = actionUrl.pathname.replace(/\/$/, '');
        const resourceMatch = path.match(/^\/admin\/(products|services|content\/(?:projects|posts|faqs|testimonials|industries)|inquiries|demos|users|product-categories|blog-categories)\/(\d+)$/);
        if (!resourceMatch) return;
        if (actionCell.querySelector('.admin-row-view')) return;

        row.dataset.adminActionsReady = 'true';
        const viewLink = document.createElement('a');
        viewLink.href = path;
        viewLink.className = 'admin-row-view';
        viewLink.textContent = 'View';
        actionCell.prepend(viewLink, document.createTextNode(' '));

        if ((resourceMatch[1] === 'product-categories' || resourceMatch[1] === 'blog-categories')
            && !actionCell.querySelector('[data-admin-modal]')) {
            const editLink = document.createElement('a');
            editLink.href = `${path}/edit`;
            editLink.className = 'admin-row-edit';
            editLink.dataset.adminModal = '';
            editLink.dataset.modalTitle = 'Edit category';
            editLink.textContent = 'Edit';
            viewLink.after(document.createTextNode(' '), editLink, document.createTextNode(' '));
        }
    });

    document.querySelectorAll('[data-admin-toast]').forEach((message) => {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: message.dataset.adminToast,
            title: message.dataset.message,
            showConfirmButton: false,
            timer: 4200,
            timerProgressBar: true,
        });
    });

    const hasValidationErrors = document.documentElement.dataset.adminHasErrors === 'true';
    const isDedicatedFormPage = /\/(create|edit)\/?$/.test(window.location.pathname);
    let openedErrorDialog = false;

    document.querySelectorAll('form.admin-form').forEach((form, index) => {
        if (form.closest('dialog')) return;

        const row = form.closest('tr');
        const heading = row?.querySelector('strong')?.textContent?.trim()
            || form.closest('.admin-box')?.querySelector('h2')?.textContent?.trim()
            || document.querySelector('.admin-heading h1')?.textContent?.trim()
            || 'Edit details';
        const dialog = document.createElement('dialog');
        dialog.className = 'admin-modal';
        dialog.setAttribute('aria-labelledby', `admin-modal-title-${index}`);

        const modalHeader = document.createElement('div');
        modalHeader.className = 'admin-modal-head';
        const modalTitle = document.createElement('h2');
        modalTitle.id = `admin-modal-title-${index}`;
        modalTitle.textContent = heading;

        const closeButton = document.createElement('button');
        closeButton.className = 'admin-modal-close';
        closeButton.type = 'button';
        closeButton.setAttribute('aria-label', 'Close form');
        closeButton.textContent = '×';
        closeButton.addEventListener('click', () => dialog.close());
        modalHeader.append(modalTitle, closeButton);

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'button button-small admin-modal-trigger';
        const submitLabel = form.querySelector('button[type="submit"], button:not([type])')?.textContent?.trim() || '';
        const isCategoryForm = /category/i.test(submitLabel);
        const isCreateForm = /^create|^add/i.test(submitLabel);
        trigger.textContent = row
            ? `Edit ${heading}`
            : isDedicatedFormPage
                ? 'Open form'
                : isCategoryForm
                    ? 'Add category'
                    : isCreateForm
                        ? `Add ${heading.replace(/^Create an?\s+/i, '')}`
                        : `Edit ${heading}`;
        form.before(trigger);
        trigger.addEventListener('click', () => dialog.showModal());

        dialog.append(modalHeader, form);
        document.body.append(dialog);

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });

        form.noValidate = true;
        form.addEventListener('submit', (event) => {
            if (form.checkValidity()) return;
            event.preventDefault();
            const invalidField = form.querySelector(':invalid');
            invalidField?.focus();
            Swal.fire({
                title: 'Review the form',
                text: invalidField?.validationMessage || 'Complete the required fields before saving.',
                icon: 'warning',
                confirmButtonText: 'Got it',
                confirmButtonColor: '#087beb',
            });
        }, true);

        const shouldOpenForError = hasValidationErrors && !openedErrorDialog;
        if ((isDedicatedFormPage && index === 0) || shouldOpenForError) {
            dialog.showModal();
            openedErrorDialog ||= shouldOpenForError;
        }
    });

    document.querySelectorAll('form[onsubmit*="confirm("]').forEach((form) => {
        const handler = form.getAttribute('onsubmit') || '';
        const match = handler.match(/confirm\((['"])(.*?)\1\)/);
        if (match) form.dataset.confirmMessage = match[2];
        form.removeAttribute('onsubmit');
    });

    if (window.adminDelegatedHandlersBound) return;
    window.adminDelegatedHandlersBound = true;

    document.addEventListener('input', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLInputElement)) return;

        if (field.matches('[data-slug-target]')) {
            field.dataset.slugManuallyEdited = 'true';
            return;
        }

        if (!field.matches('[data-slug-source]')) return;

        const slugField = field.form?.querySelector('[data-slug-target]');
        if (!slugField || slugField.dataset.slugManuallyEdited === 'true') return;

        if (slugField.value && slugField.value !== slugField.dataset.generatedValue) {
            slugField.dataset.slugManuallyEdited = 'true';
            return;
        }

        slugField.value = field.value
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/[\s-]+/g, '-');
        slugField.dataset.generatedValue = slugField.value;
    });

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('a[data-admin-modal]');
        if (!trigger || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        const dialog = document.createElement('dialog');
        dialog.className = 'admin-modal';
        dialog.setAttribute('aria-modal', 'true');

        const header = document.createElement('div');
        header.className = 'admin-modal-head';
        const heading = document.createElement('h2');
        heading.textContent = trigger.dataset.modalTitle || 'Edit details';
        const close = document.createElement('button');
        close.className = 'admin-modal-close';
        close.type = 'button';
        close.setAttribute('aria-label', 'Close form');
        close.textContent = '×';
        close.addEventListener('click', () => dialog.close());
        header.append(heading, close);

        const content = document.createElement('div');
        content.className = 'admin-modal-content';
        content.setAttribute('aria-live', 'polite');
        content.textContent = 'Loading form…';
        dialog.append(header, content);
        document.body.append(dialog);
        dialog.addEventListener('click', (clickEvent) => {
            if (clickEvent.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', () => dialog.remove());
        dialog.showModal();

        const url = new URL(trigger.href, window.location.href);
        url.searchParams.set('modal', '1');
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
            });
            if (!response.ok) throw new Error('Form request failed.');
            content.innerHTML = await response.text();

            const formHeading = content.querySelector('.admin-heading h1');
            if (formHeading) heading.textContent = formHeading.textContent.trim();
            const form = content.querySelector('form.admin-form');
            if (form) {
                form.noValidate = true;
                form.addEventListener('submit', async (submitEvent) => {
                    submitEvent.preventDefault();
                    content.querySelector('.admin-modal-validation')?.remove();
                    if (!form.checkValidity()) {
                        const invalid = form.querySelector(':invalid');
                        invalid?.focus();
                        Swal.fire({ title: 'Review the form', text: invalid?.validationMessage || 'Complete the required fields.', icon: 'warning', confirmButtonColor: '#087beb' });
                        return;
                    }

                    const submit = form.querySelector('button[type="submit"],button:not([type])');
                    if (submit) { submit.disabled = true; submit.dataset.label = submit.textContent; submit.textContent = 'Saving…'; }
                    try {
                        const save = await fetch(form.action, {
                            method: (form.method || 'POST').toUpperCase(),
                            body: new FormData(form),
                            credentials: 'same-origin',
                            headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                        });
                        if (save.status === 422) {
                            const result = await save.json();
                            const errors = Object.values(result.errors || {}).flat();
                            const box = document.createElement('div');
                            box.className = 'admin-modal-validation admin-alert admin-error';
                            box.setAttribute('role', 'alert');
                            const list = document.createElement('ul');
                            errors.forEach((message) => { const item = document.createElement('li'); item.textContent = message; list.append(item); });
                            box.append(list);
                            content.prepend(box);
                            box.scrollIntoView({ block: 'nearest' });
                            return;
                        }
                        if (!save.ok) throw new Error('Save failed.');
                        document.getElementById('admin-content')?.reload();
                    } catch (error) {
                        const box = document.createElement('div');
                        box.className = 'admin-modal-validation admin-alert admin-error';
                        box.setAttribute('role', 'alert');
                        box.textContent = 'Could not save this entry. Please try again.';
                        content.prepend(box);
                    } finally {
                        if (submit?.isConnected) { submit.disabled = false; submit.textContent = submit.dataset.label || 'Save'; }
                    }
                });
                form.querySelector('input:not([type="hidden"]),textarea,select')?.focus();
            }
        } catch (error) {
            content.textContent = 'Could not load this form. Close this dialog and try again.';
        }
    }, true);

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage) return;
        if (form.dataset.confirmed === 'true') {
            delete form.dataset.confirmed;
            return;
        }

        event.preventDefault();
        const result = await Swal.fire({
            title: 'Are you sure?',
            text: form.dataset.confirmMessage,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#b42332',
            reverseButtons: true,
        });

        if (result.isConfirmed) {
            form.dataset.confirmed = 'true';
            form.requestSubmit(event.submitter || undefined);
        }
    }, true);
};

document.addEventListener('DOMContentLoaded', initializeAdminPage);
document.addEventListener('turbo:frame-load', initializeAdminPage);
