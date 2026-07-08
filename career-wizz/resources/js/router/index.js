import { createRouter, createWebHistory } from 'vue-router';
import Login from '../components/pages/Login.vue';
import Signup from '../components/pages/Signup.vue';
import Dashboard from '../components/pages/Dashboard.vue';
import { isAuthenticated } from '../utils/auth.js';

const routes = [
  {
    path: '/',
    redirect: '/login'
  },
  {
    path: '/login',
    name: 'Login',
    component: Login
  },
  {
    path: '/signup',
    name: 'Signup',
    component: Signup
  },
  {
    path: '/dashboard',
    name: 'Dashboard',
    component: Dashboard,
    meta: { requiresAuth: true }
  }
];

const router = createRouter({
  history: createWebHistory(),
  routes
});

// Navigation guard to check authentication
router.beforeEach((to, from, next) => {
  if (to.meta.requiresAuth && !isAuthenticated()) {
    // Redirect to login if not authenticated
    next('/login');
  } else if ((to.name === 'Login' || to.name === 'Signup') && isAuthenticated()) {
    // Redirect to dashboard if already authenticated
    next('/dashboard');
  } else {
    next();
  }
});

export default router;