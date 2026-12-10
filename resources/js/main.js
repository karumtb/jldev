/**
 * main.js - Application Entry Point
 */

import { createApp } from 'vue';
import { createPinia } from 'pinia';

// Application
import App from './App.vue';
import router from './router';

// PrimeVue 4
import PrimeVue from 'primevue/config';
import Aura from '@primeuix/themes/aura';
import 'primeicons/primeicons.css';

// CoreUI
import CoreuiVue from '@coreui/vue';
import CIcon from '@coreui/icons-vue';
import { iconsSet as icons } from '@/assets/icons';

// Documentation components
import DocsComponents from '@/components/DocsComponents';
import DocsExample from '@/components/DocsExample';
import DocsIcons from '@/components/DocsIcons';

// Quill Editor
import { QuillEditor } from '@vueup/vue-quill';
import '@vueup/vue-quill/dist/vue-quill.snow.css';

// Toastification
import Toast from 'vue-toastification';
import 'vue-toastification/dist/index.css';

// Global CSS
import './assets/common.css';

// Create Vue application
const app = createApp(App);

// 1. Pinia
app.use(createPinia());

// 2. PrimeVue
app.use(PrimeVue, {
  theme: {
    preset: Aura,
  },
});

// 3. CoreUI
app.use(CoreuiVue);

// 4. Toastification
app.use(Toast);

// 5. Global components
app.component('CIcon', CIcon);
app.component('QuillEditor', QuillEditor);

// 6. Router
app.use(router);

// 7. Mount application after router is ready
router.isReady().then(() => {
  app.mount('#app');
});
