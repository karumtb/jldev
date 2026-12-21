/**
 * _nav.js - Sidebar Navigation Configuration
 */

import { cilSpeedometer, cilTags, cilFolderOpen, cilApplications, cilOptions, cilBasket, cilCart, cilLockLocked } from '@coreui/icons';

export default [
  {
    component: 'CNavItem',
    name: 'Dashboard',
    to: '/admin/dashboard',
    icon: cilSpeedometer,
  },
  {
    component: 'CNavItem',
    name: 'Brand',
    to: '/admin/master/brand',
    icon: cilTags,
  },
  {
    component: 'CNavItem',
    name: 'Category',
    to: '/admin/master/category',
    icon: cilFolderOpen,
  },
  {
    component: 'CNavItem',
    name: 'Product Type',
    to: '/admin/master/product-type',
    icon: cilApplications,
  },
  {
    component: 'CNavItem',
    name: 'Product Attribute',
    to: '/admin/master/product-attribute',
    icon: cilOptions,
  },
  {
    component: 'CNavItem',
    name: 'Product',
    to: '/admin/product',
    icon: cilBasket,
  },
  {
    component: 'CNavItem',
    name: 'Order',
    to: '/admin/order',
    icon: cilCart,
  },
  {
    component: 'CNavItem',
    name: 'Change Password',
    to: '/admin/change-password',
    icon: cilLockLocked,
  },
];
