// Тайминг PRO — интерактив лендинга
document.addEventListener('DOMContentLoaded', () => {
    // Выбор суммы поддержки: кнопки работают как переключатель,
    // «Своя сумма» показывает под пилюлями поле ввода (по умолчанию 100).
    const pills = document.querySelectorAll('[data-pill]');
    const customPill = document.querySelector('[data-pill="custom"]');
    const customAmount = document.querySelector('[data-custom-amount]');
    const customAmountInput = customAmount ? customAmount.querySelector('input') : null;

    const activatePill = (pill) => {
        pills.forEach((item) => {
            const active = item === pill;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-pressed', String(active));
        });
    };

    const activePill = () => document.querySelector('[data-pill].is-active');

    const supportAmount = () => {
        const pill = activePill();

        if (!pill) {
            return 0;
        }

        if (pill.dataset.pill === 'custom') {
            return customAmountInput ? parseInt(customAmountInput.value, 10) || 0 : 0;
        }

        return parseInt(pill.dataset.pill, 10) || 0;
    };

    pills.forEach((pill) => {
        pill.addEventListener('click', () => {
            activatePill(pill);

            if (customAmount) {
                const isCustom = pill.dataset.pill === 'custom';
                customAmount.hidden = !isCustom;

                if (isCustom && customAmountInput) {
                    customAmountInput.focus();
                }
            }
        });
    });

    // Подпись выбранного файла вместо плейсхолдера.
    const photoInput = document.getElementById('f-photo');
    const photoLabel = document.querySelector('[data-file-label]');

    if (photoInput && photoLabel) {
        photoInput.addEventListener('change', () => {
            const fileName = photoInput.files.length ? photoInput.files[0].name : null;
            const hint = photoLabel.querySelector('[data-file-hint]');

            photoLabel.childNodes.forEach((node) => {
                if (node.nodeType === Node.TEXT_NODE) {
                    node.textContent = '';
                }
            });

            photoLabel.append(document.createTextNode(fileName || 'Фото или логотип'));

            if (hint) {
                hint.textContent = fileName ? '— выбран' : '— появится внизу таймингов, необязательно';
            }
        });
    }

    // Отправка формы: JS-валидация с подсветкой полей,
    // затем ajax-запрос на бэкенд (сохранение в базу + письмо).
    const form = document.querySelector('[data-lead-form]');

    if (form) {
        const message = form.querySelector('[data-form-message]');
        const submitButton = form.querySelector('.submit');
        const csrfToken = document.querySelector('meta[name="csrf-token"]');

        const showMessage = (text, isError) => {
            message.textContent = text;
            message.classList.toggle('is-error', isError);
            message.classList.toggle('is-success', !isError);
        };

        const setInvalid = (field, invalid) => {
            field.classList.toggle('is-invalid', invalid);
            field.setAttribute('aria-invalid', String(invalid));
        };

        // Снимаем подсветку с поля, как только пользователь начал его править.
        form.querySelectorAll('.input').forEach((input) => {
            input.addEventListener('input', () => setInvalid(input, false));
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const name = form.querySelector('#f-name');
            const phone = form.querySelector('#f-phone');
            const email = form.querySelector('#f-mail');
            const consent = form.querySelector('[data-consent]');

            let firstInvalid = null;

            const check = (field, invalid) => {
                setInvalid(field, invalid);

                if (invalid && !firstInvalid) {
                    firstInvalid = field;
                }

                return !invalid;
            };

            const nameOk = check(name, !name.value.trim());
            const phoneOk = check(phone, !phone.value.trim());
            const emailOk = check(email, !email.value.trim() || !email.checkValidity());

            let amount = 0;
            let amountOk = true;

            if (customAmount && !customAmount.hidden && customAmountInput) {
                amount = parseInt(customAmountInput.value, 10);
                amountOk = check(customAmountInput, !Number.isInteger(amount) || amount < 1);
                amount = amountOk ? Math.min(amount, 1000000) : 0;
            } else {
                amount = supportAmount();
            }

            if (!(nameOk && phoneOk && emailOk && amountOk)) {
                showMessage('Проверьте выделенные поля — без них файл не отправить.', true);
                firstInvalid.focus();
                return;
            }

            if (!consent.checked) {
                showMessage('Нужно согласие с политикой обработки персональных данных.', true);
                return;
            }

            submitButton.disabled = true;
            showMessage('Отправляем…', false);

            try {
                const response = await fetch('/leads', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken ? csrfToken.content : '',
                    },
                    body: JSON.stringify({
                        name: name.value.trim(),
                        email: email.value.trim(),
                        phone: phone.value.trim(),
                        city: form.querySelector('#f-city').value.trim() || null,
                        support_amount: amount,
                    }),
                });

                if (response.status === 422) {
                    const data = await response.json();
                    const errors = data.errors || {};

                    Object.keys(errors).forEach((field) => {
                        const input = form.querySelector(`[name="${field}"]`);
                        if (input) {
                            setInvalid(input, true);
                        }
                    });

                    const firstError = Object.values(errors)[0];
                    showMessage(firstError ? firstError[0] : 'Проверьте выделенные поля.', true);
                    return;
                }

                if (!response.ok) {
                    showMessage('Не получилось отправить заявку. Попробуйте ещё раз чуть позже.', true);
                    return;
                }

                const data = await response.json();

                if (data.confirmation_url) {
                    showMessage(data.message || 'Перенаправляем на оплату…', false);
                    window.location.href = data.confirmation_url;
                    return;
                }

                showMessage(data.message || 'Заявка отправлена!', false);
                form.reset();

                activatePill(pills[0]);

                if (customAmount) {
                    customAmount.hidden = true;
                }

                if (customAmountInput) {
                    customAmountInput.value = 100;
                }
            } catch (error) {
                showMessage('Нет связи с сервером. Проверьте интернет и попробуйте ещё раз.', true);
            } finally {
                submitButton.disabled = false;
            }
        });
    }
});
