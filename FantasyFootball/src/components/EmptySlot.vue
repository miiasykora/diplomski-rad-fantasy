<template>
  <RouterLink to="/triste" class="empty-slot">
    <span class="es-pos" :class="posCls">{{ pos }}</span>
    <span class="es-plus">+</span>
  </RouterLink>
</template>

<script setup>
import { computed } from 'vue'
const props = defineProps({ pos: String })
const posCls = computed(() => ({
  GK: 'pos-gk', DEF: 'pos-def', MID: 'pos-mid', FWD: 'pos-fwd'
})[props.pos])
</script>

<style scoped>
.empty-slot {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  width: 90px;
  height: 90px;
  border: 2px dashed rgba(255,255,255,0.15);
  border-radius: var(--radius-md);
  cursor: pointer;
  text-decoration: none;
  transition: all var(--transition);
  background: rgba(0,0,0,0.2);
}

.empty-slot:hover {
  border-color: var(--accent-green);
  background: rgba(0,208,132,0.06);
}

.es-pos {
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.06em;
}

.es-plus {
  font-size: 1.4rem;
  font-weight: 300;
  color: rgba(255,255,255,0.25);
  line-height: 1;
}

.empty-slot:hover .es-plus {
  color: var(--accent-green);
}
</style>
