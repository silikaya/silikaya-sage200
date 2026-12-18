const form = document.querySelector('.customer-form');
const links = [...form.querySelectorAll('.section-nav a')];
const pages = [...form.querySelectorAll('.form-page')];

function showPage(page) {
    for (const panel of pages) panel.hidden = panel !== page;
    for (const link of links) {
        if (link.hash === '#' + page.id) link.setAttribute('aria-current', 'step');
        else link.removeAttribute('aria-current');
    }
}

for (const [i, link] of links.entries()) {
    link.addEventListener('click', event => {
        event.preventDefault();
        showPage(pages[i]);
        form.scrollIntoView({block: 'start'});
    });
}
showPage(form.querySelector('.invalid')?.closest('.form-page') ?? pages[0]);

// Reveal the first invalid field before the browser tries to focus it.
let validating = false;
form.addEventListener('invalid', event => {
    const panel = event.target.closest('.form-page');
    if (!validating && panel) {
        showPage(panel);
        validating = true;
        setTimeout(() => { validating = false; }, 0);
    }
}, true);

const foreign = document.getElementById('f-foreign');
const currency = document.getElementById('f-currency');
function syncCurrency() {
    currency.disabled = !foreign.checked;
    currency.required = foreign.checked;
}
foreign.addEventListener('change', syncCurrency);
syncCurrency();

const deliveries = document.getElementById('deliveries');
const addButton = document.getElementById('add-delivery');
const template = document.getElementById('delivery-template');
let next = Math.max(-1, ...[...deliveries.querySelectorAll('[type=radio]')].map(r => Number(r.value))) + 1;
function updateControls() {
    const full = deliveries.children.length >= 20;
    addButton.disabled = full;
    for (const button of deliveries.querySelectorAll('[data-copy]')) button.disabled = full;
}
function addAddress(source) {
    if (deliveries.children.length >= 20) return;
    const row = template.content.firstElementChild.cloneNode(true);
    const inputs = row.querySelectorAll('.fields input');
    for (const [i, input] of inputs.entries()) {
        input.name = input.name.replace('[ROW]', '[' + next + ']');
        if (source && i > 0) input.value = source.querySelectorAll('.fields input')[i].value;
    }
    const radio = row.querySelector('[type=radio]');
    radio.value = next++;
    deliveries.append(row);
    if (deliveries.children.length === 1) radio.checked = true;
    inputs[0].focus();
    updateControls();
}
addButton.addEventListener('click', () => addAddress());
deliveries.addEventListener('click', event => {
    const row = event.target.closest('.delivery-row');
    if (event.target.matches('[data-copy]')) addAddress(row);
    if (event.target.matches('[data-delete]')) {
        row.remove();
        const first = deliveries.querySelector('[type=radio]');
        if (first && !deliveries.querySelector(':checked')) first.checked = true;
        updateControls();
    }
});
updateControls();
