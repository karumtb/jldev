<template>
  <div class="frontend-page frontend-contactus">
    <section class="contact-section">
      <div class="container">
        <div class="Abrasives_text_box arcive mb-0">
          <div class="Abrasives-link">
            <router-link class="active" to="/">Home</router-link>/
            <router-link class="active" to="/contact-us">Contact Us</router-link>
          </div> 
        </div>
      </div> 
      <div class="container">
        <div class="row slide-start">
          <div class="col-xxl-8 col-xl-8 col-lg-8 col-md-12 col-sm-12">
          <div class="get-touch-box">
            <div class="get-touch">
              <span>GET IN TOUCH</span>
            </div>
            <div class="Abrasives_titel mb-4">
              <h2>Talk To A Real Person, Not A Ticket Queue.</h2>
              <p>Call the floor directly, email us, or send an RFQ — whatever's fastest for you.</p>
            </div>
            <form action="" class="message-box">
              <div class="row contact-section_gap">
                <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-6 col-sm-6">
                  <div class="account_detailesBox">
                    <label for="full-name">FULL NAME</label>
                    <input id="full-name" name="text" placeholder="" required="" type="text" />
                  </div>
                </div>
                <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-6 col-sm-6">
                  <div class="account_detailesBox">
                    <label for="email-name">EMAIL</label>
                    <input id="email-name" name="text" placeholder="" required="" type="text" />
                  </div>
                </div>
                <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-6 col-sm-6">
                  <div class="account_detailesBox">
                    <label for="phone-call">PHONE</label>
                    <input id="phone-call" name="text" placeholder="" required="" type="tel" />
                  </div>
                </div>
                <div class="col-xxl-6 col-xl-6 col-lg-6 col-md-6 col-sm-6">
                  <div class="account_detailesBox">
                    <label for="company-name-text">COMPANY</label>
                    <input id="company-name-text" name="text" placeholder="" required="" type="tel" />
                  </div>
                </div>
                <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
                  <div class="account_detailesBox">
                    <label for="contacting">I'M CONTACTING JL ABOUT…</label>
                    <input id="contacting" name="text" placeholder="" required="" type="tel" />
                  </div>
                </div>
                <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
                  <div class="account_detailesBox">
                    <label for="message">I'M CONTACTING JL ABOUT…</label>
                    <textarea id="message" name="" rows="7"> </textarea>
                  </div>
                </div>
                <div>
                  <button class="send-message_btn" type="submit">SEND MESSAGE</button>
                </div>
              </div>
            </form>
          </div>
          </div>
          <div class="col-xxl-4 col-xl-4 col-lg-4 col-md-12 col-sm-12">
            <div class="row salesReport_box-gap">
              <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
                <div class="salesReport_box">
                  <h5>Sales &amp; Quotes</h5>
                  <span>(XXX) XXX-XXXX</span>
                  <p>sales@jlindustrialsupply.com</p>
                </div>
              </div>
              <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
                <div class="salesReport_box">
                  <h5>Customer Support</h5>
                  <span>(XXX) XXX-XXXX</span>
                  <p>support@jlindustrialsupply.com</p>
                </div>
              </div>
              <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
                <div class="salesReport_box">
                  <h5>Become A Distributor</h5>
                  <span>(XXX) XXX-XXXX</span>
                  <p>partners@jlindustrialsupply.com</p>
                </div>
              </div>
              <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
                <div class="map-box">
                  <iframe
                    allowfullscreen=""
                    height="220px"
                    loading="lazy"
                    referrerpolicy="strict-origin-when-cross-origin"
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3684.2688330522046!2d88.43315657587195!3d22.569046533099463!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x87ce3a0eee7ac99f%3A0x5fec64b6d4f6234c!2sEHT%20Webaid!5e0!3m2!1sen!2sin!4v1785508911897!5m2!1sen!2sin"
                    style="border: 0"
                    width="100%"></iframe>
                  <div class="map-location-text">
                    <h6>Will-Call &amp; Shipping Address</h6>
                    <p>[Street Address]<br />[City, State ZIP]</p>
                    <h6>Hours</h6>
                    <p>
                      Mon–Fri, 7AM–6PM <br />
                      Sat, 8AM–12PM · Closed Sunday
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
