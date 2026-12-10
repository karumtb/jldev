<template>
  <div class="frontend-page frontend-sign-in">
    <section class="sign-in_section">
<div class="container">
<div class="row sign-in_middel">
<div class="col-xxl-6 col-xl-6 col-lg-8 col-md-12 col-sm-12">
<form action="" class="sign-in">
<div class="from_list">
<h6>ACCOUNT SIGN IN</h6>
<h2>Welcome Back</h2>
<p>Sign in for account pricing, RFQ history, and order tracking.</p>
<div>
<label for="email-address">EMAIL ADDRESS</label>
<input id="email-address" placeholder="" required="" type="email"/>
</div>
<div>
<label for="password">PASSWORD</label>
<input id="password" placeholder="" required="" type="password"/>
</div>
<div class="forgot-password">
<a class="Forgot" href="javascript:void(0)">Forgot password?</a>
</div>
<div>
<button class="sign_bt" href="javascript:void(0)" type="submit">SIGN IN</button>
</div>
<h4>NEW HERE?</h4>
<a class="create" href="create-an-account.html">CREATE AN ACCOUNT</a>
</div>
</form>
</div>
</div>
</div>
</section>
  </div>
</template>

<script setup>
import { reactive } from 'vue';

const form = reactive({
  email: '',
  password: '',
});

const submitLogin = () => {
  // Connect your login API here.
  console.log('Login form:', { ...form });
};
</script>
