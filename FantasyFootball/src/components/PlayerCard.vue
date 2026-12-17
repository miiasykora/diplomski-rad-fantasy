<template>
  <div class="player-card" :class="{ captain: isCaptain, vice: isVice }">
    <div class="pc-badge-row">
      <span class="pc-pos" :class="posCls">{{ player.pozicija || player.position }}</span>
      <span class="pc-crown" v-if="isCaptain" title="Kapetan">
        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>
      </span>
      <span class="pc-crown vice" v-else-if="isVice" title="Zamjenski kapetan">
        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
      </span>
    </div>
    <div class="pc-name">{{ shortName(player.ime || player.name) }}</div>
    <div class="pc-club">{{ player.klub || player.club }}</div>
    <div class="pc-pts">{{ player.ukupni_bodovi ?? player.points }} <small>pts</small></div>


    <div class="pc-actions">
      <button class="pc-action-btn remove" @click.stop="$emit('remove')" title="Ukloni">X</button>
      <button class="pc-action-btn captain-btn" @click.stop="$emit('setCaptain')" title="Postavi kapetana">C</button>
      <button class="pc-action-btn vice-btn" @click.stop="$emit('setVice')" title="Zamjenski kapetan">V</button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  player: Object,
  isCaptain: Boolean,
  isVice: Boolean
})

defineEmits(['remove', 'setCaptain', 'setVice'])

const posCls = computed(() => ({
  GK: 'pos-gk-bg', DEF: 'pos-def-bg', MID: 'pos-mid-bg', FWD: 'pos-fwd-bg'
})[props.player.pozicija || props.player.position])

function shortName(name) {
  const parts = name.split(' ')
  if (parts.length === 1) return name
  return parts[parts.length - 1]
}
</script>

<style scoped>
.player-card {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  width: 90px;
  padding: 10px 8px 8px;
  background: rgba(0, 0, 0, 0.6);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255,255,255,0.12);
  border-radius: var(--radius-md);
  cursor: pointer;
  transition: all var(--transition);
  animation: popIn 0.25s ease;
}

@keyframes popIn {
  from { opacity: 0; transform: scale(0.85); }
  to   { opacity: 1; transform: scale(1); }
}

.player-card:hover { border-color: rgba(255,255,255,0.3); transform: translateY(-3px); }
.player-card.captain { border-color: var(--accent-gold); box-shadow: 0 0 12px rgba(245,158,11,0.3); }
.player-card.vice    { border-color: var(--accent-blue);  box-shadow: 0 0 10px rgba(59,130,246,0.2); }

.pc-badge-row {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-bottom: 2px;
}

.pc-pos {
  font-size: 0.6rem;
  font-weight: 700;
  padding: 2px 7px;
  border-radius: 999px;
  letter-spacing: 0.06em;
}

.pc-crown { font-size: 0.75rem; }

.pc-name {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--text-primary);
  text-align: center;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 82px;
}

.pc-club {
  font-size: 0.6rem;
  color: var(--text-muted);
  text-align: center;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 82px;
}

.pc-pts {
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--accent-green);
}

.pc-pts small { font-size: 0.6rem; color: var(--text-muted); }


.pc-actions {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0,0,0,0.8);
  border-radius: var(--radius-md);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  opacity: 0;
  transition: opacity var(--transition);
}

.player-card:hover .pc-actions { opacity: 1; }

.pc-action-btn {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  border: none;
  cursor: pointer;
  font-size: 0.7rem;
  font-weight: 800;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform var(--transition);
}

.pc-action-btn:hover { transform: scale(1.15); }

.remove      { background: var(--accent-red); color: #fff; }
.captain-btn { background: var(--accent-gold); color: #000; }
.vice-btn    { background: var(--accent-blue); color: #fff; }
</style>
