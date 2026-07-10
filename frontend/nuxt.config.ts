// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({

  modules: [
    '@nuxt/ui',
    '@pinia/nuxt',
    '@vueuse/nuxt',
    '@nuxt/eslint',
  ],

  // The product is a client-rendered SPA talking to a separate Laravel API,
  // which keeps the API base URL identical on every request and avoids
  // SSR/container networking edge cases.
  ssr: false,

  devtools: { enabled: true },

  app: {
    head: {
      title: 'Todo — Laravel + Nuxt',
      htmlAttrs: { lang: 'ru' },
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'description', content: 'Fullstack To-Do: Laravel API + Nuxt SPA' },
      ],
    },
  },

  css: ['~/assets/css/main.css'],

  runtimeConfig: {
    public: {
      // Override with NUXT_PUBLIC_API_BASE at build/start time if needed.
      apiBase: 'http://localhost:8000/api',
    },
  },
  compatibilityDate: '2025-07-01',

  eslint: {
    config: {
      stylistic: true,
    },
  },
})
