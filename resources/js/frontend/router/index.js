import { createRouter, createWebHistory } from 'vue-router';

import FrontendLayout from '../layouts/FrontendLayout.vue';
import { setRedirectUrl } from './authRedirect';
const routes = [
  {
    path: '/',
    component: FrontendLayout,
    children: [
      { path: '', name: 'frontend-home', component: () => import('../views/Home.vue') },
      { path: 'about-us', name: 'frontend-about', component: () => import('../views/AboutUs.vue') },
      { path: 'contact-us', name: 'frontend-contact', component: () => import('../views/ContactUs.vue') },
      { path: 'products', name: 'frontend-products', component: () => import('../views/ProductList.vue') },
      { path: 'product/:slug', name: 'frontend-product-detail', component: () => import('../views/ProductDetail.vue') },
      { path: 'sign-in', name: 'frontend-sign-in', component: () => import('../views/SignIn.vue') },
      { path: 'create-account', name: 'frontend-create-account', component: () => import('../views/CreateAccount.vue') },
      { path: 'rfq-list', name: 'frontend-rfq-list', component: () => import('../views/Cart.vue') },
      {
        path: 'checkout',
        name: 'frontend-checkout',
        component: () => import('../views/Checkout.vue'),
        meta: {
          requiresAuth: true,
        },
      },
      {
        path: 'profile',
        name: 'profile',
        component: () => import('../views/profile/Profile.vue'),
        meta: {
          requiresAuth: true,
        },
      },
      {
        path: 'order/:id',
        name: 'orderDetail',
        component: () => import('../views/profile/OrderDetails.vue'),
        meta: {
          requiresAuth: true,
        },
      },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
  // Frontend owns the root website URL. Admin remains on its existing /admin routes.
  history: createWebHistory('/'),
  routes,
  scrollBehavior() {
    return { top: 0 };
  },
});
router.beforeEach((to) => {
  const token = localStorage.getItem('auth_token');

  if (to.matched.some((route) => route.meta.requiresAuth) && !token) {
    setRedirectUrl(to.fullPath);

    return { name: 'frontend-sign-in' }; // Use your actual login route name
  }

  return true;
});
export default router;
