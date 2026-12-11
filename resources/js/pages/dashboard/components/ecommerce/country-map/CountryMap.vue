<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import {
  VectorMapInstance,
  VectorMapMarker,
  createVectorMap,
} from '../../../../../shared/components/maps/vector-map/jvectormap';
const defaultMarkers: VectorMapMarker[] = [
  { name: 'USA', coords: [37.2580397, -104.657039] },
  { name: 'France', coords: [46.2276, 2.2137] },
  { name: 'Yemen', coords: [1.3521, 103.8198] },
  { name: 'United Kingdom', coords: [55.3781, -3.436] },
];
const props = withDefaults(defineProps<{ mapColor?: string; markers?: VectorMapMarker[] }>(), {
  markers: () => [
    { name: 'USA', coords: [37.2580397, -104.657039] },
    { name: 'France', coords: [46.2276, 2.2137] },
    { name: 'Yemen', coords: [1.3521, 103.8198] },
    { name: 'United Kingdom', coords: [55.3781, -3.436] },
  ],
})
const emit = defineEmits<{}>()
const zone = { run: (fn: any) => fn(), runOutsideAngular: (fn: any) => fn() } as any
const chartdivEl = useTemplateRef<HTMLElement>('chartdivEl')
const chartdiv = { get nativeElement() { return chartdivEl.value } } as any
const mapColor = computed(() => props.mapColor)
const markers = computed(() => props.markers)
const map = ref<VectorMapInstance>()
onMounted(() => {
    zone.runOutsideAngular(() => {
      map.value = createVectorMap(chartdivEl.value as HTMLElement, {
        map: 'world',
        markers: markers.value,
        markerStyle: { initial: { fill: '#465FFF', r: 4 } },
        regionStyle: {
          initial: {
            fill: mapColor.value || '#D0D5DD',
            fillOpacity: 1,
            stroke: 'none',
            strokeWidth: 0,
            strokeOpacity: 0,
          },
          hover: { fillOpacity: 0.7, cursor: 'pointer', fill: '#465fff', stroke: 'none' },
          selected: { fill: '#465FFF' },
          selectedHover: {},
        },
      });
    });
  })
onUnmounted(() => {
    map.value?.destroy();
  })

</script>

<template>
<div style="width: 100%; height: 100%; direction: ltr; text-align: left;" ref="chartdivEl"></div>
</template>
