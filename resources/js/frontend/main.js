import { createApp } from 'vue';
import router from './router';
import App from './App.vue';
import Toast from 'vue-toastification';
import 'vue-toastification/dist/index.css';
// PrimeVue 4
import PrimeVue from 'primevue/config';
import Aura from '@primeuix/themes/aura';
import 'primeicons/primeicons.css';
import CIcon from '@coreui/icons-vue';

const app = createApp(App);

app.use(PrimeVue, {
  theme: {
    preset: Aura,
  },
});
app.component('CIcon', CIcon);

// 4. Toastification
app.use(Toast);
app.use(router);
app.mount('#frontend-app');
