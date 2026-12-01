/**
 * User Registration module for Craft CMS
 *
 * User Registration JS
 *
 * @author    Cast Iron Coding
 * @copyright Copyright (c) 2022 Cast Iron Coding
 * @link      https://castironcoding.com/
 * @package   UserRegistrationModule
 * @since     1.0.0
 */

/**
 * Adds email addresses from a CSV or text file to the educator pre-approval list.
 */
(function () {
  const EMAIL_PATTERN = /[a-z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-z0-9-]+(?:\.[a-z0-9-]+)+/gi;
  const MAX_FILE_BYTES = 5 * 1024 * 1024;

  const extractEmails = (text) => [...new Set((text.toLowerCase().match(EMAIL_PATTERN) || []))];

  const notify = (message, isError) => {
    if (window.Craft && Craft.cp) {
      isError ? Craft.cp.displayError(message) : Craft.cp.displayNotice(message);
    }
  };

  const importFile = async (file, textarea) => {
    if (file.size > MAX_FILE_BYTES) {
      notify('That file is too large. Choose a CSV or text file under 5 MB.', true);
      return;
    }

    const found = extractEmails(await file.text());

    if (!found.length) {
      notify(`No email addresses found in ${file.name}.`, true);
      return;
    }

    const existing = new Set(extractEmails(textarea.value));
    const added = found.filter((email) => !existing.has(email));

    if (added.length) {
      const current = textarea.value.replace(/\s+$/, '');
      textarea.value = (current ? current + '\n' : '') + added.join('\n');
      textarea.dispatchEvent(new Event('input', {bubbles: true}));
      textarea.dispatchEvent(new Event('change', {bubbles: true}));
    }

    const skipped = found.length - added.length;
    notify(
      `Added ${added.length} new ${added.length === 1 ? 'email' : 'emails'}` +
        (skipped ? ` (${skipped} already listed)` : '') +
        '. Save to keep the changes.'
    );
  };

  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-preapproval-import]');

    if (button) {
      button.parentElement.querySelector('[data-preapproval-file]')?.click();
    }
  });

  document.addEventListener('change', (event) => {
    const input = event.target;

    if (!input.matches('[data-preapproval-file]') || !input.files.length) {
      return;
    }

    const textarea = input.form?.querySelector('textarea[name="fields[preapprovedEducatorEmails]"]');

    if (!textarea) {
      notify('Couldn’t find the pre-approved emails field.', true);
    } else {
      importFile(input.files[0], textarea).catch(() => notify('Couldn’t read that file.', true));
    }

    input.value = '';
  });
})();
