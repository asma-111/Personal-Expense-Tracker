/* ==========================================================
   validation.js — vérification des formulaires côté navigateur
   (le serveur revalide toujours : c'est seulement un confort)

   Règles lues sur les champs :
     required, type="email", minlength, min (nombres),
     data-match="#autre-champ"  → doit être identique à l'autre champ
   ========================================================== */

(function () {
    'use strict';

    const SKIPPED = 'input[type="hidden"], input[type="radio"], input[type="checkbox"], input[type="submit"], button';

    function errorElement(field) {
        let el = field.parentElement.querySelector('.field-error');
        if (!el) {
            el = document.createElement('small');
            el.className = 'field-error';
            el.setAttribute('role', 'alert');
            field.parentElement.appendChild(el);
        }
        return el;
    }

    function setError(field, message) {
        field.classList.add('invalid');
        errorElement(field).textContent = message;
    }

    function clearError(field) {
        field.classList.remove('invalid');
        const el = field.parentElement.querySelector('.field-error');
        if (el) el.remove();
    }

    /** Retourne true si le champ est valide, sinon affiche l'erreur. */
    function validateField(field) {
        clearError(field);

        if (field.disabled) return true;

        const value = field.value.trim();

        if (field.required && value === '') {
            setError(field, 'This field is required.');
            return false;
        }

        if (value === '') return true;

        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            setError(field, 'Please enter a valid email address.');
            return false;
        }

        if (field.minLength > 0 && value.length < field.minLength) {
            setError(field, 'Must be at least ' + field.minLength + ' characters.');
            return false;
        }

        if (field.type === 'number') {
            const number = Number(value);
            if (Number.isNaN(number)) {
                setError(field, 'Please enter a valid number.');
                return false;
            }
            if (field.min !== '' && number < Number(field.min)) {
                setError(field, 'Value must be at least ' + field.min + '.');
                return false;
            }
        }

        if (field.dataset.match) {
            const other = document.querySelector(field.dataset.match);
            if (other && other.value !== field.value) {
                setError(field, 'Values do not match.');
                return false;
            }
        }

        return true;
    }

    function validateForm(form) {
        let firstInvalid = null;

        form.querySelectorAll('input, select, textarea').forEach(function (field) {
            if (field.matches(SKIPPED)) return;
            if (!validateField(field) && !firstInvalid) {
                firstInvalid = field;
            }
        });

        if (firstInvalid) {
            firstInvalid.focus();
            return false;
        }
        return true;
    }

    window.Validation = {
        validateField: validateField,
        validateForm: validateForm,
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-validate]').forEach(function (form) {
            // Les formulaires AJAX appellent validateForm() eux-mêmes.
            if (!form.hasAttribute('data-ajax')) {
                form.addEventListener('submit', function (event) {
                    if (!validateForm(form)) event.preventDefault();
                });
            }

            // Retour immédiat quand on quitte un champ, effacement quand on corrige
            form.addEventListener('focusout', function (event) {
                if (event.target.matches && !event.target.matches(SKIPPED) && event.target.value !== '') {
                    validateField(event.target);
                }
            });

            form.addEventListener('input', function (event) {
                if (event.target.classList && event.target.classList.contains('invalid')) {
                    validateField(event.target);
                }
            });
        });
    });
})();
