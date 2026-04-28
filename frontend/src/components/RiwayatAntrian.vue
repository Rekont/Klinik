<template>
  <div class="app-layout no-print">
    <nav class="navbar">
      <div class="nav-brand">
        🏥 <span class="fw-bold">Klinik Sehat Bersama</span>
      </div>
      <div class="nav-user">
        <span>Halo, <strong>{{ user.nama }}</strong></span>
        <button @click="handleLogout" class="btn-outline-danger" :disabled="isLoggingOut">
          {{ isLoggingOut ? 'Keluar...' : 'Logout' }}
        </button>
      </div>
    </nav>

    <main class="main-container">
      
      <section class="left-column">
        <div class="card form-card">
          <div class="card-header">
            <h3>📅 Ambil Antrian Baru</h3>
            <p class="subtitle">Silakan pilih jadwal kunjungan Anda</p>
          </div>
          
          <form @submit.prevent="ambilAntrianBaru" class="antrian-form">
            <div class="form-group">
              <label>Tanggal Kunjungan</label>
              <input type="date" v-model="form.tanggal" @change="filterJadwal" required class="form-control">
            </div>

            <div class="form-group">
              <label>Pilih Dokter</label>
              <select v-model="form.dokter_id" @change="loadJadwalDokter" required class="form-control">
                <option value="" disabled>-- Pilih Dokter Spesialis --</option>
                <option v-for="dokter in daftarDokter" :key="dokter.id" :value="dokter.id">
                  {{ dokter.nama }} ({{ dokter.spesialis }})
                </option>
              </select>
            </div>

            <div class="form-group" v-if="daftarJadwal.length > 0">
              <label>Pilih Jadwal Waktu (Hari {{ namaHariPilihan }})</label>
              <select v-model="form.jadwal_id" required class="form-control">
                <option value="" disabled>-- Pilih Jam --</option>
                <option v-for="jadwal in daftarJadwal" :key="jadwal.id" :value="jadwal.id">
                  {{ jadwal.jam_mulai }} - {{ jadwal.jam_selesai }}
                </option>
              </select>
            </div>
            
            <div v-else-if="form.dokter_id && form.tanggal" class="alert-warning">
              Maaf, dokter ini tidak memiliki jadwal praktik pada hari <strong>{{ namaHariPilihan }}</strong>.
            </div>
            <div v-else-if="form.dokter_id" class="alert-warning">
              Silakan pilih tanggal kunjungan terlebih dahulu.
            </div>

            <button type="submit" class="btn-primary" :disabled="isSubmitting || !form.jadwal_id">
              {{ isSubmitting ? 'Memproses...' : 'Ambil Nomor Antrian' }}
            </button>
          </form>
        </div>
      </section>

      <section class="right-column">
        <div class="card riwayat-card">
          <div class="card-header border-bottom">
            <h3>⏱️ Riwayat Antrian Saya</h3>
          </div>
          
          <div class="card-body">
            <div v-if="isLoadingRiwayat" class="loading-state">Memuat data...</div>
            
            <div v-else-if="riwayat.length > 0" class="riwayat-list">
              <div v-for="item in riwayat" :key="item.id" class="riwayat-item">
                <div class="riwayat-nomor">
                  <span class="label-antrian">NO. ANTRIAN</span>
                  <span class="angka">{{ item.nomor_antrian }}</span>
                  <span class="badge" :class="'badge-' + item.status">{{ item.status }}</span>
                </div>
                <div class="riwayat-detail">
                  <div class="detail-row">
                    <span class="icon">🩺</span>
                    <span><strong>{{ item.dokter?.nama }}</strong> <br><small class="text-muted">{{ item.dokter?.spesialis }}</small></span>
                  </div>
                  <div class="detail-row mt-2">
                    <span class="icon">🗓️</span>
                    <span>{{ item.tanggal }} ({{ item.jadwal?.jam_mulai }} - {{ item.jadwal?.jam_selesai }})</span>
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="empty-state">
              <div class="empty-icon">📭</div>
              <p>Belum ada riwayat antrian.</p>
              <small>Silakan ambil antrian di menu sebelah kiri.</small>
            </div>
          </div>
        </div>
      </section>
    </main>
  </div>

  <div v-if="showTiket" class="modal-overlay">
    <div class="modal-content ticket-card">
      <div class="print-area">
        <div class="kop-tiket">
          <h2>KLINIK SEHAT BERSAMA</h2>
          <p>Tiket Antrian Pasien</p>
        </div>
        <div class="garis-putus"></div>
        <div class="nomor-besar">{{ tiketData.nomor }}</div>
        <div class="garis-putus"></div>
        <div class="detail-tiket">
          <p><span>Pasien:</span> <strong>{{ tiketData.pasien }}</strong></p>
          <p><span>Tanggal:</span> <strong>{{ tiketData.tanggal }}</strong></p>
          <p><span>Dokter:</span> <strong>{{ tiketData.dokter }}</strong></p>
          <p><span>Poli:</span> <strong>{{ tiketData.spesialis }}</strong></p>
          <p><span>Jam:</span> <strong>{{ tiketData.jam }}</strong></p>
        </div>
        <div class="garis-putus"></div>
        <p class="pesan-footer">Harap datang 15 menit sebelum jadwal. Tunjukkan tiket ini kepada petugas.</p>
      </div>
      <div class="modal-actions no-print">
        <button @click="cetakTiket" class="btn-primary flex-1">🖨️ Cetak</button>
        <button @click="tutupTiket" class="btn-secondary">Tutup</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '../services/api';
import { useRouter } from 'vue-router';

const router = useRouter();

// Variabel State
const user = ref(JSON.parse(localStorage.getItem('user') || '{}'));
const riwayat = ref([]);
const daftarDokter = ref([]);

// Penambahan state baru untuk logika filter jadwal
const rawJadwal = ref([]);    // Menyimpan semua jadwal asli dari backend
const daftarJadwal = ref([]); // Menyimpan jadwal yang sudah disaring berdasarkan hari
const namaHariPilihan = ref(''); // Menyimpan nama hari (Senin, Selasa, dll)

const form = ref({
  tanggal: '',
  dokter_id: '',
  jadwal_id: ''
});

const showTiket = ref(false);
const tiketData = ref({});
const isLoadingRiwayat = ref(false);
const isSubmitting = ref(false);
const isLoggingOut = ref(false);

const loadDokter = async () => {
  try {
    const response = await api.get('/dokter');
    if (response.data.success) daftarDokter.value = response.data.data;
  } catch (error) { console.error('Gagal memuat dokter', error); }
};

// 🔥 Fungsi Baru: Menerjemahkan Tanggal YYYY-MM-DD ke Hari Indonesia
const getHariDariTanggal = (tanggalString) => {
  if (!tanggalString) return '';
  const dateObj = new Date(tanggalString);
  const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  return namaHari[dateObj.getDay()];
};

// 🔥 Fungsi Baru: Menyaring jadwal berdasarkan tanggal yang dipilih
const filterJadwal = () => {
  form.value.jadwal_id = ''; // Reset pilihan jam jika tanggal diganti
  
  if (!form.value.tanggal || rawJadwal.value.length === 0) {
    daftarJadwal.value = [];
    return;
  }

  // Dapatkan nama hari dari tanggal yang dipilih (misal: "Jumat")
  namaHariPilihan.value = getHariDariTanggal(form.value.tanggal);

  // Saring rawJadwal, pastikan huruf besar/kecil tidak masalah (toLowerCase)
  daftarJadwal.value = rawJadwal.value.filter(jadwal => 
    jadwal.hari.toLowerCase() === namaHariPilihan.value.toLowerCase()
  );
};

// Fungsi memuat jadwal dokter diubah sedikit
const loadJadwalDokter = async () => {
  form.value.jadwal_id = ''; 
  rawJadwal.value = [];   
  daftarJadwal.value = [];
  
  if (!form.value.dokter_id) return;

  try {
    const response = await api.get(`/jadwal/${form.value.dokter_id}`);
    if (response.data.success) {
      // Simpan jadwal mentah dari backend
      rawJadwal.value = response.data.data;
      
      // Langsung jalankan filter (siapa tahu tanggal sudah dipilih duluan)
      filterJadwal();
    }
  } catch (error) { console.error('Gagal memuat jadwal', error); }
};

const loadRiwayat = async () => {
  isLoadingRiwayat.value = true;
  try {
    const response = await api.get('/antrian/riwayat');
    if (response.data.success) riwayat.value = response.data.data;
  } catch (error) {
    if(error.response?.status === 401) handleLogout(); 
  } finally {
    isLoadingRiwayat.value = false;
  }
};

const ambilAntrianBaru = async () => {
  isSubmitting.value = true;
  try {
    const response = await api.post('/antrian/daftar', form.value);
    
    if (response.data.success) {
      const dokterTerpilih = daftarDokter.value.find(d => d.id === form.value.dokter_id);
      const jadwalTerpilih = daftarJadwal.value.find(j => j.id === form.value.jadwal_id);

      tiketData.value = {
        nomor: response.data.data.nomor_antrian,
        pasien: user.value.nama,
        tanggal: form.value.tanggal,
        dokter: dokterTerpilih.nama,
        spesialis: dokterTerpilih.spesialis,
        jam: `${jadwalTerpilih.jam_mulai} - ${jadwalTerpilih.jam_selesai}`
      };

      showTiket.value = true;
      
      // Reset form
      form.value.tanggal = '';
      form.value.dokter_id = '';
      form.value.jadwal_id = '';
      daftarJadwal.value = [];
      
      loadRiwayat();
    }
  } catch (error) {
    alert(error.response?.data?.message || 'Gagal mengambil antrian.');
  } finally {
    isSubmitting.value = false;
  }
};

const cetakTiket = () => { window.print(); };
const tutupTiket = () => { showTiket.value = false; };

const handleLogout = async () => {
  isLoggingOut.value = true;
  try { await api.post('/pasien/logout'); } 
  catch (error) { console.error('Logout error', error); } 
  finally {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
    router.push('/login');
  }
};

onMounted(() => {
  if (!user.value.nama) { router.push('/login'); return; }
  loadDokter();
  loadRiwayat();
});
</script>

<style scoped>
/* =========================================
   TEMA KLINIK MODERN (VARIABEL WARNA)
========================================= */
:root {
  --primary: #0284c7; /* Biru Laut */
  --primary-hover: #0369a1;
  --bg-color: #f1f5f9;
  --card-bg: #ffffff;
  --text-main: #1e293b;
  --text-muted: #64748b;
  --border-color: #e2e8f0;
  --danger: #ef4444;
  --danger-hover: #b91c1c;
}

/* =========================================
   LAYOUT UTAMA
========================================= */
.app-layout {
  min-height: 100vh;
  background-color: #f1f5f9; /* Fallback jika var tidak jalan */
  background-color: var(--bg-color);
  font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
  color: #1e293b;
}

/* NAVBAR */
.navbar {
  background-color: #0284c7;
  color: white;
  padding: 1rem 5%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.nav-brand { font-size: 1.2rem; }
.fw-bold { font-weight: 700; }
.nav-user { display: flex; align-items: center; gap: 15px; }

/* KONTEN GRID */
.main-container {
  max-width: 1100px;
  margin: 2rem auto;
  padding: 0 1rem;
  display: grid;
  grid-template-columns: 1fr 1.5fr; /* Kiri lebih kecil, kanan lebih besar */
  gap: 2rem;
}

/* =========================================
   KARTU (CARD) & FORM
========================================= */
.card {
  background: white;
  border-radius: 12px;
  box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
  overflow: hidden;
}
.card-header { padding: 1.5rem; background-color: #f8fafc; }
.card-header h3 { margin: 0; font-size: 1.25rem; color: #0f172a; }
.subtitle { margin: 5px 0 0 0; font-size: 0.9rem; color: #64748b; }
.border-bottom { border-bottom: 1px solid #e2e8f0; }
.card-body { padding: 1.5rem; }

/* FORM */
.antrian-form { padding: 1.5rem; }
.form-group { margin-bottom: 1.5rem; }
.form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; font-size: 0.9rem; color: #334155;}
.form-control {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #cbd5e1;
  border-radius: 8px;
  font-size: 1rem;
  box-sizing: border-box;
  transition: border-color 0.2s;
}
.form-control:focus { outline: none; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.1); }
.alert-warning { background: #fffbeb; color: #b45309; padding: 10px; border-radius: 8px; font-size: 0.9rem; margin-bottom: 15px; border: 1px solid #fef3c7; }

/* TOMBOL */
button { font-family: inherit; transition: all 0.2s; }
.btn-primary {
  width: 100%; background: #0284c7; color: white; border: none; padding: 0.8rem;
  border-radius: 8px; font-weight: 600; font-size: 1rem; cursor: pointer;
}
.btn-primary:hover:not(:disabled) { background: #0369a1; transform: translateY(-1px); }
.btn-primary:disabled { background: #94a3b8; cursor: not-allowed; }

.btn-secondary { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 0.8rem; border-radius: 8px; cursor: pointer; font-weight: 600; }
.btn-secondary:hover { background: #e2e8f0; }

.btn-outline-danger { background: transparent; border: 1px solid white; color: white; padding: 0.4rem 0.8rem; border-radius: 6px; cursor: pointer; font-size: 0.9rem; }
.btn-outline-danger:hover { background: white; color: #ef4444; }

/* =========================================
   LIST RIWAYAT ANTRIAN
========================================= */
.riwayat-list { display: flex; flex-direction: column; gap: 1rem; }
.riwayat-item {
  display: flex; gap: 1.5rem; padding: 1rem;
  border: 1px solid #e2e8f0; border-radius: 10px; background: #fdfdfd;
  align-items: center;
}
.riwayat-nomor {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px;
  padding: 10px; min-width: 90px;
}
.label-antrian { font-size: 0.7rem; color: #0284c7; font-weight: bold; }
.angka { font-size: 2rem; font-weight: 800; color: #0f172a; margin: 5px 0; }
.badge { font-size: 0.7rem; padding: 3px 8px; border-radius: 12px; font-weight: bold; text-transform: uppercase; }
.badge-menunggu { background: #fef08a; color: #854d0e; }
.badge-selesai { background: #bbf7d0; color: #166534; }

.riwayat-detail { flex: 1; }
.detail-row { display: flex; align-items: flex-start; gap: 10px; font-size: 0.95rem; }
.icon { font-size: 1.2rem; }
.text-muted { color: #64748b; font-size: 0.85rem;}
.mt-2 { margin-top: 0.5rem; }

.empty-state { text-align: center; padding: 3rem 1rem; color: #64748b; }
.empty-icon { font-size: 3rem; margin-bottom: 1rem; opacity: 0.5; }

/* =========================================
   MODAL TIKET (VIRTUAL STRUK)
========================================= */
.modal-overlay {
  position: fixed; top: 0; left: 0; width: 100%; height: 100%;
  background: rgba(15, 23, 42, 0.7); display: flex; justify-content: center; align-items: center; z-index: 1000;
}
.ticket-card { background: white; padding: 0; width: 90%; max-width: 340px; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); overflow: hidden; }
.print-area { padding: 2rem; background: #fff; font-family: 'Courier New', Courier, monospace; }
.kop-tiket { text-align: center; }
.kop-tiket h2 { margin: 0; font-size: 1.1rem; color: #000; font-weight: bold; }
.kop-tiket p { margin: 5px 0 0 0; font-size: 0.9rem; color: #666; }
.garis-putus { border-top: 2px dashed #ccc; margin: 15px 0; }
.nomor-besar { font-size: 3.5rem; font-weight: bold; text-align: center; color: #000; }
.detail-tiket p { display: flex; justify-content: space-between; margin: 8px 0; font-size: 0.9rem; color: #333; }
.pesan-footer { font-size: 0.75rem; text-align: center; color: #666; font-style: italic; margin-top: 10px; }
.modal-actions { padding: 1rem; background: #f8fafc; display: flex; gap: 10px; border-top: 1px solid #e2e8f0; }
.flex-1 { flex: 1; }

/* RESPONSIVE DESIGN UNTUK HP */
@media (max-width: 768px) {
  .main-container { grid-template-columns: 1fr; } /* Tumpuk ke bawah */
  .riwayat-item { flex-direction: column; text-align: center; }
  .detail-row { justify-content: center; }
}

@media print {
  .no-print { display: none !important; }
  .modal-overlay { background: none; position: static; display: block; }
  .ticket-card { box-shadow: none; border: 1px solid #000; width: 100%; max-width: none; border-radius: 0; }
}
</style>