// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  
  modules: ['@nuxtjs/tailwindcss'],
  
  runtimeConfig: {
    public: {
      apiUrl: process.env.NUXT_PUBLIC_API_URL || '',
      mongodbUri: process.env.MONGODB_URI || ''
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
