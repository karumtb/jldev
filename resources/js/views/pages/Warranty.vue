<template>
  <div class="warranty-page">

    <div class="container warranty-container">

      <div class="page-title">
        <h2>Warranty</h2>
      </div>

      <div class="row">

        <div class="col-lg-6 mb-4">

          <div class="warranty-card">

            <div class="card-header registration">
              Do Your Registration Here
            </div>

            <div class="card-body">

              <p>
                Register your product to activate warranty.
              </p>

              <button
                class="btn btn-registration"
                @click="router.push('/pages/warranty-registration')"
              >
                Registration Here
              </button>

            </div>

          </div>

        </div>

        <div class="col-lg-6 mb-4">

          <div class="warranty-card">

            <div class="card-header claim">
              Register Your Claim
            </div>

            <div class="card-body">

              <p>
                Already registered? Submit your claim.
              </p>

              <button
                class="btn btn-claim"
                @click="router.push('/pages/warranty-claim')"
              >
                Register Claim
              </button>

            </div>

          </div>

        </div>

      </div>

    </div>

  </div>
</template>

<script setup>
import { useRouter } from 'vue-router'

const router = useRouter()
</script>

<style scoped src="@/assets/warranty.css"></style>
