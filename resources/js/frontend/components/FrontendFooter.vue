<template>
  <footer>
    <div class="container">
      <div class="footer_border">
        <div class="row">
          <div class="col-xxl-4 col-xl-4 col-lg-4 col-md-6 col-sm-12">
            <div class="footerLogo_section">
              <a class="footer_logo" href="javascript:void(0)"><img alt="" src="/frontend-assets/Logo/footer_logo.png" /></a>
              <h3>JL INDUSTRIAL SUPPLY</h3>
              <p>
                Manufacturer and distributor of abrasives, power tools, welding equipment, and safety gear. One account, one invoice,
                whatever the job needs.
              </p>
            </div>
          </div>
          <div class="col-xxl-2 col-xl-2 col-lg-2 col-md-6 col-sm-12">
            <div class="footerText_section">
              <h3>SHOP</h3>
              <ul>
                <li><router-link to="/product/1">Abrasives</router-link></li>
                <li><a href="javascript:void(0)">Power Tools</a></li>
                <li><a href="javascript:void(0)">Welding &amp; Accessories</a></li>
                <li><a href="javascript:void(0)">Safety &amp; PPE</a></li>
              </ul>
            </div>
          </div>
          <div class="col-xxl-2 col-xl-2 col-lg-2 col-md-6 col-sm-12">
            <div class="footerText_section">
              <h3>ACCOUNT</h3>
              <ul>
                <li><router-link to="/sign-in">Sign In</router-link></li>
                <li><router-link to="/create-account">Create Account</router-link></li>
                <li><router-link to="/rfq-list">RFQ List</router-link></li>
                <li><a href="javascript:void(0)">Track an Order</a></li>
              </ul>
            </div>
          </div>
          <div class="col-xxl-2 col-xl-2 col-lg-2 col-md-6 col-sm-12">
            <div class="footerText_section">
              <h3>COMPANY</h3>
              <ul>
                <li><router-link to="/about-us">About Us</router-link></li>
                <li><router-link to="/contact-us">Contact</router-link></li>
                <li><a href="javascript:void(0)">Become a Distributor</a></li>
                <li><a href="javascript:void(0)">Careers</a></li>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        <p>© 2026 JL Industrial Supply. All rights reserved.</p>
        <div class="footer-links">
          <a href="privacy-policy.html">Privacy Policy</a>
          <a href="terms-of-use.html">Terms of Use</a>
        </div>
      </div>
    </div>
  </footer>
</template>

<script setup></script>
