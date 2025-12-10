// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  
  modules: ['@nuxtjs/tailwindcss'],
  
  runtimeConfig: {
    // Server-only secrets (never exposed to client)
    mongodbUri: process.env.MONGODB_URI || '',
    jwtSecret: process.env.JWT_SECRET || '',
    
    // Public config (exposed to client)
    public: {
      apiUrl: process.env.NUXT_PUBLIC_API_URL || ''
    }
  },
  
  ssr: false,
  
  // For preview/static hosting, enable prerendering basic routes
  nitro: {
    prerender: {
      routes: ['/']
    }
  },
  
  app: {
    head: {
      title: 'E-Commerce Platform',
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'description', content: 'Modern e-commerce platform with Laravel and Nuxt' }
      ]
    }
  }
})
