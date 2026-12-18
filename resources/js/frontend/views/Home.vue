<template>
  <div class="frontend-page frontend-home">
    <!-- Hero Section -->
    <section class="fast-banner">
      <Swiper
        id="slider"
        class="mySlider"
        :modules="modules"
        :slides-per-view="1"
        :loop="true"
        effect="fade"
        :fade-effect="{ crossFade: true }"
        :speed="3000"
        :pagination="{ clickable: true }"
        :navigation="true"
        :autoplay="{
          delay: 2000,
          disableOnInteraction: false,
        }">
        <SwiperSlide v-for="(slide, index) in slides" :key="index">
          <div :class="slide.bannerClass">
            <div class="container">
              <div class="row">
                <div class="col-xxl-6 col-xl-6 col-lg-8">
                  <div class="heroSection_text">
                    <component :is="index === 0 ? 'h1' : 'h2'">
                      {{ slide.title }}
                    </component>
                    <p>{{ slide.description }}</p>
                    <div class="heroSecton_bt_n">
                      <a :href="slide.primaryLink"> <i class="pi pi-globe"></i> {{ slide.primaryBtnText }} </a>
                      <a :href="slide.secondaryLink"> <i class="pi pi-headphones"></i> {{ slide.secondaryBtnText }} </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </SwiperSlide>
      </Swiper>
    </section>

    <!-- Product Section -->
    <section class="SHOP-CATEGORY">
      <div class="container">
        <div class="row">
          <div class="SHOPBYstartCATEGORY-text">
            <h6>SHOP BY PRODUCT</h6>
            <h2>Find What You Need, Not What We Feel Like Showing You</h2>
            <p>Three categories, real filters, no guessing games.</p>
          </div>
        </div>

        <div class="row gy-4 gx-3">
          <!-- Loading -->
          <div v-if="loading" class="col-12 text-center py-5">
            <p>Loading products...</p>
          </div>

          <!-- Products -->
          <template v-else-if="products.length">
            <div v-for="product in products" :key="product.id" class="col-xxl-3 col-xl-3 col-lg-3 col-md-6 col-sm-6">
              <div class="shop-box">
                <router-link :to="`/product/${product.slug}`" class="product-image-link">
                  <img :src="product.featured_image_preview || fallbackImage" :alt="product.name" @error="handleProductImageError" />
                </router-link>

                <div>
                  <h3>{{ product.name }}</h3>

                  <router-link :to="`/product/${product.slug}`" class="theme-btn"
                    ><span><i class="pi pi-shopping-bag"></i></span> VISIT PRODUCT
                  </router-link>
                </div>
              </div>
            </div>
          </template>

          <!-- No Products -->
          <div v-else class="col-12 text-center py-5">
            <p>No products available.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Buyer Section -->
    <section class="Buyer-us">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-12 col-sm-12">
            <div class="Buyer-us_text">
              <h6>WHY CONTRACTORS CHOOSE JL INDUSTRIAL SUPPLY</h6>
              <h2>Here's Why Buyers Switch To Us, And Why They Stay</h2>
            </div>

            <div class="product-support-home">
              <div>
                <a class="theme-btn" href=""> <i class="pi pi-headphones"></i> Product Sourcing and technical support </a>
              </div>
            </div>
          </div>

          <div class="col-xxl-5 col-xl-6 col-lg-6 col-md-12 col-sm-12">
            <div class="buyer-img">
              <img alt="" src="/frontend-assets/image/gcm.jpg" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Brand Slider -->
    <!-- Brand Slider -->
    <section class="brand-slider pb-0">
      <div class="container">
        <div class="brand-text">
          <h6>OUR PARTNERS</h6>
          <h2>Brands We Have Worked With</h2>
        </div>
      </div>

      <div class="slideMain">
        <Swiper
          class="marquee-swiper"
          :modules="marqueeModules"
          :slides-per-view="'auto'"
          :space-between="60"
          :loop="true"
          :speed="5000"
          :allow-touch-move="false"
          :free-mode="{
            enabled: true,
            momentum: false,
          }"
          :autoplay="{
            delay: 0,
            disableOnInteraction: false,
            pauseOnMouseEnter: false,
          }"
          :loop-additional-slides="brandLogos.length"
          :observer="true"
          :observe-parents="true">
          <SwiperSlide v-for="(logo, index) in marqueeLogos" :key="index">
            <div class="brand-logo-item">
              <img :src="logo" alt="Partner brand" loading="lazy" />
            </div>
          </SwiperSlide>
        </Swiper>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue';

import { Swiper, SwiperSlide } from 'swiper/vue';
import { Pagination, Navigation, Autoplay, EffectFade, FreeMode } from 'swiper/modules';
import { loadingStore } from '@/services/loading';
import {
  cilPlus,
  cilTrash,
  cilPencil,
  cilSave,
  cilX,
  cilCloudUpload,
  cilImage,
  cilSearch,
  cilReload,
  cilDelete,
  cilCart,
} from '@coreui/icons';

import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import 'swiper/css/effect-fade';

// Existing Axios instance
import api from '@/services/axios';

// Swiper modules
const modules = [Pagination, Autoplay, EffectFade];

// Product data
const products = ref([]);

const loading = computed(() => loadingStore.loading);

const fallbackImage = '/frontend-assets/image/product.png';

// Fetch Home Products API
const getHomeProducts = async () => {
  try {
    const response = await api.post('/home');

    if (response.data && response.data.status === true) {
      products.value = response.data.data?.featuredProducts || [];
    } else {
      products.value = [];
      console.error('Unable to fetch home products.');
    }
  } catch (error) {
    products.value = [];

    console.error('Home products API error:', error);
  } finally {
  }
};

// Image fallback
const handleProductImageError = (event) => {
  event.target.onerror = null;
  event.target.src = fallbackImage;
};

// Fetch products when component loads
onMounted(() => {
  getHomeProducts();
});
const marqueeModules = [Autoplay];

const brandLogos = [
  '/frontend-assets/image/WhatsApp6.png',
  '/frontend-assets/image/WhatsApp1.png',
  '/frontend-assets/image/WhatsApp2.png',
  '/frontend-assets/image/WhatsApp3.png',
  '/frontend-assets/image/WhatsApp4.png',
  '/frontend-assets/image/WhatsApp5.png',
  '/frontend-assets/image/WhatsApp6.png',
  '/frontend-assets/image/WhatsApp7.png',
  '/frontend-assets/image/WhatsApp8.png',
  '/frontend-assets/image/WhatsApp9.png',
  '/frontend-assets/image/WhatsApp10.png',
];
// Duplicate logos for continuous scrolling
const marqueeLogos = [...brandLogos, ...brandLogos, ...brandLogos];
// Hero slider data
const slides = ref([
  {
    bannerClass: 'fast-banner1',
    title: 'We Build Part Of Your Order. We Stock The Rest.',
    description:
      'JL Industrial Supply manufactures our own line of abrasives and cutting accessories, and stocks every major brand you already run on — Milwaukee, 3M, Norton, Lincoln, and more. One account. One invoice. One call, whatever the job needs.',
    primaryBtnText: 'BROWSE THE FULL CATALOG',
    primaryLink: '#',
    secondaryBtnText: 'TALK TO A REP',
    secondaryLink: '#',
  },
  {
    bannerClass: 'fast-banner1',
    title: 'We Build Part Of Your Order. We Stock The Rest.',
    description:
      'JL Industrial Supply manufactures our own line of abrasives and cutting accessories, and stocks every major brand you already run on — Milwaukee, 3M, Norton, Lincoln, and more. One account. One invoice. One call, whatever the job needs.',
    primaryBtnText: 'BROWSE THE FULL CATALOG',
    primaryLink: '#',
    secondaryBtnText: 'TALK TO A REP',
    secondaryLink: '#',
  },
  {
    bannerClass: 'fast-banner1',
    title: 'We Build Part Of Your Order. We Stock The Rest.',
    description:
      'JL Industrial Supply manufactures our own line of abrasives and cutting accessories, and stocks every major brand you already run on — Milwaukee, 3M, Norton, Lincoln, and more. One account. One invoice. One call, whatever the job needs.',
    primaryBtnText: 'BROWSE THE FULL CATALOG',
    primaryLink: '#',
    secondaryBtnText: 'TALK TO A REP',
    secondaryLink: '#',
  },
]);
</script>
