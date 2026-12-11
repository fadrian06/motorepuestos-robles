(() => {
  const key = 'form-recovery';

  function recoverable(control) {
    const type = control.type?.toLowerCase();
    const dynamicType = control.getAttribute(':type') || '';
    const autocomplete = control.getAttribute('autocomplete') || '';

    return control.name && !control.disabled &&
      !['password', 'file', 'hidden', 'submit', 'button', 'reset', 'image'].includes(type) &&
      !/password/i.test(dynamicType) && !/password/i.test(autocomplete) &&
      !/password/i.test(control.id);
  }

  function stateNames(form) {
    return (form.dataset.recoverState || '').split(',').filter(Boolean);
  }

  function readState(form) {
    const state = {};
    if (!window.Alpine) return state;

    const data = window.Alpine.$data(form);
    for (const name of stateNames(form)) {
      if (Array.isArray(data[name])) state[name] = data[name];
    }
    return state;
  }

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method.toLowerCase() !== 'post') return;

    const forms = Array.from(document.forms);
    const state = readState(form);
    const fields = Array.from(form.elements)
      .filter((control) => recoverable(control) &&
        !(Object.keys(state).length && control.name.endsWith('[]')))
      .map((control) => ({
        name: control.name,
        value: control.value,
        checked: control.checked,
      }));

    try {
      sessionStorage.setItem(key, JSON.stringify({
        path: location.pathname,
        form: forms.indexOf(form),
        fields,
        state,
      }));
    } catch {
      // Storage can be unavailable or full; submitting must still work.
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    let saved;
    try {
      saved = JSON.parse(sessionStorage.getItem(key));
      sessionStorage.removeItem(key);
    } catch {
      return;
    }

    if (!saved || saved.path !== location.pathname ||
        !document.querySelector('.alert-error')) return;

    const form = document.forms[saved.form];
    if (!form) return;

    if (window.Alpine) {
      const data = window.Alpine.$data(form);
      for (const name of stateNames(form)) {
        if (Array.isArray(saved.state?.[name])) data[name] = saved.state[name];
      }
    }

    const controls = Array.from(form.elements).filter(recoverable);
    for (const field of saved.fields) {
      const index = controls.findIndex((control) => control.name === field.name);
      if (index < 0) continue;

      const control = controls.splice(index, 1)[0];
      if (control.type === 'checkbox' || control.type === 'radio') {
        control.checked = field.checked;
        control.dispatchEvent(new Event('change', { bubbles: true }));
      } else {
        control.value = field.value;
        control.dispatchEvent(new Event('input', { bubbles: true }));
        control.dispatchEvent(new Event('change', { bubbles: true }));
      }
    }
  });
})();
