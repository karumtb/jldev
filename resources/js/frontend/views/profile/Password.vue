<template>
  <div class="content-heading">
    <div>
      <h3>Change Password</h3>
      <p>Keep your account secure with a strong password.</p>
    </div>
  </div>

  <div class="content-card">
    <form @submit.prevent="savePassword">
      <div class="form-group">
        <label>Current Password</label>
        <input type="password" placeholder="Enter current password" />
      </div>

      <div class="form-group">
        <label>New Password</label>
        <input type="password" placeholder="Enter new password" />
      </div>

      <div class="form-group">
        <label>Confirm New Password</label>
        <input type="password" placeholder="Confirm new password" />
      </div>

      <button type="submit" class="primary-btn">Update Password</button>
    </form>
  </div>
</template>
