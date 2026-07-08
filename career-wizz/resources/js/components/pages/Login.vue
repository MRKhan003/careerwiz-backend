<template>
  <div class="login-container">
    <div class="login-card">
      
      <!-- Header -->
      <div class="header">
        <h1 class="title">Log In</h1>
        <p class="subtitle">Hello, welcome back</p>
      </div>
      
      <!-- Login Form -->
      <form @submit.prevent="handleLogin" class="login-form">
        <!-- Email Field -->
        <div class="input-group">
          <input 
            type="email" 
            v-model="email" 
            placeholder="abc@gmail.com" 
            class="input-field"
            :class="{ 'valid': isEmailValid }"
            @input="validateEmail"
            :disabled="isLoading"
          />
          <div v-if="isEmailValid" class="validation-icon">
            <i class="fas fa-check"></i>
          </div>
        </div>
        
        <!-- Password Field -->
        <div class="input-group">
          <input 
            :type="showPassword ? 'text' : 'password'" 
            v-model="password" 
            placeholder="........" 
            class="input-field"
            :disabled="isLoading"
          />
          <div class="password-toggle" @click="togglePassword">
            <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
          </div>
        </div>
        
        <!-- Error Message -->
        <div v-if="errorMessage" class="error-message">
          {{ errorMessage }}
        </div>
        
        <!-- Success Message -->
        <div v-if="successMessage" class="success-message">
          {{ successMessage }}
        </div>
        
        <!-- Login Button -->
        <button type="submit" class="login-btn" :disabled="isLoading || !isFormValid">
          <span v-if="isLoading">Logging in...</span>
          <span v-else>Log in</span>
        </button>
      </form>
      
    </div>
  </div>
</template>

<script>
export default {
  name: 'Login',
  data() {
    return {
      email: '',
      password: '',
      showPassword: false,
      isEmailValid: false,
      isLoading: false,
      errorMessage: '',
      successMessage: ''
    }
  },
  computed: {
    isFormValid() {
      return this.email && this.password && this.isEmailValid;
    }
  },
  methods: {
    async handleLogin() {
      if (!this.isFormValid) {
        this.errorMessage = 'Please fill in all required fields correctly.';
        return;
      }

      this.isLoading = true;
      this.errorMessage = '';
      this.successMessage = '';

      try {
        const response = await fetch('/api/auth/admin/login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({
            email: this.email,
            password: this.password
          })
        });

        const data = await response.json();

        if (response.ok && data.success) {
          this.successMessage = data.message;
          // Store user data and session token in localStorage
          localStorage.setItem('user', JSON.stringify(data.user));
          localStorage.setItem('session_token', data.session_token);
          localStorage.setItem('isAuthenticated', 'true');
          
          // Redirect to dashboard or home page after successful login
          setTimeout(() => {
            this.$router.push('/dashboard');
          }, 1500);
        } else {
          let message = data.message || 'Login failed. Please try again.';
          // Collect validation errors from backend (Laravel format)
          if (data.errors && typeof data.errors === 'object') {
            const fieldErrors = Object.values(data.errors)
              .flat()
              .filter(Boolean);
            if (fieldErrors.length) {
              message = fieldErrors.join(' ');
            }
          }
          this.errorMessage = message;
        }
      } catch (error) {
        this.errorMessage = 'Network error. Please check your connection and try again.';
      } finally {
        this.isLoading = false;
      }
    },
    togglePassword() {
      this.showPassword = !this.showPassword;
    },
    validateEmail() {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      this.isEmailValid = emailRegex.test(this.email);
      this.errorMessage = '';
    }
  }
}
</script>

<style scoped>
</style>
