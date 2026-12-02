<template>
  <div v-if="visible" class="vip-promo-banner" role="status">
    <i class="ri-vip-crown-2-fill vip-promo-icon"></i>
    <div class="vip-promo-text">
      <strong>Ưu đãi đặc biệt:</strong>
      <span>
        {{ auth.isAuthenticated ? 'Bạn có thể thưởng thức toàn bộ truyện VIP miễn phí!' : 'Đăng nhập để thưởng thức toàn bộ truyện VIP miễn phí!' }}
         Còn <b>{{ remaining }}</b> (đến {{ untilLabel }})
      </span>
    </div>
    <button v-if="!auth.isAuthenticated" type="button" class="vip-promo-cta" @click="$router.push('/auth')">Đăng nhập</button>
    <button type="button" class="vip-promo-close" aria-label="Đóng" @click="dismiss">
      <i class="ri-close-line"></i>
    </button>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import ApiService from '@/services/ApiService'
import { extractApiPayload } from '@/utils/helpers'
import { useAuthStore } from '@/stores/authStore'

const auth = useAuthStore()
const until = ref(null)
const now = ref(Date.now())
const dismissedFor = ref(sessionStorage.getItem('vip_promo_dismissed'))
let timer = null

const untilMs = computed(() => (until.value ? new Date(until.value).getTime() : 0))
const visible = computed(() => untilMs.value > now.value && dismissedFor.value !== until.value)
const untilLabel = computed(() =>
  new Date(untilMs.value).toLocaleString('vi-VN', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' })
)
const remaining = computed(() => {
  const diff = Math.max(0, untilMs.value - now.value)
  const d = Math.floor(diff / 86400000)
  const h = Math.floor((diff % 86400000) / 3600000)
  const m = Math.floor((diff % 3600000) / 60000)
  if (d > 0) return `${d} ngày ${h} giờ`
  if (h > 0) return `${h} giờ ${m} phút`
  return `${m} phút`
})

function dismiss() {
  dismissedFor.value = until.value
  sessionStorage.setItem('vip_promo_dismissed', until.value)
}

onMounted(async () => {
  try {
    const payload = extractApiPayload(await ApiService.get('/site/vip-promo'))
    until.value = payload?.active ? payload.until : null
  } catch {
    until.value = null
  }
  timer = setInterval(() => { now.value = Date.now() }, 30000)
})
onBeforeUnmount(() => clearInterval(timer))
</script>

<style scoped>
.vip-promo-banner {
  position: relative; z-index: 60; display: flex; align-items: center; justify-content: center; gap: 12px;
  padding: 10px 48px 10px 16px; color: #fff; font-size: 14px;
  background: linear-gradient(90deg, #7c3aed, #db2777, #f97316);
  box-shadow: 0 2px 12px rgba(219, 39, 119, 0.35);
}
.vip-promo-icon { font-size: 22px; color: #fde68a; flex-shrink: 0; }
.vip-promo-text { display: flex; flex-wrap: wrap; gap: 4px 8px; align-items: baseline; }
.vip-promo-text strong { font-weight: 800; }
.vip-promo-cta {
  flex-shrink: 0; padding: 6px 16px; border: none; border-radius: 999px; cursor: pointer;
  font-weight: 700; color: #be185d; background: #fff;
}
.vip-promo-cta:hover { filter: brightness(0.95); }
.vip-promo-close {
  position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
  width: 28px; height: 28px; display: grid; place-items: center; cursor: pointer;
  color: #fff; background: rgba(255, 255, 255, 0.18); border: none; border-radius: 50%; font-size: 18px;
}
.vip-promo-close:hover { background: rgba(255, 255, 255, 0.32); }
@media (max-width: 640px) {
  .vip-promo-banner { font-size: 12.5px; padding: 8px 40px 8px 12px; gap: 8px; }
}
</style>