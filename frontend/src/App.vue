<script setup lang="ts">
import { RouterLink, RouterView } from 'vue-router'
</script>

<template>
  <div class="min-h-screen bg-slate-950 text-slate-100">
    <header class="border-b border-slate-800">
      <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
        <RouterLink to="/" class="flex items-center gap-2 font-semibold">
          <span class="inline-block h-2.5 w-2.5 rounded-full bg-emerald-500" />
          Attention Monitor
        </RouterLink>
        <nav class="flex items-center gap-5 text-sm">
          <RouterLink to="/" class="text-slate-400 hover:text-slate-100" exact-active-class="text-slate-100">Монитор</RouterLink>
          <RouterLink to="/sessions" class="text-slate-400 hover:text-slate-100" active-class="text-slate-100">Сессии</RouterLink>
        </nav>
      </div>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-8">
      <RouterView />
    </main>
  </div>
</template>
