<template>
  <vs-popup fullscreen :title="title" :active="active" @update:active="$emit('update:active', $event)">
    <div v-if="sub" class="review-grid">
      <!-- Bài làm của học viên -->
      <div class="pane">
        <div class="pane-head">
          <span>Bài làm</span>
          <span class="text-grey sub-time">Nộp lúc {{ sub.submitted_at }}</span>
        </div>
        <div v-if="sub.material_url" class="mb-3">
          <a :href="sub.material_url" target="_blank"><feather-icon icon="FileTextIcon" svgClasses="h-4 w-4" /> Xem đề bài buổi {{ sub.lesson_no }}</a>
        </div>
        <div v-if="sub.media_url" class="media-box">
          <video v-if="isVideo" ref="player" :src="sub.media_url" controls preload="metadata"></video>
          <audio v-else ref="player" :src="sub.media_url" controls preload="metadata"></audio>
        </div>
        <div v-if="sub.text_content" class="essay">{{ sub.text_content }}</div>
        <div v-for="ans in sub.answers" :key="ans.id" class="answer-card">
          <div class="q-label">Part {{ ans.part_no || '-' }} · Câu {{ ans.question_no || '-' }}</div>
          <div class="q-prompt" v-if="questionOf(ans)">{{ questionOf(ans).prompt_text }}</div>
          <div class="essay">{{ ans.answer_text }}</div>
        </div>
      </div>

      <!-- Nhận xét của giáo viên -->
      <div class="pane">
        <div class="pane-head"><span>Nhận xét của giáo viên</span></div>
        <div v-for="ans in sub.answers" :key="'c' + ans.id" class="mb-4">
          <label class="vs-input--label">Câu {{ ans.question_no || '-' }}</label>
          <div class="flex gap-2">
            <vs-textarea class="flex-1 mb-0" rows="2" v-model="ans.teacher_comment" placeholder="Nhận xét câu này" />
            <vs-input class="score-input" type="number" v-model="ans.teacher_score" placeholder="Điểm" />
          </div>
        </div>
        <label class="vs-input--label">Nhận xét chung (*)</label>
        <vs-textarea rows="12" v-model="form.teacher_comment"
          placeholder="VD: Part 1: phát âm rõ, chú ý ending sound...&#10;Part 3: ...&#10;Gợi ý câu trả lời mẫu: ..." />
        <div class="flex items-end justify-between mt-2">
          <div>
            <label class="vs-input--label">Điểm tổng (tuỳ chọn)</label>
            <vs-input type="number" v-model="form.final_total_score" class="score-input-lg" />
          </div>
          <vs-button icon-pack="feather" icon="icon-send" :disabled="!form.teacher_comment" @click="save">
            {{ sub.status === 'reviewed' ? 'Cập nhật nhận xét' : 'Lưu & trả bài' }}
          </vs-button>
        </div>
        <p class="text-grey mt-2 sub-time">💡 Sau khi lưu, học viên mở link sẽ thấy nhận xét này.</p>
      </div>
    </div>
  </vs-popup>
</template>

<script>
import axios from '../../../../http/axios.js'

export default {
  props: {
    submissionId: { type: Number, default: null },
    active: { type: Boolean, default: false }
  },
  data() {
    return { sub: null, form: { teacher_comment: '', final_total_score: '' } }
  },
  computed: {
    title() {
      return this.sub ? `Chấm bài · ${this.sub.student_name} · Buổi ${this.sub.lesson_no}` : 'Chấm bài'
    },
    isVideo() {
      return this.sub && (this.sub.media_mime || '').startsWith('video')
    }
  },
  watch: {
    active(val) {
      if (val && this.submissionId) this.load()
      if (!val && this.$refs.player) this.$refs.player.pause()
    }
  },
  methods: {
    load() {
      this.sub = null
      this.$vs.loading()
      axios.g(`/api/homework/classes/submissions/${this.submissionId}`).then(res => {
        this.$vs.loading.close()
        if (res.data.status != 1) return
        this.sub = res.data.data
        this.form = { teacher_comment: this.sub.teacher_comment || '', final_total_score: this.sub.final_total_score || '' }
      }).catch(() => this.$vs.loading.close())
    },
    questionOf(ans) {
      return (this.sub.questions || []).find(q => q.id == ans.question_id)
    },
    save() {
      const payload = {
        ...this.form,
        answers: this.sub.answers.map(a => ({ id: a.id, teacher_comment: a.teacher_comment, teacher_score: a.teacher_score }))
      }
      this.$vs.loading()
      axios.p(`/api/homework/classes/submissions/${this.sub.id}/review`, payload).then(res => {
        this.$vs.loading.close()
        this.$vs.notify({ text: res.data.message, color: res.data.status == 1 ? 'success' : 'danger', iconPack: 'feather', icon: 'icon-check' })
        if (res.data.status == 1) {
          this.$emit('update:active', false)
          this.$emit('saved')
        }
      }).catch(() => this.$vs.loading.close())
    }
  }
}
</script>

<style scoped>
.review-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media (max-width: 900px) { .review-grid { grid-template-columns: 1fr; } }
.pane { font-size: 14px; color: #3a3a4a; background: #fafafc; border: 1px solid #ececf3; border-radius: 10px; padding: 16px; max-height: 78vh; overflow-y: auto; }
.pane-head { display: flex; justify-content: space-between; font-weight: 700; margin-bottom: 12px; font-size: 15px; }
.media-box video, .media-box audio { width: 100%; border-radius: 8px; background: #000; }
.media-box audio { background: transparent; }
.essay { font-size: 15px; white-space: pre-wrap; background: #fff; border: 1px solid #eee; border-radius: 8px; padding: 12px; line-height: 1.6; margin-bottom: 10px; }
.answer-card { margin-bottom: 14px; }
.q-label { font-weight: 600; color: #7367f0; font-size: 13px; }
.q-prompt { font-size: 13px; color: #777; margin: 4px 0 6px; white-space: pre-wrap; }
.sub-time { font-size: 13px; font-weight: 500; }
.score-input { width: 80px; }
.score-input-lg { width: 120px; }
.gap-2 { gap: 8px; }
</style>
