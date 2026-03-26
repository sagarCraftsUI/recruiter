<template>
  <div v-if="open" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full p-6">
      <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold">Candidate Preview</h3>
        <button class="text-gray-400 hover:text-gray-700" @click="$emit('close')">✕</button>
      </div>

      <p class="font-medium text-gray-900 mb-4">{{ question?.body }}</p>

      <div v-if="question?.type === 'mcq'" class="space-y-2">
        <div
          v-for="(opt, index) in question.options || []"
          :key="index"
          class="border border-gray-200 rounded-lg px-3 py-2 text-sm"
        >
          {{ opt.body }}
        </div>
      </div>

      <textarea
        v-else
        rows="5"
        class="input"
        placeholder="Candidate will type answer here..."
        disabled
      ></textarea>

      <div class="mt-6 text-right">
        <button class="btn-primary" @click="$emit('close')">Close</button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  open: { type: Boolean, default: false },
  question: { type: Object, default: null },
})

defineEmits(['close'])
</script>
