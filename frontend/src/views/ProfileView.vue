<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'

const authStore = useAuthStore()
const history = ref([])
const loading = ref(true)
const currentPage = ref(1)
const lastPage = ref(1)

async function loadHistory(page = 1) {
	loading.value = true

	try {
		const { data } = await api.get(`/user/history?page=${page}`)

		history.value = data.data
		currentPage.value = data.current_page
		lastPage.value = data.last_page
	} finally {
		loading.value = false
	}
}

onMounted(async () => {
	await authStore.fetchProfile()
	await loadHistory()
})

function changePage(page) {
	if (page < 1 || page > lastPage.value) {
		return
	}

	loadHistory(page)
}

function formatDate(dateStr) {
	return new Date(dateStr).toLocaleString("id-ID", {
		day: "2-digit",
		month: "short",
		year: "numeric",
		hour: "2-digit",
		minute: "2-digit",
	})
}
</script>

<template>
	<div class="page">
		<nav class="navbar">
			<div class="nav-links">
				<router-link to="/">Gacha</router-link>
				<router-link to="/profile">Profile</router-link>

				<router-link
					v-if="authStore.user?.role === 'admin'"
					to="/admin"
				>
					Admin
				</router-link>
			</div>

			<span class="coins">
				💰 {{ authStore.user?.coins ?? 0 }} coins
			</span>
		</nav>

		<div class="content">
			<h2>Profil Saya</h2>

			<div class="profile-card">
				<p>
					<strong>Nama:</strong>
					{{ authStore.user?.name }}
				</p>

				<p>
					<strong>Email:</strong>
					{{ authStore.user?.email }}
				</p>

				<p>
					<strong>Sisa Koin:</strong>
					{{ authStore.user?.coins }}
				</p>
			</div>

			<h3>Riwayat Gacha</h3>

			<div v-if="loading">
				Memuat riwayat...
			</div>

			<table
				v-else-if="history.length > 0"
				class="history-table"
			>
				<thead>
					<tr>
						<th>Tanggal</th>
						<th>Event</th>
						<th>Item</th>
						<th>Rarity</th>
					</tr>
				</thead>

				<tbody>
					<tr
						v-for="log in history"
						:key="log.id"
					>
						<td>{{ formatDate(log.created_at) }}</td>
						<td>{{ log.event?.name }}</td>
						<td>{{ log.item?.name }}</td>

						<td>
							<span
								class="badge"
								:class="log.item?.rarity"
							>
								{{ log.item?.rarity }}
							</span>
						</td>
					</tr>
				</tbody>
			</table>

			<p v-else>
				Belum ada riwayat gacha.
			</p>

			<div
				v-if="lastPage > 1"
				class="pagination"
			>
				<button
					@click="changePage(currentPage - 1)"
					:disabled="currentPage === 1"
				>
					Prev
				</button>

				<span>
					Halaman {{ currentPage }} / {{ lastPage }}
				</span>

				<button
					@click="changePage(currentPage + 1)"
					:disabled="currentPage === lastPage"
				>
					Next
				</button>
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

.coins {
	font-weight: bold;
	color: white;
}

.content {
	max-width: 700px;
	margin: 40px auto;
	padding: 0 20px;
}

.profile-card {
	background: #f3f4f6;
	padding: 16px;
	border-radius: 8px;
	margin-bottom: 24px;
}

.history-table {
	width: 100%;
	border-collapse: collapse;
}

.history-table th,
.history-table td {
	padding: 10px;
	text-align: left;
	border-bottom: 1px solid #e5e7eb;
}

.badge {
	padding: 4px 10px;
	border-radius: 12px;
	font-size: 12px;
	color: white;
}

.badge.legendary {
	background: #f59e0b;
}

.badge.rare {
	background: #8b5cf6;
}

.badge.common {
	background: #6b7280;
}

.pagination {
	display: flex;
	justify-content: center;
	align-items: center;
	gap: 16px;
	margin-top: 20px;
}

.pagination button {
	padding: 6px 14px;
	cursor: pointer;
}

.pagination button:disabled {
	opacity: 0.5;
	cursor: not-allowed;
}

</style>