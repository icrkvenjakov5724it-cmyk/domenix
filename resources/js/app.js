import './bootstrap';

import Alpine from 'alpinejs';
import registrationForm from './registrationForm';

window.Alpine = Alpine;

Alpine.data('registrationForm', registrationForm);

Alpine.start();
