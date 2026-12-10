<template>
  <div class="frontend-wrapper">
    <FrontendHeader />
    <main>
      <router-view />
    </main>
    <FrontendFooter />
  </div>
</template>

<script setup>
import FrontendHeader from '../components/FrontendHeader.vue';
import FrontendFooter from '../components/FrontendFooter.vue';
</script>
