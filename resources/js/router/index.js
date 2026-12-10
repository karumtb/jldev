import { createRouter, createWebHashHistory,createWebHistory } from 'vue-router'

import DefaultLayout from '@/layouts/DefaultLayout.vue'
import authGuard from './authGuard'

const routes = [

    // =========================
    // ADMIN LOGIN
    // =========================
    {
        path: '/admin',
        redirect: '/pages/login',
    },

    {
        path: '/pages/login',
        name: 'Login',
        component: () => import('@/views/pages/Login.vue'),
    },

    // =========================
    // ADMIN PANEL
    // =========================
    {
        path: '/admin',
        component: DefaultLayout,
        meta: {
            requiresAuth: true,
        },
        children: [
            {
                path: 'dashboard',
                name: 'Dashboard',
                component: () => import('@/views/dashboard/Dashboard.vue'),
            },

            {
                path: 'master/brand',
                name: 'Brand',
                component: () => import('@/views/master/Brand.vue'),
            },

            {
                path: 'master/category',
                name: 'Category',
                component: () => import('@/views/master/Category.vue'),
            },

            {
                path: 'master/product-type',
                name: 'ProductType',
                component: () => import('@/views/master/ProductType.vue'),
            },
            {
                path: 'master/product-attribute',
                name: 'Product Attribute',
                component: () => import('@/views/master/ProductAttribute.vue'),
            },
            {
                path: 'product',
                name: 'Product',
                component: () => import('@/views/product/Product.vue'),
            },
        ],
    },

    // Unknown Vue route
    {
        path: '/:pathMatch(.*)*',
        redirect: '/pages/login',
    },
]

const router = createRouter({
    history: createWebHistory(),
    routes,

    scrollBehavior() {
        return {
            top: 0,
            left: 0,
        }
    },
})
// Auth Guard
router.beforeEach(authGuard)
export default router
