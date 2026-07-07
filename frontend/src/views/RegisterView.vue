<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const name = ref('')
const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

const authStore = useAuthStore()
const router = useRouter()

async function handleRegister() {
    error.value = ''
    loading.value = true
    try {
        await authStore.register({ name: name.value, email: email.value, password: password.value })
        router.push('/')
    } catch (err) {
        error.value = err.response?.data?.errors
        ? Object.values(err.response.data.errors).flat().join(', ')
        : 'Register gagal'
    } finally {
        loading.value = false
    }
}
</script>

<template>
  <div class="auth-container">
    <h2>Register</h2>
    <form @submit.prevent="handleRegister">
      <input v-model="name" type="text" placeholder="Nama" required />
      <input v-model="email" type="email" placeholder="Email" required />
      <input v-model="password" type="password" placeholder="Password (min 6 karakter)" required />
      <p v-if="error" class="error">{{ error }}</p>
      <button type="submit" :disabled="loading">{{ loading ? 'Loading...' : 'Register' }}</button>
    </form>
    <p>Sudah punya akun? <router-link to="/login">Login</router-link></p>
  </div>
</template>

<style scoped>
    .auth-container {
        max-width: 400px;
        margin: 80px auto;
        padding: 24px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    input {
        display: block;
        width: 100%;
        padding: 10px;
        margin-bottom: 12px;
        box-sizing: border-box;
    }
    button {
        width: 100%;
        padding: 10px;
        background: #4f46e5;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }
    .error { 
        color: red; 
        font-size: 14px; 
    }
</style>