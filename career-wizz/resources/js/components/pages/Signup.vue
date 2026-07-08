<template>
  <div class="signup-container">
    <div class="signup-card">
      
      <!-- Header -->
      <div class="header">
        <h1 class="title">Sign Up</h1>
        <p class="subtitle">Create your account</p>
      </div>
      
      <!-- Signup Form -->
      <form @submit.prevent="handleSignup" class="signup-form">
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
        
        <!-- Username Field -->
        <div class="input-group">
          <input 
            type="text" 
            v-model="username" 
            placeholder="Enter username" 
            class="input-field"
            :class="{ 'valid': isUsernameValid }"
            @input="validateUsername"
            :disabled="isLoading"
          />
          <div v-if="isUsernameValid" class="validation-icon">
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
            :class="{ 'valid': isPasswordValid }"
            @input="validatePassword"
            :disabled="isLoading"
          />
          <div class="password-toggle" @click="togglePassword">
            <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
          </div>
        </div>
        
        <!-- Confirm Password Field -->
        <div class="input-group">
          <input 
            :type="showConfirmPassword ? 'text' : 'password'" 
            v-model="confirmPassword" 
            placeholder="Confirm password" 
            class="input-field"
            :class="{ 'valid': isConfirmPasswordValid }"
            @input="validateConfirmPassword"
            :disabled="isLoading"
          />
          <div class="password-toggle" @click="toggleConfirmPassword">
            <i :class="showConfirmPassword ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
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
        
        <!-- Signup Button -->
        <button type="submit" class="signup-btn" :disabled="isLoading || !isFormValid">
          <span v-if="isLoading">Creating account...</span>
          <span v-else>Sign up</span>
        </button>
      </form>
      
      <!-- Login Link -->
      <div class="login-link">
        <span>Already have an account? </span>
        <router-link to="/login" class="login-text">Log in</router-link>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  name: 'Signup',
  data() {
    return {
      email: '',
      username: '',
      password: '',
      confirmPassword: '',
      showPassword: false,
      showConfirmPassword: false,
      isEmailValid: false,
      isUsernameValid: false,
      isPasswordValid: false,
      isConfirmPasswordValid: false,
      isLoading: false,
      errorMessage: '',
      successMessage: ''
    }
  },
  computed: {
    isFormValid() {
      return this.email && this.username && this.password && 
             this.isEmailValid && this.isUsernameValid && 
             this.isPasswordValid && this.isConfirmPasswordValid;
    }
  },
  methods: {
    async handleSignup() {
      if (!this.isFormValid) {
        this.errorMessage = 'Please fill in all required fields correctly.';
        return;
      }

      if (this.password !== this.confirmPassword) {
        this.errorMessage = 'Passwords do not match.';
        return;
      }

      this.isLoading = true;
      this.errorMessage = '';
      this.successMessage = '';

      try {
        const response = await fetch('/api/auth/signup', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify({
            email: this.email,
            username: this.username,
            password: this.password
          })
        });

        const data = await response.json();

        if (data.success) {
          this.successMessage = data.message;
          // Redirect to login page after successful signup
          setTimeout(() => {
            this.$router.push('/login');
          }, 2000);
        } else {
          this.errorMessage = data.message || 'Registration failed. Please try again.';
          if (data.errors) {
            // Handle validation errors
            const errorMessages = Object.values(data.errors).flat();
            this.errorMessage = errorMessages.join(', ');
          }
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
    toggleConfirmPassword() {
      this.showConfirmPassword = !this.showConfirmPassword;
    },
    validateEmail() {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      this.isEmailValid = emailRegex.test(this.email);
      this.errorMessage = '';
    },
    validateUsername() {
      this.isUsernameValid = this.username.length >= 3;
      this.errorMessage = '';
    },
    validatePassword() {
      this.isPasswordValid = this.password.length >= 6;
      this.validateConfirmPassword();
      this.errorMessage = '';
    },
    validateConfirmPassword() {
      this.isConfirmPasswordValid = this.password === this.confirmPassword && this.confirmPassword.length > 0;
      this.errorMessage = '';
    }
  }
}
</script>

<style scoped>
/* Auth styles are now imported globally */
</style>
