document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-checkout-form]');
    if (!form) return;

    const currencySelect = form.querySelector('[name="devise"]');
    const methodInputs = form.querySelectorAll('[name="methode_paiement"]');
    const depositInput = form.querySelector('#acompte');
    const phoneGroup = form.querySelector('[data-payment-fields="phone"]');
    const cardGroup = form.querySelector('[data-payment-fields="card"]');
    const bankGroup = form.querySelector('[data-payment-fields="bank"]');
    const amountOutput = document.querySelector('[data-payment-total]');
    const amountCdf = Number(form.dataset.totalCdf);
    const cdfPerUsd = Number(form.dataset.cdfPerUsd);

    const selectedMethod = () => form.querySelector('[name="methode_paiement"]:checked')?.value || '';
    const refresh = () => {
        const method = selectedMethod();
        const deposit = Boolean(depositInput?.checked) && ['mpesa', 'airtel_money', 'orange_money', 'afrimo_money', 'carte_bancaire'].includes(method);
        const showPhone = ['mpesa', 'airtel_money', 'orange_money', 'afrimo_money'].includes(method);
        const showCard = method === 'carte_bancaire';
        const showBank = method === 'virement_bancaire';

        [phoneGroup, cardGroup, bankGroup].forEach((group) => {
            if (!group) return;
            const visible = group === phoneGroup ? showPhone : group === cardGroup ? showCard : showBank;
            group.hidden = !visible;
            group.querySelectorAll('input:not([type="hidden"])').forEach((input) => {
                input.required = visible;
            });
        });

        if (depositInput) {
            depositInput.disabled = !['mpesa', 'airtel_money', 'orange_money', 'afrimo_money', 'carte_bancaire'].includes(method);
            if (depositInput.disabled) depositInput.checked = false;
        }

        const amount = deposit ? amountCdf * 0.3 : amountCdf;
        const currency = currencySelect.value;
        const converted = currency === 'USD' ? amount / cdfPerUsd : amount;
        amountOutput.textContent = new Intl.NumberFormat('fr-FR', {
            style: 'currency',
            currency,
            maximumFractionDigits: currency === 'USD' ? 2 : 0
        }).format(converted);
        document.querySelector('[data-deposit-label]').hidden = !deposit;
    };

    const luhnValid = (value) => {
        const digits = value.replace(/\D/g, '');
        if (digits.length < 13 || digits.length > 19) return false;
        let sum = 0;
        let doubleDigit = false;
        for (let i = digits.length - 1; i >= 0; i -= 1) {
            let digit = Number(digits[i]);
            if (doubleDigit) {
                digit *= 2;
                if (digit > 9) digit -= 9;
            }
            sum += digit;
            doubleDigit = !doubleDigit;
        }
        return sum % 10 === 0;
    };

    methodInputs.forEach((input) => input.addEventListener('change', refresh));
    depositInput?.addEventListener('change', refresh);
    currencySelect.addEventListener('change', refresh);

    form.addEventListener('submit', (event) => {
        const method = selectedMethod();
        if (method === 'carte_bancaire') {
            const holder = form.querySelector('[data-card-holder]').value.trim();
            const number = form.querySelector('[data-card-number]').value.replace(/\s/g, '');
            const expiry = form.querySelector('[data-card-expiry]').value;
            const cvv = form.querySelector('[data-card-cvv]').value;
            const [monthText, yearText] = expiry.split('/');
            const month = Number(monthText);
            const year = Number(`20${yearText}`);
            const now = new Date();
            const expiresInPast = !month || month > 12 || year < now.getFullYear()
                || (year === now.getFullYear() && month < now.getMonth() + 1);
            if (!holder || !luhnValid(number) || !/^\d{2}\/\d{2}$/.test(expiry) || expiresInPast || !/^\d{3,4}$/.test(cvv)) {
                event.preventDefault();
                window.alert('Vérifiez le numéro de démonstration, la date d’expiration et le CVV.');
                return;
            }
            form.querySelector('[name="card_last4"]').value = number.slice(-4);
            form.querySelector('[name="card_demo_valid"]').value = '1';
        }
    });

    form.querySelector('[data-card-number]').addEventListener('input', (event) => {
        const digits = event.target.value.replace(/\D/g, '').slice(0, 19);
        event.target.value = digits.replace(/(.{4})/g, '$1 ').trim();
    });

    refresh();
});
