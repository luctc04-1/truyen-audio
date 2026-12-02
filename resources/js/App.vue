<template>
  <div class="app">
    <VipPromoBanner v-if="!isAdminRoute && !hideHeader" />
    <AppHeader v-if="!isAdminRoute && !hideHeader" />
    <main :class="['main', { 'main-admin': isAdminRoute, 'main-with-player': showMiniPlayer }]">
      <router-view v-slot="{ Component }">
        <keep-alive :include="['HomePage', 'LibraryPage']">
          <component :is="Component" />
        </keep-alive>
      </router-view>
    </main>
    <AudioPlayer v-if="showMiniPlayer" />
    <NowPlaying />
    <AuthOverlay />
    <AppToast />
    <WebPushPrompt />

    <!-- SOCIAL FLOAT -->
    <Teleport to="body">
      <div v-if="!isAdminRoute" :class="['social-float', { 'social-float-raised': showMiniPlayer, 'social-float-auth': hideHeader }]">
        <a href="https://www.facebook.com/share/19GHXSjNzZ/?mibextid=wwXIfr" target="_blank" rel="noopener noreferrer" class="social-btn fb" title="Facebook" aria-label="Facebook">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
        </a>
        <a href="https://www.tiktok.com/@truyenaudio.247" target="_blank" rel="noopener noreferrer" class="social-btn tt" title="TikTok" aria-label="TikTok">
          <svg viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/></svg>
        </a>
        <a href="https://youtube.com/@truyenaudiohay.247?si=tw-HPl-IKhGmkKYq" target="_blank" rel="noopener noreferrer" class="social-btn yt" title="YouTube" aria-label="YouTube">
          <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><polygon points="10 15 15 12 10 9" fill="currentColor"/></svg>
        </a>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { useRoute } from 'vue-router'
import { computed } from 'vue'
import AppHeader from './components/AppHeader.vue'
import VipPromoBanner from './components/VipPromoBanner.vue'
import AudioPlayer from './components/AudioPlayer.vue'
import NowPlaying from './components/NowPlaying.vue'
import AuthOverlay from './components/AuthOverlay.vue'
import AppToast from './components/AppToast.vue'
import WebPushPrompt from './components/WebPushPrompt.vue'
import { useAudioStore } from '@/stores/audioStore'
import { applyThemeToDocument } from '@/utils/theme'

const $route = useRoute()
const audio = useAudioStore()
const isAdminRoute = computed(() => $route.meta.layout === 'admin')
const hideHeader = computed(() => !!$route.meta.hideHeader)
const showMiniPlayer = computed(() => !isAdminRoute.value && !!audio.currentEpisode)

applyThemeToDocument(localStorage.getItem('theme') || 'dark')
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

:root {
  --bg: #09090b;
  --bg-card: #111113;
  --bg-muted: #18181b;
  --border: #27272a;
  --border-strong: #3f3f46;
  --text: #fafafa;
  --text-muted: #a1a1aa;
  --text-faint: #71717a;
  --primary: #a855f7;
  --primary-hover: #9333ea;
  --primary-light: rgba(168, 85, 247, 0.12);
  --primary-light2: rgba(168, 85, 247, 0.06);
  --primary-border: rgba(168, 85, 247, 0.4);
  --primary-focus: rgba(168, 85, 247, 0.5);
  --primary-light-border: rgba(168, 85, 247, 0.2);
  --amber-light: rgba(245, 158, 11, 0.1);
  --amber-ring: rgba(245, 158, 11, 0.18);
  --amber-focus: rgba(245, 158, 11, 0.5);
  --success: #22c55e;
  --success-border: #16a34a;
  --amber: #f59e0b;
  --red: #ef4444;
  --gradient-premium: linear-gradient(135deg, #a855f7 0%, #ec4899 50%, #f97316 100%);
  --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.5);
  --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.4);
  --shadow-lg: 0 8px 30px rgba(0, 0, 0, 0.5);
  --radius-sm: 8px;
  --radius-md: 12px;
  --radius-lg: 16px;
  --radius-xl: 20px;
  --radius-full: 9999px;
  --nav-height: 56px;
  --player-height: 80px;
  --container: 1200px;
}

[data-theme="light"] {
  --bg: #ffffff;
  --bg-card: #ffffff;
  --bg-muted: #f4f4f5;
  --border: #e4e4e7;
  --border-strong: #d4d4d8;
  --text: #18181b;
  --text-muted: #71717a;
  --text-faint: #a1a1aa;
  --primary: #a855f7;
  --primary-hover: #9333ea;
  --primary-light: rgba(168, 85, 247, 0.12);
  --primary-light2: rgba(168, 85, 247, 0.06);
  --primary-border: rgba(168, 85, 247, 0.4);
  --primary-focus: rgba(168, 85, 247, 0.4);
  --primary-light-border: rgba(168, 85, 247, 0.2);
  --amber-light: rgba(245, 158, 11, 0.12);
  --amber-ring: rgba(245, 158, 11, 0.2);
  --amber-focus: rgba(245, 158, 11, 0.4);
  --success: #22c55e;
  --success-border: #16a34a;
  --amber: #f59e0b;
  --red: #ef4444;
  --gradient-premium: linear-gradient(135deg, #a855f7 0%, #ec4899 50%, #f97316 100%);
  --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
  --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
  --shadow-lg: 0 8px 30px rgba(0, 0, 0, 0.12);
}

* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

html {
  font-size: 16px;
  scroll-behavior: smooth;
}

body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  background: var(--bg);
  color: var(--text);
  min-height: 100vh;
  line-height: 1.5;
  -webkit-font-smoothing: antialiased;
  overflow-x: clip;
  max-width: 100%;
}

#app {
  overflow-x: clip;
  max-width: 100%;
}

a {
  color: inherit;
  text-decoration: none;
}

button {
  font-family: inherit;
  cursor: pointer;
  border: none;
  background: none;
  outline: none;
}

img {
  max-width: 100%;
  display: block;
}

ul {
  list-style: none;
}

textarea,
input {
  font-family: inherit;
  outline: none;
}

::-webkit-scrollbar {
  width: 4px;
  height: 4px;
}

::-webkit-scrollbar-track {
  background: var(--bg);
}

::-webkit-scrollbar-thumb {
  background: var(--border-strong);
  border-radius: 99px;
}

/* Horizontal scroll — hide scrollbar, keep swipe/drag */
.genre-scroll,
.story-scroll,
.write-tags,
.post-filter-tabs,
.scroll-x {
  scrollbar-width: none;
  -ms-overflow-style: none;
}

.genre-scroll::-webkit-scrollbar,
.story-scroll::-webkit-scrollbar,
.write-tags::-webkit-scrollbar,
.post-filter-tabs::-webkit-scrollbar,
.scroll-x::-webkit-scrollbar {
  display: none;
}

.app {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.main {
  flex: 1;
  padding-bottom: 24px;
}

.main-with-player {
  padding-bottom: calc(var(--player-height) + 16px);
}

.main-admin {
  padding-bottom: 0;
}

/* ===== Social Float ===== */
.social-float {
  position: fixed;
  right: calc(12px + env(safe-area-inset-right, 0px));
  bottom: calc(12px + env(safe-area-inset-bottom, 0px));
  z-index: 120;
  display: flex;
  flex-direction: column;
  gap: 8px;
  transition: bottom 0.25s ease;
  pointer-events: none;
}

.social-float-raised {
  bottom: calc(var(--player-height) + 12px + env(safe-area-inset-bottom, 0px));
}

.social-float-auth {
  bottom: calc(12px + env(safe-area-inset-bottom, 0px));
}

.social-btn {
  width: 40px;
  height: 40px;
  border-radius: var(--radius-full);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s, filter 0.2s;
  pointer-events: auto;
  flex-shrink: 0;
  cursor: pointer;
  text-decoration: none;
}

/* Luôn hiển thị màu sắc nhận diện thương hiệu của từng icon */
.social-btn.fb {
  background: #1877f2;
  color: #ffffff;
  border: 1px solid #1877f2;
  box-shadow: 0 4px 12px rgba(24, 119, 242, 0.45);
}

.social-btn.tt {
  background: #010101;
  color: #ffffff;
  border: 1px solid rgba(255, 255, 255, 0.15);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.6);
}

.social-btn.yt {
  background: #ff0000;
  color: #ffffff;
  border: 1px solid #ff0000;
  box-shadow: 0 4px 12px rgba(255, 0, 0, 0.45);
}

.social-btn:hover {
  transform: scale(1.14);
  filter: brightness(1.12);
}

.social-btn.fb:hover {
  box-shadow: 0 6px 18px rgba(24, 119, 242, 0.7);
}

.social-btn.tt:hover {
  background: #111111;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.85);
  border-color: rgba(255, 255, 255, 0.3);
}

.social-btn.yt:hover {
  box-shadow: 0 6px 18px rgba(255, 0, 0, 0.7);
}

.social-btn svg {
  width: 20px;
  height: 20px;
}

@media (max-width: 768px) {
  .social-btn {
    width: 38px;
    height: 38px;
  }
}
</style>
