<template>
  <div ref="root" class="dtp">
    <button ref="field" type="button" class="dtp-field" :class="{ open }" @click="toggle">
      <i class="ri-calendar-event-line"></i>
      <span :class="{ placeholder: !modelValue }">{{ display }}</span>
      <i class="ri-arrow-down-s-line dtp-caret"></i>
    </button>

    <Teleport to="body">
      <div v-if="open" ref="pop" class="dtp-pop" :style="popStyle">
        <div class="dtp-body">
          <div class="dtp-cal">
            <div class="dtp-head">
              <button type="button" class="dtp-nav" @click="shiftMonth(-1)"><i class="ri-arrow-left-s-line"></i></button>
              <strong>Tháng {{ viewMonth + 1 }}, {{ viewYear }}</strong>
              <button type="button" class="dtp-nav" @click="shiftMonth(1)"><i class="ri-arrow-right-s-line"></i></button>
            </div>
            <div class="dtp-grid dtp-week">
              <span v-for="w in weekdays" :key="w">{{ w }}</span>
            </div>
            <div class="dtp-grid">
              <button
                v-for="c in cells"
                :key="c.key"
                type="button"
                class="dtp-day"
                :class="{ muted: !c.current, today: c.isToday, selected: c.isSelected }"
                @click="pickDay(c)"
              >{{ c.day }}</button>
            </div>
          </div>

          <div class="dtp-time">
            <div class="dtp-col">
              <div class="dtp-col-title">Giờ</div>
              <div class="dtp-col-list">
                <button v-for="h in 24" :key="h" type="button" class="dtp-opt" :class="{ on: hour === h - 1 }" @click="setHour(h - 1)">{{ pad(h - 1) }}</button>
              </div>
            </div>
            <div class="dtp-col">
              <div class="dtp-col-title">Phút</div>
              <div class="dtp-col-list">
                <button v-for="m in minutes" :key="m" type="button" class="dtp-opt" :class="{ on: minute === m }" @click="setMinute(m)">{{ pad(m) }}</button>
              </div>
            </div>
          </div>
        </div>

        <div class="dtp-foot">
          <button type="button" class="dtp-link" @click="goToday">Hôm nay</button>
          <button type="button" class="dtp-ok" @click="apply">Chọn</button>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick, onMounted, onBeforeUnmount } from 'vue'

const props = defineProps({ modelValue: { type: String, default: null } })
const emit = defineEmits(['update:modelValue'])

const weekdays = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN']
const minutes = [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55]
const pad = (n) => String(n).padStart(2, '0')

const root = ref(null)
const field = ref(null)
const pop = ref(null)
const popStyle = ref({})
const open = ref(false)
const viewYear = ref(new Date().getFullYear())
const viewMonth = ref(new Date().getMonth())
const selY = ref(null)
const selM = ref(null)
const selD = ref(null)
const hour = ref(23)
const minute = ref(59)

function syncFromModel() {
  const m = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/.exec(props.modelValue || '')
  if (m) {
    selY.value = +m[1]; selM.value = +m[2] - 1; selD.value = +m[3]
    hour.value = +m[4]; minute.value = +m[5]
    viewYear.value = selY.value; viewMonth.value = selM.value
  } else {
    selY.value = selM.value = selD.value = null
  }
}
watch(() => props.modelValue, syncFromModel, { immediate: true })

const display = computed(() => {
  if (selD.value === null) return 'Chọn ngày giờ hết hạn'
  return `${pad(selD.value)}/${pad(selM.value + 1)}/${selY.value} - ${pad(hour.value)}:${pad(minute.value)}`
})

const cells = computed(() => {
  const first = new Date(viewYear.value, viewMonth.value, 1)
  const offset = (first.getDay() + 6) % 7
  const start = new Date(viewYear.value, viewMonth.value, 1 - offset)
  const now = new Date()
  return Array.from({ length: 42 }, (_, i) => {
    const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i)
    return {
      key: i,
      day: d.getDate(),
      y: d.getFullYear(),
      m: d.getMonth(),
      current: d.getMonth() === viewMonth.value,
      isToday: d.toDateString() === now.toDateString(),
      isSelected: d.getFullYear() === selY.value && d.getMonth() === selM.value && d.getDate() === selD.value,
    }
  })
})

function place() {
  const r = field.value?.getBoundingClientRect()
  if (!r) return
  const w = Math.min(540, window.innerWidth - 16)
  const vh = window.innerHeight
  const h = pop.value?.offsetHeight || 420
  const left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8))
  const spaceBelow = vh - r.bottom - 16
  const spaceAbove = r.top - 16
  let top
  if (h <= spaceBelow) top = r.bottom + 8
  else if (h <= spaceAbove) top = r.top - h - 8
  else top = Math.max(8, Math.min(r.bottom + 8, vh - h - 8))
  popStyle.value = {
    left: left + 'px',
    top: top + 'px',
    width: w + 'px',
    maxHeight: vh - 16 + 'px',
    overflowY: 'auto',
  }
}
function toggle() {
  open.value = !open.value
  if (open.value) {
    place()
    nextTick(place)
  }
}
function shiftMonth(n) {
  const d = new Date(viewYear.value, viewMonth.value + n, 1)
  viewYear.value = d.getFullYear(); viewMonth.value = d.getMonth()
}
function pickDay(c) {
  selY.value = c.y; selM.value = c.m; selD.value = c.day
  viewYear.value = c.y; viewMonth.value = c.m
  emitValue()
}
function emitValue() {
  if (selD.value === null) return
  emit('update:modelValue', `${selY.value}-${pad(selM.value + 1)}-${pad(selD.value)}T${pad(hour.value)}:${pad(minute.value)}`)
}
function goToday() {
  const n = new Date()
  selY.value = n.getFullYear(); selM.value = n.getMonth(); selD.value = n.getDate()
  viewYear.value = selY.value; viewMonth.value = selM.value
  emitValue()
}
function setHour(h) { hour.value = h; if (selD.value === null) goToday(); else emitValue() }
function setMinute(m) { minute.value = m; if (selD.value === null) goToday(); else emitValue() }
function apply() {
  if (selD.value === null) goToday()
  emitValue()
  open.value = false
}

function onDocClick(e) {
  if (open.value && !root.value?.contains(e.target) && !pop.value?.contains(e.target)) open.value = false
}
onMounted(() => {
  document.addEventListener('mousedown', onDocClick)
  window.addEventListener('resize', place)
  window.addEventListener('scroll', place, true)
})
onBeforeUnmount(() => {
  document.removeEventListener('mousedown', onDocClick)
  window.removeEventListener('resize', place)
  window.removeEventListener('scroll', place, true)
})
</script>

<style>
.dtp { position: relative; width: 100%; }
.dtp-field {
  display: flex; align-items: center; gap: 10px; width: 100%; padding: 11px 14px; cursor: pointer;
  color: #f1f5f9; font-size: 14px; text-align: left;
  background: rgba(255, 255, 255, 0.04); border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 10px;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.dtp-field:hover, .dtp-field.open { border-color: #a855f7; box-shadow: 0 0 0 3px rgba(168, 85, 247, 0.15); }
.dtp-field .placeholder { color: #94a3b8; }
.dtp-field > span { flex: 1; }
.dtp-caret { color: #94a3b8; }

.dtp-pop {
  position: fixed; z-index: 9999; padding: 16px; box-sizing: border-box;
  background: #15101f; border: 1px solid rgba(168, 85, 247, 0.35); border-radius: 14px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
}
.dtp-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; color: #f1f5f9; }
.dtp-nav {
  width: 30px; height: 30px; display: grid; place-items: center; cursor: pointer; color: #e9d5ff;
  background: rgba(168, 85, 247, 0.12); border: none; border-radius: 8px;
}
.dtp-nav:hover { background: rgba(168, 85, 247, 0.3); }
.dtp-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
.dtp-week { margin-bottom: 6px; }
.dtp-week span { text-align: center; font-size: 12px; font-weight: 600; color: #94a3b8; }
.dtp-day {
  aspect-ratio: 1; border: none; border-radius: 50%; cursor: pointer; font-size: 13px;
  color: #e2e8f0; background: transparent; transition: background 0.15s;
}
.dtp-day:hover { background: rgba(168, 85, 247, 0.25); }
.dtp-day.muted { color: #475569; }
.dtp-day.today { box-shadow: inset 0 0 0 1px #a855f7; }
.dtp-day.selected { color: #fff; font-weight: 700; background: linear-gradient(135deg, #a855f7, #ec4899); }

.dtp-body { display: flex; gap: 16px; }
.dtp-cal { flex: 1; min-width: 0; }
.dtp-time { display: flex; gap: 8px; padding-left: 16px; border-left: 1px solid rgba(255, 255, 255, 0.08); }
.dtp-col { display: flex; flex-direction: column; }
.dtp-col-title { text-align: center; font-size: 12px; font-weight: 600; color: #94a3b8; margin-bottom: 6px; }
.dtp-col-list { display: grid; gap: 4px; }
.dtp-col:first-child .dtp-col-list { grid-template-columns: repeat(4, 34px); }
.dtp-col:last-child .dtp-col-list { grid-template-columns: repeat(3, 34px); }
.dtp-opt { padding: 7px 0; border: none; border-radius: 8px; cursor: pointer; font-size: 13px; color: #e2e8f0; background: transparent; }
.dtp-opt:hover { background: rgba(168, 85, 247, 0.25); }
.dtp-opt.on { color: #fff; font-weight: 700; background: linear-gradient(135deg, #a855f7, #ec4899); }
.dtp-foot { display: flex; padding-top: 12px; margin-top: 12px; border-top: 1px solid rgba(255, 255, 255, 0.08); align-items: center; justify-content: space-between; }
.dtp-link { background: none; border: none; color: #c084fc; cursor: pointer; font-size: 13px; }
.dtp-link:hover { text-decoration: underline; }
.dtp-ok {
  padding: 8px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; color: #fff;
  background: linear-gradient(135deg, #a855f7, #ec4899);
}
.dtp-ok:hover { filter: brightness(1.1); }
</style>

