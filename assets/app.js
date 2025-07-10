import './bootstrap.js';
import './styles/app.css';

import Alpine from 'alpinejs';
window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {

    const header = document.getElementById('app-header');
    window.addEventListener('scroll', function () {
      if (window.scrollY > 30) {
        header.classList.add('header-shadow');
      } else {
        header.classList.remove('header-shadow');
      }
    });


    (function () {
        const inputs = document.querySelectorAll('[data-pattern]');

        if (inputs.length === 0) {
            return;
        }
        inputs.forEach(input => {
            const patternData = JSON.parse(input.getAttribute('data-pattern'));
            const pattern = new RegExp(patternData.pattern);
            const message = patternData.message;
            const feedbackId = patternData['feedback-id'];
            const feedback = feedbackId ? document.getElementById(feedbackId) : null;
            //const initialValue = input.value.trim();
            const debounceDelay = 1000;

            let typingTimer = null;

            const showMessage = (text) => {
                if (feedback) {
                    feedback.innerText = text;
                    feedback.classList.remove('hidden');
                }
            };

            const hideMessage = () => {
                if (feedback) {
                    feedback.innerText = '';
                    feedback.classList.add('hidden');
                }
            };

            const applyValidStyles = (input) => {
                input.classList.remove('border-red-500', 'focus:border-red-500', 'focus:ring-red-500');
                input.classList.add('border-gray-300', 'focus:border-indigo-500', 'focus:ring-indigo-500');
            };

            const applyInvalidStyles = (input) => {
                input.classList.remove('border-gray-300', 'focus:border-indigo-500', 'focus:ring-indigo-500');
                input.classList.add('border-red-500', 'focus:border-red-500', 'focus:ring-red-500');
            };

            const validate = () => {
                const value = input.value.trim();
                //const hasChanged = value !== initialValue;

                if (value === '') {
                    input.setCustomValidity('');
                    hideMessage();
                    return;
                }

                /* if (hasChanged && feedback && feedback.innerText !== 'Verificando...') {
                    showMessage('Verificando...');
                } */

                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {
                    const isValid = pattern.test(value);

                    if (isValid) {
                        input.setCustomValidity('');
                        hideMessage();
                        applyValidStyles(input);
                    } else {
                        input.setCustomValidity(message);
                        showMessage(message);
                        applyInvalidStyles(input);
                    }
                }, debounceDelay);
            };

            input.addEventListener('input', validate);
            input.addEventListener('change', validate);
            input.addEventListener('focus', hideMessage);
        });

    })();

});

