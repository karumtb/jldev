/**
 * _nav.js - Sidebar Navigation Configuration
 *
 * This file defines the structure and content of the sidebar navigation menu.
 * The navigation is rendered by AppSidebar component using CoreUI nav components.
 *
 * Navigation item types:
 * - CNavItem: Single navigation link
 * - CNavGroup: Expandable group of navigation items
 * - CNavTitle: Section title/divider
 *
 * Each item can have:
 * - component: CoreUI component type ('CNavItem', 'CNavGroup', 'CNavTitle')
 * - name: Display text
 * - to: Vue Router path (for CNavItem)
 * - icon: CoreUI icon name (from @coreui/icons)
 * - badge: Optional badge with color and text
 * - items: Array of child items (for CNavGroup)
 * - href: External link URL
 * - external: Boolean for external links
 *
 * @type {Array<Object>}
 */

import { cilSpeedometer, cilMenu, cilLockLocked } from "@coreui/icons";

export default [
    {
        component: "CNavItem",
        name: "Dashboard",
        to: "/admin/dashboard",
        icon: cilSpeedometer,
        badge: {
            color: "primary",
        },
    },
    {
        component: "CNavItem",
        name: "Brand",
        to: "/admin/master/brand",
        icon: cilSpeedometer,
        badge: {
            color: "primary",
        },
    },
    {
        component: "CNavItem",
        name: "Category",
        to: "/admin/master/category",
        icon: cilSpeedometer,
        badge: {
            color: "primary",
        },
    },
    {
        component: "CNavItem",
        name: "Product Type",
        to: "/admin/master/product-type",
        icon: cilSpeedometer,
        badge: {
            color: "primary",
        },
    },
     {
        component: "CNavItem",
        name: "Product Attribute",
        to: "/admin/master/product-attribute",
        icon: cilSpeedometer,
        badge: {
            color: "primary",
        },
    },
     {
        component: "CNavItem",
        name: "Product",
        to: "/admin/product",
        icon: cilSpeedometer,
        badge: {
            color: "primary",
        },
    },
];
