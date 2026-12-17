<template>
  <div class="content-heading">
    <div>
      <h3>Account Details</h3>
      <p>Update your personal information.</p>
    </div>
  </div>

  <div class="content-card">
    <form @submit.prevent="saveProfile">
      <div class="form-grid">
        <div class="form-group">
          <label>First Name</label>
          <input type="text" v-model="profile.firstName" />
        </div>

        <div class="form-group">
          <label>Last Name</label>
          <input type="text" v-model="profile.lastName" />
        </div>

        <div class="form-group full-width">
          <label>Display Name</label>
          <input type="text" v-model="profile.displayName" />
        </div>

        <div class="form-group full-width">
          <label>Email Address</label>
          <input type="email" v-model="profile.email" />
        </div>

        <div class="form-group full-width">
          <label>Phone Number</label>
          <input type="tel" v-model="profile.phone" />
        </div>
      </div>

      <button type="submit" class="primary-btn">Save Changes</button>
    </form>
  </div>
</template>
