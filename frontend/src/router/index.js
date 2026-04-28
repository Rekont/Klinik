import { createRouter, createWebHistory } from 'vue-router';
import Login from '../components/Login.vue';
import Register from '../components/Register.vue'; // 1. Impor Register
import RiwayatAntrian from '../components/RiwayatAntrian.vue';

const routes = [
  { path: '/', redirect: '/login' },
  { path: '/login', name: 'Login', component: Login },
  { path: '/register', name: 'Register', component: Register }, // 2. Tambahkan rute ini
  { path: '/dashboard', name: 'Dashboard', component: RiwayatAntrian }
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

// Navigation Guard (Mencegah pasien yang belum login masuk ke dashboard)
router.beforeEach((to, from, next) => {
  const token = localStorage.getItem('token');
  
  // Jika tujuan BUKAN login dan BUKAN register, dan TIDAK ADA token
  if (to.name !== 'Login' && to.name !== 'Register' && !token) {
    next({ name: 'Login' });
  } 
  // Jika SUDAH login (punya token) tapi malah mencoba buka login/register
  else if ((to.name === 'Login' || to.name === 'Register') && token) {
    next({ name: 'Dashboard' });
  } 
  else {
    next();
  }
});

export default router;