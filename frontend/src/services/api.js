import axios from 'axios';

// Membuat instance axios dengan pengaturan dasar
const api = axios.create({
  // Sesuaikan port ini dengan port Laravel kamu (biasanya 8000)
  baseURL: 'http://localhost:8000/api/v1', 
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
});

// Fitur otomatis: Menyelipkan token ke setiap request jika tokennya ada
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token'); // Mengambil token dari memori browser
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;