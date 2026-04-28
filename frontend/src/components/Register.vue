<template>
  <div class="auth-container">
    <div class="auth-card">
      <div class="auth-header">
        <div class="auth-logo">🏥</div>
        <h2>Pendaftaran Pasien Baru</h2>
        <p class="subtitle">Lengkapi data diri Anda di bawah ini</p>
      </div>
      
      <form @submit.prevent="handleRegister" class="auth-form">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" v-model="form.nama" required placeholder="Misal: Budi Santoso" class="form-control">
        </div>

        <div class="form-group">
          <label>Email</label>
          <input type="email" v-model="form.email" required placeholder="budi@email.com" class="form-control">
        </div>
        
        <div class="form-group">
          <label>Nomor HP</label>
          <input type="text" v-model="form.no_hp" required placeholder="0812xxxxxxxx" class="form-control">
        </div>

        <div class="form-group">
          <label>Alamat Lengkap</label>
          <textarea v-model="form.alamat" required placeholder="Jl. Sudirman No. 10..." class="form-control" rows="2"></textarea>
        </div>
        
        <div class="form-group">
          <label>Password</label>
          <input type="password" v-model="form.password" required minlength="6" placeholder="Minimal 6 karakter" class="form-control">
        </div>

        <button type="submit" class="btn-primary" :disabled="isLoading">
          {{ isLoading ? 'Mendaftarkan...' : 'Daftar Sekarang' }}
        </button>
      </form>

      <div v-if="successMessage" class="alert alert-success">
        {{ successMessage }}
      </div>
      <div v-if="errorMessage" class="alert alert-danger">
        {{ errorMessage }}
      </div>

      <div class="auth-footer">
        <p>Sudah punya akun? <router-link to="/login" class="text-link">Login di sini</router-link></p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import api from '../services/api'; 
import { useRouter } from 'vue-router'; 

const router = useRouter(); 

const form = ref({
  nama: '',
  email: '',
  no_hp: '',
  alamat: '',
  password: ''
});

const isLoading = ref(false);
const errorMessage = ref('');
const successMessage = ref('');

const handleRegister = async () => {
  isLoading.value = true;
  errorMessage.value = '';
  successMessage.value = '';

  try {
    const response = await api.post('/pasien/register', form.value);
    
    if (response.data.success) {
      successMessage.value = 'Pendaftaran berhasil! Mengalihkan ke halaman login...';
      setTimeout(() => {
        router.push('/login');
      }, 2000);
    }
  } catch (error) {
    if (error.response && error.response.data.error) {
      const errors = error.response.data.error;
      const firstError = Object.values(errors)[0][0]; 
      errorMessage.value = firstError;
    } else {
      errorMessage.value = error.response?.data?.message || 'Terjadi kesalahan saat mendaftar.';
    }
  } finally {
    isLoading.value = false;
  }
};
</script>

<style scoped>
/* TEMA KLINIK MODERN - AUTH */
.auth-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  padding: 40px 20px; /* Padding atas bawah dilebarkan agar tidak menempel saat di-scroll */
  background-color: #f1f5f9;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}
.auth-card {
  background: white;
  width: 100%;
  max-width: 450px; /* Sedikit lebih lebar dari login karena kolomnya lebih banyak */
  padding: 2.5rem 2rem;
  border-radius: 16px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
}
.auth-header { text-align: center; margin-bottom: 2rem; }
.auth-logo { font-size: 3rem; margin-bottom: 10px; }
.auth-header h2 { margin: 0; color: #0f172a; font-size: 1.5rem; }
.subtitle { color: #64748b; font-size: 0.9rem; margin-top: 5px; }

.form-group { margin-bottom: 1.2rem; }
.form-group label { display: block; margin-bottom: 0.4rem; font-weight: 600; font-size: 0.9rem; color: #334155; }
.form-control {
  width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 1rem; box-sizing: border-box; transition: all 0.2s; font-family: inherit;
}
.form-control:focus { outline: none; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.1); }
textarea.form-control { resize: vertical; }

.btn-primary {
  width: 100%; background: #0284c7; color: white; border: none; padding: 0.8rem; border-radius: 8px; font-weight: 600; font-size: 1rem; cursor: pointer; transition: background 0.2s; margin-top: 10px;
}
.btn-primary:hover:not(:disabled) { background: #0369a1; }
.btn-primary:disabled { background: #94a3b8; cursor: not-allowed; }

.alert { margin-top: 15px; padding: 10px; border-radius: 8px; font-size: 0.85rem; text-align: center; }
.alert-danger { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.alert-success { background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }

.auth-footer { margin-top: 1.5rem; text-align: center; font-size: 0.9rem; color: #64748b; }
.text-link { color: #0284c7; text-decoration: none; font-weight: 600; }
.text-link:hover { text-decoration: underline; }
</style>