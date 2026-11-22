import axios from 'axios';
window.axios = axios;

// يعرّف طلبات Axios كطلبات AJAX لتتعرف عليها استجابات الخادم.
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
