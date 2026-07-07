<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'

const authStore = useAuthStore()
const events = ref([])
const selectedEvent = ref(null)
const pulling = ref(false)
const result = ref(null)
const errorMsg = ref('')

onMounted(async () => {
    await authStore.fetchProfile()
    const { data } = await api.get('/events')
    events.value = data
    if (data.length > 0) selectedEvent.value = data[0].id
})

async function handlePull() {
    errorMsg.value = ''
    result.value = null
    pulling.value = true

    try {
        const { data } = await api.post(`/gacha/${selectedEvent.value}`)
        result.value = data.data
        authStore.user.coins = data.data.remaining_coins
    } catch (err) {
        errorMsg.value = err.response?.data?.message || 'Gacha gagal dilakukan'
    } finally {
        pulling.value = false
    }
}

async function handleLogout() {
    await authStore.logout()
    window.location.href = '/login'
}
</script>

<template>
    <div class="page">
    <nav class="navbar">
        <div class="nav-links">
            <router-link to="/">Gacha</router-link>
            <router-link to="/profile">Profile</router-link>
            <router-link v-if="authStore.user?.role === 'admin'" to="/admin">Admin</router-link>
        </div>
        <div class="nav-right">
            <span class="coins">💰 {{ authStore.user?.coins ?? 0 }} coins</span>
            <button @click="handleLogout" class="logout-btn">Logout</button>
        </div>
    </nav>

    <div class="content">
        <h2>Gacha Event</h2>

        <select v-model="selectedEvent" class="event-select">
        <option v-for="event in events" :key="event.id" :value="event.id">
            {{ event.name }}
        </option>
        </select>

        <div v-if="selectedEvent" class="items-preview">
            <h4>Item & Drop Rate:</h4>
            <ul>
                <li v-for="item in events.find(e => e.id === selectedEvent)?.items" :key="item.id">
                    {{ item.name }} ({{ item.rarity }}) — {{ item.drop_rate }}%
                </li>
            </ul>
        </div>

        <button class="gacha-btn" @click="handlePull" :disabled="pulling || !selectedEvent">
            {{ pulling ? 'Menarik...' : 'Tarik Gacha (10 coins)' }}
        </button>

        <p v-if="errorMsg" class="error">{{ errorMsg }}</p>

        <div v-if="result" class="result-card" :class="result.item.rarity">
            <h3>🎉 Kamu Mendapatkan:</h3>
            <p class="item-name">{{ result.item.name }}</p>
            <p class="item-rarity">Rarity: {{ result.item.rarity }}</p>
            <p class="remaining">Sisa koin: {{ result.remaining_coins }}</p>
        </div>
    </div>
    </div>
</template>

<style scoped>
.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px 24px;
    background: #1f2937;
    color: white;
}

.nav-links a {
    color: white;
    margin-right: 16px;
    text-decoration: none;
}

.nav-links a.router-link-active {
    font-weight: bold;
    color: #a5b4fc;
}

.nav-right {
    display: flex;
    align-items: center;
    gap: 16px;
}

.coins { 
    font-weight: bold; 
}

.logout-btn {
    padding: 6px 12px;
    background: #ef4444;
    color: white;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.content {
    max-width: 600px;
    margin: 40px auto;
    padding: 0 20px;
    text-align: center;
}

.event-select {
    padding: 8px;
    margin: 16px 0;
    width: 100%;
}

.items-preview {
    text-align: left;
    background: #f3f4f6;
    padding: 16px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.gacha-btn {
    padding: 14px 32px;
    font-size: 16px;
    background: #4f46e5;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    width: 100%;
}

.gacha-btn:disabled { 
    opacity: 0.6; 
    cursor: not-allowed; 
}

.error { 
    color: red; 
    margin-top: 12px; 
}

.result-card {
    margin-top: 24px;
    padding: 24px;
    border-radius: 12px;
    background: #fef3c7;
}

.result-card.legendary { 
    background: linear-gradient(135deg, #fbbf24, #f59e0b); 
    color: white; 
}

.result-card.rare { 
    background: #ddd6fe; 
}

.result-card.common { 
    background: #e5e7eb; 
}

.item-name { 
    font-size: 22px; 
    font-weight: bold; 
    margin: 8px 0; 

}
</style>