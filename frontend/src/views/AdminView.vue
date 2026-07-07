<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'

const authStore = useAuthStore()
const events = ref([])
const allLogs = ref([])
const logsPage = ref(1)
const logsLastPage = ref(1)
const activeTab = ref('events')

const showForm = ref(false)
const eventName = ref('')
const items = ref([{ name: '', rarity: 'common', drop_rate: 0 }])
const formError = ref('')
const submitting = ref(false)

async function loadEvents() {
	const { data } = await api.get('/admin/events')

	events.value = data
}

async function loadLogs(page = 1) {
	const { data } = await api.get(`/admin/logs?page=${page}`)

	allLogs.value = data.data
	logsPage.value = data.current_page
	logsLastPage.value = data.last_page
}

onMounted(async () => {
	await authStore.fetchProfile()
	await loadEvents()
	await loadLogs()
})

function addItemRow() {
	items.value.push({
		name: '',
		rarity: 'common',
		drop_rate: 0,
	})
}

function removeItemRow(index) {
	items.value.splice(index, 1)
}

function totalDropRate() {
	return items.value.reduce(
		(sum, item) => sum + Number(item.drop_rate || 0),
		0
	)
}

async function submitEvent() {
	formError.value = ''

	const total = totalDropRate()

	if (Math.abs(total - 100) > 0.01) {
		formError.value = `Total drop rate harus 100%, saat ini ${total}%`
		return
	}

	submitting.value = true

	try {
		await api.post('/admin/events', {
			name: eventName.value,
			is_active: true,
			items: items.value,
		})

		eventName.value = ''
		items.value = [
			{
				name: '',
				rarity: 'common',
				drop_rate: 0,
			},
		]

		showForm.value = false

		await loadEvents()
	} catch (err) {
		formError.value =
			err.response?.data?.message || 'Gagal membuat event'
	} finally {
		submitting.value = false
	}
}

async function toggleActive(event) {
	await api.put(`/admin/events/${event.id}`, {
		is_active: !event.is_active,
	})

	await loadEvents()
}

async function deleteEvent(id) {
	if (!confirm('Yakin hapus event ini?')) {
		return
	}

	await api.delete(`/admin/events/${id}`)
	await loadEvents()
}

function changeLogsPage(page) {
	if (page < 1 || page > logsLastPage.value) {
		return
	}

	loadLogs(page)
}

function formatDate(dateStr) {
	return new Date(dateStr).toLocaleString('id-ID', {
		day: '2-digit',
		month: 'short',
		year: 'numeric',
		hour: '2-digit',
		minute: '2-digit',
	})
}
</script>

<template>
	<div class="page">
		<nav class="navbar">
			<div class="nav-links">
				<router-link to="/">Gacha</router-link>
				<router-link to="/profile">Profile</router-link>
				<router-link to="/admin">Admin</router-link>
			</div>

			<span class="coins">
				👑 Admin: {{ authStore.user?.name }}
			</span>
		</nav>

		<div class="content">
			<h2>Admin Dashboard</h2>

			<div class="tabs">
				<button
					:class="{ active: activeTab === 'events' }"
					@click="activeTab = 'events'"
				>
					Kelola Event
				</button>

				<button
					:class="{ active: activeTab === 'logs' }"
					@click="activeTab = 'logs'"
				>
					Semua Riwayat User
				</button>
			</div>

			<!-- TAB: EVENTS -->
			<div v-if="activeTab === 'events'">
				<button
					class="btn-primary"
					@click="showForm = !showForm"
				>
					{{ showForm ? 'Batal' : '+ Buat Event Baru' }}
				</button>

				<div
					v-if="showForm"
					class="form-card"
				>
					<input
						v-model="eventName"
						placeholder="Nama Event"
						class="input"
					/>

					<div
						v-for="(item, idx) in items"
						:key="idx"
						class="item-row"
					>
						<input
							v-model="item.name"
							placeholder="Nama Item"
							class="input"
						/>

						<select
							v-model="item.rarity"
							class="input"
						>
							<option value="legendary">Legendary</option>
							<option value="rare">Rare</option>
							<option value="common">Common</option>
						</select>

						<input
							v-model.number="item.drop_rate"
							type="number"
							placeholder="Drop Rate %"
							class="input small"
						/>

						<button
							class="btn-remove"
							@click="removeItemRow(idx)"
						>
							✕
						</button>
					</div>

					<button
						class="btn-secondary"
						@click="addItemRow"
					>
						+ Tambah Item
					</button>

					<p class="total-rate">
						Total Drop Rate: {{ totalDropRate() }}%
					</p>

					<p
						v-if="formError"
						class="error"
					>
						{{ formError }}
					</p>

					<button
						class="btn-primary"
						:disabled="submitting"
						@click="submitEvent"
					>
						{{ submitting ? 'Menyimpan...' : 'Simpan Event' }}
					</button>
				</div>

				<table class="event-table">
					<thead>
						<tr>
							<th>Nama Event</th>
							<th>Status</th>
							<th>Jumlah Item</th>
							<th>Aksi</th>
						</tr>
					</thead>

					<tbody>
						<tr
							v-for="event in events"
							:key="event.id"
						>
							<td>{{ event.name }}</td>

							<td>
								<span
									:class="event.is_active ? 'badge-active' : 'badge-inactive'"
								>
									{{ event.is_active ? 'Aktif' : 'Nonaktif' }}
								</span>
							</td>

							<td>{{ event.items?.length ?? 0 }}</td>

							<td>
								<button
									class="btn-small"
									@click="toggleActive(event)"
								>
									{{ event.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
								</button>

								<button
									class="btn-small btn-danger"
									@click="deleteEvent(event.id)"
								>
									Hapus
								</button>
							</td>
						</tr>
					</tbody>
				</table>
			</div>

			<!-- TAB: LOGS -->
			<div v-if="activeTab === 'logs'">
				<table class="event-table">
					<thead>
						<tr>
							<th>Tanggal</th>
							<th>User</th>
							<th>Event</th>
							<th>Item</th>
							<th>Rarity</th>
						</tr>
					</thead>

					<tbody>
						<tr
							v-for="log in allLogs"
							:key="log.id"
						>
							<td>{{ formatDate(log.created_at) }}</td>
							<td>{{ log.user?.name }}</td>
							<td>{{ log.event?.name }}</td>
							<td>{{ log.item?.name }}</td>
							<td>{{ log.item?.rarity }}</td>
						</tr>
					</tbody>
				</table>

				<div
					v-if="logsLastPage > 1"
					class="pagination"
				>
					<button
						@click="changeLogsPage(logsPage - 1)"
						:disabled="logsPage === 1"
					>
						Prev
					</button>

					<span>
						Halaman {{ logsPage }} / {{ logsLastPage }}
					</span>

					<button
						@click="changeLogsPage(logsPage + 1)"
						:disabled="logsPage === logsLastPage"
					>
						Next
					</button>
				</div>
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
	max-width: 900px;
	margin: 40px auto;
	padding: 0 20px;
}

.tabs {
	display: flex;
	gap: 8px;
	margin-bottom: 20px;
}

.tabs button {
	padding: 10px 20px;
	border: none;
	background: #e5e7eb;
	cursor: pointer;
	border-radius: 4px;
}

.tabs button.active {
	background: #4f46e5;
	color: white;
}

.btn-primary {
	padding: 10px 20px;
	background: #4f46e5;
	color: white;
	border: none;
	border-radius: 4px;
	cursor: pointer;
	margin-bottom: 16px;
}

.btn-secondary {
	padding: 6px 14px;
	background: #e5e7eb;
	border: none;
	border-radius: 4px;
	cursor: pointer;
	margin: 8px 0;
}

.form-card {
	background: #f3f4f6;
	padding: 20px;
	border-radius: 8px;
	margin-bottom: 20px;
}

.input {
	padding: 8px;
	margin-right: 8px;
	margin-bottom: 8px;
}

.input.small {
	width: 100px;
}

.item-row {
	display: flex;
	align-items: center;
	margin-bottom: 8px;
}

.btn-remove {
	background: #ef4444;
	color: white;
	border: none;
	border-radius: 4px;
	padding: 6px 10px;
	cursor: pointer;
}

.total-rate {
	font-weight: bold;
	margin: 8px 0;
}

.error {
	color: red;
	margin: 8px 0;
}

.event-table {
	width: 100%;
	border-collapse: collapse;
}

.event-table th,
.event-table td {
	padding: 10px;
	text-align: left;
	border-bottom: 1px solid #e5e7eb;
}

.badge-active {
	color: white;
	background: #10b981;
	padding: 4px 10px;
	border-radius: 12px;
	font-size: 12px;
}

.badge-inactive {
	color: white;
	background: #6b7280;
	padding: 4px 10px;
	border-radius: 12px;
	font-size: 12px;
}

.btn-small {
	padding: 6px 10px;
	margin-right: 6px;
	border: none;
	border-radius: 4px;
	cursor: pointer;
	background: #e5e7eb;
	font-size: 12px;
}

.btn-danger {
	background: #ef4444;
	color: white;
}

.pagination {
	display: flex;
	justify-content: center;
	align-items: center;
	gap: 16px;
	margin-top: 20px;
}
</style>