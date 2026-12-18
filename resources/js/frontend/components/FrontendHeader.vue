<script setup>
import MegaMenu from 'primevue/megamenu';
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'vue-toastification';

import api from '@/services/axios';
import { loadingStore } from '@/services/loading';
import { useCartStore } from '@/stores/cartStore';

const router = useRouter();
const toast = useToast();

const loading = computed(() => loadingStore.loading);

const { cartState, fetchCart } = useCartStore();
import AutoComplete from 'primevue/autocomplete';
import { useGlobalSearch } from '@/composables/useGlobalSearch';
const { searchQuery, suggestions, searchloader, onSearch, clearSearch, closeSuggestions } = useGlobalSearch();
// --------------------------------------------------
// AUTHENTICATION
// --------------------------------------------------

const isAuthenticated = ref(false);

const checkAuth = () => {
  isAuthenticated.value = !!localStorage.getItem('auth_token');
  fetchCart();
};

const logout = async () => {
  try {
    // Remove authentication details
    localStorage.removeItem('auth_token');
    localStorage.removeItem('auth_user');

    // Update header immediately
    isAuthenticated.value = false;

    // Notify other components
    window.dispatchEvent(new Event('auth-changed'));

    toast.success('You have been logged out successfully.');

    await router.replace('/sign-in');
  } catch (error) {
    console.error('Logout error:', error);
    toast.error('Unable to logout. Please try again.');
  }
};

// --------------------------------------------------
// MEGA MENU
// --------------------------------------------------

const items = ref([]);

const COLUMN_COUNT = 4;

const toRoute = (slug) => ({
  path: '/products',
  query: { category: slug },
});

const mapNode = (node) => {
  const mapped = {
    label: node.label,
    slug: node.slug,
    route: toRoute(node.slug),
  };

  if (node.items?.length) {
    mapped.items = node.items.map(mapNode);
  }

  return mapped;
};

// PrimeVue renders group headings as plain text, so a group without
// children gets its own link to stay reachable.
const mapGroup = (node) => {
  const group = mapNode(node);

  if (!group.items) {
    group.items = [{ label: `View ${node.label}`, slug: node.slug, route: toRoute(node.slug) }];
  }

  return group;
};

const formatMegaMenuCategories = (categories = []) => {
  return categories.map((category) => {
    const root = {
      label: category.label,
      slug: category.slug,
      route: toRoute(category.slug),
      root: true, // used in the #item slot to detect top-level items
    };

    if (!category.items?.length) {
      return root;
    }

    const groups = [
      {
        label: category.label,
        items: [
          {
            label: `All ${category.label}`,
            slug: category.slug,
            route: toRoute(category.slug),
          },
        ],
      },
      ...category.items.flat().map(mapGroup),
    ];

    const perColumn = Math.ceil(groups.length / COLUMN_COUNT);
    const columns = [];

    for (let i = 0; i < groups.length; i += perColumn) {
      columns.push(groups.slice(i, i + perColumn));
    }

    return {
      ...root,
      items: columns,
    };
  });
};

// --------------------------------------------------
// FETCH CATEGORIES
// --------------------------------------------------

const getCategories = async () => {
  try {
    const response = await api.post('/home');

    if (response.data && response.data.status === true) {
      items.value = formatMegaMenuCategories(response.data.data?.categories || []);
    } else {
      items.value = [];
      console.error('Unable to fetch categories.');
    }
  } catch (error) {
    items.value = [];
    console.error('Categories API error:', error);
  }
};
const selectSearchItem = (event) => {
  const item = event.value;

  clearSearch();

  switch (item.type) {
    // Product Details
    case 'product':
      router.push(`/product/${item.slug}`);
      break;

    // Category Listing
    case 'category':
      router.push({
        path: '/products',
        query: {
          category: item.slug,
        },
      });
      break;

    // Brand Listing
    case 'brand':
      router.push({
        path: '/products',
        query: {
          brand: item.slug,
        },
      });
      break;

    default:
      console.warn('Unknown search result type:', item.type);
  }
};
// --------------------------------------------------
// LIFECYCLE
// --------------------------------------------------

onMounted(() => {
  checkAuth();
  window.addEventListener('auth-changed', checkAuth);
  window.addEventListener('storage', checkAuth);
  window.addEventListener('auth-logout', logout);
  getCategories();
  fetchCart();
});

onUnmounted(() => {
  window.removeEventListener('auth-changed', checkAuth);
  window.removeEventListener('storage', checkAuth);
  window.removeEventListener('auth-logout');
});
</script>

<template>
  <header>
    <!-- TOP HEADER -->
    <div class="top-header">
      <div class="container">
        <div class="row">
          <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-12 col-sm-12">
            <div class="helpBox">
              <div>
                <a href="tel:+14899666331"> Mon–Fri, 7AM–6PM · (+1) 48996-66331 </a>
              </div>

              <div class="line"></div>

              <div>
                <a href="javascript:void(0)">Help &amp; Support</a>
              </div>
            </div>
          </div>

          <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-12 col-sm-12">
            <div class="user-details">
              <a href="javascript:void(0)">Become a Distributor</a>

              <div class="line"></div>

              <!-- LOGGED OUT -->
              <template v-if="!isAuthenticated">
                <router-link to="/sign-in"> Sign In </router-link>

                <div class="line"></div>

                <router-link to="/create-account"> Create Account </router-link>
              </template>

              <!-- LOGGED IN -->
              <template v-else>
                <button type="button" class="header-logout-btn" @click="logout">
                  <i class="pi pi-sign-out"></i>
                  Logout
                </button>
              </template>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- MAIN NAVIGATION HEADER -->
    <div class="navication-header">
      <div class="container">
        <div class="row">
          <!-- LOGO AND NAVIGATION -->
          <div class="col-xxl-3 col-xl-3 col-lg-3">
            <div class="logo-section">
              <router-link to="/">
                <img alt="JL Industrial Supply" src="/frontend-assets/Logo/JL-Industrial-logo.png" />
              </router-link>

              <nav>
                <ul>
                  <li>
                    <router-link to="/products">
                      SHOP
                      <svg fill="none" height="6" viewBox="0 0 10 6" width="10" xmlns="http://www.w3.org/2000/svg">
                        <path
                          d="M1 0.999999L5 5L9 1"
                          stroke="#1F1F1F"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"></path>
                      </svg>
                    </router-link>
                  </li>

                  <li>
                    <router-link to="/about-us">ABOUT</router-link>
                  </li>
                </ul>
              </nav>
            </div>
          </div>

          <!-- SEARCH AND USER DETAILS -->
          <div class="col-xxl-9 col-xl-9 col-lg-9 d-lg-block d-none">
            <div class="user-section">
              <!-- SEARCH -->
              <div class="contact-details">
                <form class="Search-ber" @submit.prevent="searchAll">
                  <svg class="search-input-icon" fill="none" height="18" viewBox="0 0 18 18" width="18" xmlns="http://www.w3.org/2000/svg">
                    <path
                      d="M7.875 1.5C4.355 1.5 1.5 4.355 1.5 7.875s2.855 6.375 6.375 6.375 6.375-2.855 6.375-6.375S11.395 1.5 7.875 1.5ZM12 12l3.75 3.75"
                      stroke="#8C8C8C"
                      stroke-width="1.5"
                      stroke-linecap="round" />
                  </svg>

                  <AutoComplete
                    v-model="searchQuery"
                    :suggestions="suggestions"
                    optionLabel="name"
                    placeholder="Search by part #, brand, or keyword"
                    :loading="searchloader"
                    :minLength="2"
                    :delay="0"
                    :forceSelection="false"
                    @complete="onSearch($event.query)"
                    @option-select="selectSearchItem"
                    class="w-100"
                    inputClass="w-100" />

                  <button v-if="searchQuery" type="button" class="search-clear" @click="clearSearch">
                    <i class="pi pi-times"></i>
                  </button>
                </form>
              </div>

              <!-- ACCOUNT AND RFQ -->
              <div class="user_details">
                <div class="user_detail">
                  <!-- ACCOUNT -->
                  <router-link to="/profile">
                    <div class="head-icon">
                      <svg fill="none" height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg">
                        <path
                          d="M12 13C14.7614 13 17 10.7614 17 8C17 5.23858 14.7614 3 12 3C9.23858 3 7 5.23858 7 8C7 10.7614 9.23858 13 12 13Z"
                          stroke="#1F1F1F"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"></path>

                        <path
                          d="M20 21C20 18.8783 19.1571 16.8434 17.6569 15.3431C16.1566 13.8429 14.1217 13 12 13C9.87827 13 7.84344 13.8429 6.34315 15.3431C4.84285 16.8434 4 18.8783 4 21"
                          stroke="#1F1F1F"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"></path>
                      </svg>
                    </div>

                    <div class="accnt-text">ACCOUNT</div>
                  </router-link>

                  <!-- RFQ LIST -->
                  <router-link to="/rfq-list">
                    <div class="head-icon">
                      <svg fill="none" height="16" viewBox="0 0 18 16" width="18" xmlns="http://www.w3.org/2000/svg">
                        <path
                          d="M5.5 16C6.32843 16 7 15.3284 7 14.5C7 13.6716 6.32843 13 5.5 13C4.67157 13 4 13.6716 4 14.5C4 15.3284 4.67157 16 5.5 16Z"
                          fill="#1F1F1F"></path>

                        <path
                          d="M14.5 16C15.3284 16 16 15.3284 16 14.5C16 13.6716 15.3284 13 14.5 13C13.6716 13 13 13.6716 13 14.5Z"
                          fill="#1F1F1F"></path>

                        <path
                          d="M1 1H3L3.6 4M3.6 4L5 11H15L17 4H3.6Z"
                          stroke="#1F1F1F"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="2"></path>
                      </svg>
                    </div>

                    <div class="accnt-text">RFQ LIST ({{ cartState.cartCount }})</div>
                  </router-link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- MEGA MENU -->
    <div class="tab megamenu-wrp">
      <div class="container">
        <div class="row">
          <div class="user-section">
            <!-- SEARCH -->
            <div class="contact-details">
              <form class="Search-ber" @submit.prevent>
                <svg fill="none" height="18" viewBox="0 0 18 18" width="18" xmlns="http://www.w3.org/2000/svg">
                  <path
                    clip-rule="evenodd"
                    d="M7.87501 1.5C6.85845 1.50009 5.85666 1.74327 4.9532 2.20927C4.04974 2.67527 3.27083 3.35056 2.68143 4.17882C2.09204 5.00707 1.70926 5.96426 1.56504 6.97053C1.42081 7.97681 1.51932 9.00298 1.85234 9.96344C2.18536 10.9239 2.74324 11.7908 3.47943 12.4918C4.21563 13.1928 5.10879 13.7076 6.08439 13.9932C7.06 14.2788 8.08976 14.327 9.08777 14.1337C10.0858 13.9404 11.0231 13.5112 11.8215 12.882L14.5605 15.621C14.702 15.7576 14.8914 15.8332 15.0881 15.8315C15.2847 15.8298 15.4728 15.7509 15.6119 15.6119C15.7509 15.4728 15.8298 15.2847 15.8315 15.0881C15.8332 14.8914 15.7576 14.702 15.621 14.5605L12.882 11.8215C13.623 10.8815 14.0844 9.7518 14.2133 8.56179C14.3423 7.37179 14.1336 6.16952 13.6112 5.09257C13.0887 4.01562 12.2737 3.10752 11.2592 2.47217C10.2448 1.83683 9.07198 1.49992 7.87501 1.5ZM3.00001 7.875C3.00001 6.58207 3.51362 5.34209 4.42786 4.42785C5.3421 3.51361 6.58208 3 7.87501 3C9.16794 3 10.4079 3.51361 11.3222 4.42785C12.2364 5.34209 12.75 6.58207 12.75 7.875C12.75 9.16793 12.2364 10.4079 11.3222 11.3221C10.4079 12.2364 9.16794 12.75 7.87501 12.75C6.58208 12.75 5.3421 12.2364 4.42786 12.2364C3.51362 12.4079 3.00001 7.875 3.00001 7.875Z"
                    fill="#8C8C8C"
                    fill-rule="evenodd"></path>
                </svg>

                <input placeholder="Search by part #, brand, or keyword" type="text" />
              </form>
            </div>

            <!-- ACCOUNT AND RFQ -->
            <div class="user_details">
              <div class="user_detail">
                <!-- ACCOUNT -->
                <router-link to="/create-account">
                  <div class="head-icon">
                    <svg fill="none" height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg">
                      <path
                        d="M12 13C14.7614 13 17 10.7614 17 8C17 5.23858 14.7614 3 12 3C9.23858 3 7 5.23858 7 8C7 10.7614 9.23858 13 12 13Z"
                        stroke="#1F1F1F"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"></path>

                      <path
                        d="M20 21C20 18.8783 19.1571 16.8434 17.6569 15.3431C16.1566 13.8429 14.1217 13 12 13C9.87827 13 7.84344 13.8429 6.34315 15.3431C4.84285 16.8434 4 18.8783 4 21"
                        stroke="#1F1F1F"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"></path>
                    </svg>
                  </div>

                  <div class="accnt-text">ACCOUNT</div>
                </router-link>

                <!-- RFQ LIST -->
                <router-link to="/rfq-list">
                  <div class="head-icon">
                    <svg fill="none" height="16" viewBox="0 0 18 16" width="18" xmlns="http://www.w3.org/2000/svg">
                      <path
                        d="M5.5 16C6.32843 16 7 15.3284 7 14.5C7 13.6716 6.32843 13 5.5 13C4.67157 13 4 13.6716 4 14.5C4 15.3284 4.67157 16 5.5 16Z"
                        fill="#1F1F1F"></path>

                      <path
                        d="M14.5 16C15.3284 16 16 15.3284 16 14.5C16 13.6716 15.3284 13 14.5 13C13.6716 13 13 13.6716 13 14.5Z"
                        fill="#1F1F1F"></path>

                      <path
                        d="M1 1H3L3.6 4M3.6 4L5 11H15L17 4H3.6Z"
                        stroke="#1F1F1F"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"></path>
                    </svg>
                  </div>

                  <div class="accnt-text">RFQ LIST ({{ cartState.cartCount }})</div>
                </router-link>
              </div>
            </div>
          </div>

          <!-- mouseenter is blocked so menus open and switch on click only -->
          <MegaMenu :model="items" orientation="horizontal" class="category-megamenu" @mouseenter.capture.stop>
            <template #item="{ item, hasSubmenu }">
              <a v-if="item.root && hasSubmenu" class="p-megamenu-item-link">
                <span>{{ item.label }}</span>
                <i class="pi pi-angle-down ml-2"></i>
              </a>

              <router-link v-else :to="item.route" custom v-slot="{ href, navigate, isExactActive }">
                <a :href="href" class="p-megamenu-item-link" :class="{ 'is-active': isExactActive }" @click="navigate">
                  <span>{{ item.label }}</span>
                </a>
              </router-link>
            </template>
          </MegaMenu>
        </div>
      </div>
    </div>
  </header>
</template>

<style scoped>
/* LOGOUT BUTTON */

.header-logout-btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 0;
  border: none;
  background: transparent;
  color: #1f1f1f;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s ease;
}

.header-logout-btn:hover {
  color: #1f7a4d;
}

.header-logout-btn i {
  font-size: 15px;
}

/* ================================
   MAIN MEGA MENU
================================ */

.category-megamenu {
  position: relative;
  width: 100%;
  border: none !important;
  border-radius: 0 !important;
  background: transparent !important;
  padding: 0 !important;
}

/* Root navigation */
.category-megamenu :deep(.p-megamenu-root-list) {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 0;
  margin: 0;
  list-style: none;
}

.category-megamenu :deep(.p-megamenu-root-list > .p-menuitem) {
  position: static;
}

.category-megamenu :deep(.p-megamenu-item-link),
.category-megamenu :deep(.p-menuitem-link) {
  display: flex;
  align-items: center;
  text-decoration: none;
  font-size: 13px;
  font-weight: 600;
  transition: all 0.2s ease;
}

.category-megamenu :deep(.p-megamenu-root-list > .p-menuitem > .p-menuitem-link) {
  padding: 14px 0;
}

/* ================================
   MEGA MENU DROPDOWN PANEL
================================ */

.category-megamenu :deep(.p-megamenu-panel) {
  position: absolute !important;
  top: 100% !important;
  left: 0 !important;
  right: 0 !important;
  width: 100% !important;
  min-width: 100% !important;
  box-sizing: border-box;
  border: 1px solid #e9e9e9 !important;
  border-radius: 0 0 8px 8px !important;
  padding: 28px 32px !important;
  margin: 0 !important;
  box-shadow: 0 8px 22px rgba(0, 0, 0, 0.09) !important;
  z-index: 9999;
}

/* ================================
   FOUR EQUAL COLUMNS
================================ */

.category-megamenu :deep(.p-megamenu-grid) {
  display: grid !important;
  grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
  gap: 24px !important;
  width: 100% !important;
  margin: 0 !important;
}

.category-megamenu :deep(.p-megamenu-grid > div) {
  width: 100% !important;
  min-width: 0 !important;
  padding: 0 !important;
  flex: none !important;
}

/* Each column */
.category-megamenu :deep(.p-megamenu-submenu) {
  width: 100%;
  min-width: 0 !important;
  padding: 0 !important;
  margin: 0 0 10px !important;
  list-style: none !important;
}

/* ================================
   CATEGORY HEADINGS
================================ */

.category-megamenu :deep(.p-megamenu-submenu-header) {
  padding: 0 0 12px 0 !important;
  margin: 0 0 10px 0 !important;
  font-size: 15px !important;
  font-weight: 700 !important;
  line-height: 1.5 !important;
  white-space: normal;
}

/* ================================
   SUBCATEGORY LINKS
================================ */

.category-megamenu :deep(.p-megamenu-submenu .p-menuitem) {
  margin: 0 0 8px 0 !important;
  padding: 0 !important;
}

.category-megamenu :deep(.p-megamenu-submenu .p-menuitem-link) {
  display: block !important;
  padding: 5px 0 !important;
  font-size: 14px !important;
  font-weight: 400 !important;
  line-height: 1.5 !important;
  text-decoration: none !important;
  white-space: normal;
  overflow-wrap: break-word;
  transition: all 0.2s ease;
}

/* Remove unnecessary submenu arrows */
.category-megamenu :deep(.p-submenu-icon) {
  font-size: 11px;
}

/* ================================
   RESPONSIVE
================================ */

@media (max-width: 991px) {
  .category-megamenu :deep(.p-megamenu-panel) {
    padding: 20px !important;
  }

  .category-megamenu :deep(.p-megamenu-grid) {
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    gap: 20px !important;
  }
}

@media (max-width: 575px) {
  .category-megamenu :deep(.p-megamenu-grid) {
    grid-template-columns: 1fr !important;
    gap: 16px !important;
  }

  .category-megamenu :deep(.p-megamenu-panel) {
    padding: 16px !important;
  }
}
</style>
