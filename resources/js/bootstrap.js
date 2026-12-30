import * as bootstrap from 'bootstrap';
import axios from 'axios';

// Make Bootstrap's JS (modals, dropdowns, tooltips) available globally.
window.bootstrap = bootstrap;

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
