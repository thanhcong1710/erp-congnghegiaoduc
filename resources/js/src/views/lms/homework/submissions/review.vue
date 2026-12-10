<template>
  <div id="page-hw-review" class="rv">
    <div v-if="sub" class="rv-wrap">
      <!-- Đầu trang: học viên + điều hướng -->
      <div class="rv-head">
        <div class="head-top">
          <router-link :to="`/lms/homework/classes/${sub.class_id}`" class="back">‹ Lớp {{ sub.cls_name }}</router-link>
          <div class="nav">
            <button class="nav-btn" :disabled="!sub.nav.prev" title="Bài trước" @click="go(sub.nav.prev)">‹</button>
            <span class="nav-pos">{{ sub.nav.position }}/{{ sub.nav.total }}</span>
            <button class="nav-btn" :disabled="!sub.nav.next" title="Bài sau" @click="go(sub.nav.next)">›</button>
          </div>
        </div>
        <div class="student">
          <div class="avatar">{{ initials(sub.student_name) }}</div>
          <div class="min-w-0 flex-1">
            <div class="st-name">{{ sub.student_name }}</div>
            <div class="st-sub">{{ isSpeaking ? '🎤' : '✍️' }} Buổi {{ sub.lesson_no }} · nộp {{ fmtDateTime(sub.submitted_at) }}
              <span v-if="late" class="late">trễ hạn</span>
            </div>
          </div>
          <span :class="['status', sub.status === 'reviewed' ? 'done' : 'todo']">{{ sub.status === 'reviewed' ? '✓ Đã chấm' : '⏳ Chờ chấm' }}</span>
        </div>
        <button v-if="sub.nav.next_pending && sub.nav.next_pending !== sub.id" class="pending-link" @click="go(sub.nav.next_pending)">
          ⏭ Bài chờ chấm tiếp theo · còn {{ sub.nav.pending - (sub.status === 'reviewed' ? 0 : 1) }} bài
        </button>
        <!-- Thanh AI -->
        <div v-if="sub.media_url || items.some(i => i.a)" class="ai-bar">
          <button class="ai-btn" :disabled="aiBusy" @click="runAi(null, 'grade', aiHasResult)">
            🤖 {{ aiBusy ? 'AI đang chấm...' : (isSpeaking ? (aiHasResult ? 'AI phân tích lại' : 'AI phân tích bài nói') : (aiPendingCount ? `AI chấm ${aiPendingCount} câu còn lại` : 'AI chấm lại cả bài')) }}
          </button>
          <button v-if="!isSpeaking && aiSuggestedCount" class="ai-btn light" @click="applyAll">✓ Dùng tất cả gợi ý ({{ aiSuggestedCount }})</button>
          <span v-if="aiBusy" class="spin"></span>
        </div>
      </div>

      <!-- SPEAKING: kết quả AI -->
      <section v-if="isSpeaking && ai && (ai.status === 'done' || ai.status === 'error')" class="card ai-card">
        <div class="card-title">🤖 AI gợi ý <span class="ai-note">chỉ tham khảo – phát âm do AI ước lượng</span></div>
        <div v-if="ai.status === 'error'" class="ai-error">⚠️ AI lỗi: {{ ai.error }}</div>
        <template v-else-if="ai.feedback">
          <div class="ai-summary">
            <b v-if="ai.feedback.raw_max">Điểm thô AI: {{ ai.feedback.raw_total }}/{{ ai.feedback.raw_max }}</b>
            <div class="ai-overall">{{ ai.feedback.overall_vi }}</div>
          </div>
          <div v-for="q in ai.feedback.questions" :key="q.q + '-' + q.start" class="sp-q">
            <div class="sp-head">
              <span class="q-no">Q{{ q.q }}</span>
              <button class="time-btn" @click="seek(q.start)">▶ {{ fmtSec(q.start) }}–{{ fmtSec(q.end) }}</button>
              <span class="q-scored">{{ q.score }}/{{ q.max }}</span>
              <span v-if="q.confidence !== undefined && q.confidence < 0.6" class="low-conf">độ tin cậy thấp</span>
            </div>
            <div class="transcript">“{{ q.transcript }}”</div>
            <div class="sp-comment">{{ q.comment_vi }}</div>
            <div v-if="q.suggestion" class="sp-suggest">💡 {{ q.suggestion }}</div>
          </div>
          <div class="ai-actions">
            <button class="chip strong" @click="insertSpeakingComment">⤵ Chèn nhận xét theo Part vào ô nhận xét chung</button>
            <button v-if="ai.feedback.raw_max" class="chip" @click="form.final_total_score = ai.feedback.raw_total; totalTouched = true; dirty = true">Dùng điểm AI</button>
          </div>
        </template>
      </section>

      <!-- SPEAKING: video/audio học viên nộp -->
      <section v-if="sub.media_url" class="card">
        <div class="card-title">🎬 Bài nói của học viên</div>
        <video v-if="isVideo" ref="player" :src="sub.media_url" controls playsinline preload="metadata" class="media"></video>
        <audio v-else ref="player" :src="sub.media_url" controls preload="metadata" class="media-audio"></audio>
        <div class="speed">
          Tốc độ:
          <button v-for="r in [0.75, 1, 1.25, 1.5]" :key="r" :class="['chip', { on: rate === r }]" @click="setRate(r)">{{ r }}x</button>
        </div>
        <div class="ref-links">
          <a v-if="sub.test_video_url" :href="sub.test_video_url" target="_blank">▶️ Video TEST</a>
          <a v-if="sub.sample_video_url" :href="sub.sample_video_url" target="_blank">💡 Video SAMPLE</a>
        </div>
      </section>

      <!-- WRITING: bài viết tự do (buổi chưa có câu hỏi) -->
      <section v-if="sub.text_content" class="card">
        <div class="card-title">📝 Bài viết</div>
        <div class="answer">{{ sub.text_content }}</div>
        <a v-if="sub.material_url" :href="sub.material_url" target="_blank" class="small-link">📎 Xem đề</a>
      </section>

      <!-- WRITING: từng câu -->
      <section v-for="item in items" :key="item.q.id" :class="['card', 'q-card', { empty: !item.a }]">
        <div class="q-head">
          <span class="q-no">Câu {{ item.q.question_no }}</span>
          <span class="q-title">{{ item.q.title }}</span>
          <span v-if="item.a && item.a.teacher_score !== null && item.a.teacher_score !== ''" class="q-scored">{{ item.a.teacher_score }}/{{ item.q.max_score }}</span>
        </div>
        <div v-if="item.q.keywords" class="kws"><span v-for="k in splitKw(item.q.keywords)" :key="k" class="kw">{{ k }}</span></div>
        <img v-if="item.q.image_url" :src="item.q.image_url" class="q-img" @click="zoomSrc = item.q.image_url" />
        <details v-if="item.q.prompt_text && item.q.question_type !== 'picture'" class="q-prompt">
          <summary>Xem đề {{ item.q.question_type === 'email' ? 'email' : '' }}</summary>
          <div>{{ item.q.prompt_text }}</div>
        </details>

        <template v-if="item.a">
          <div class="answer">{{ item.a.answer_text }}</div>
          <div class="answer-meta">{{ wordCount(item.a.answer_text) }} từ</div>

          <!-- AI gợi ý cho câu này -->
          <div v-if="aiOf(item) && aiOf(item).ai_status === 'processing'" class="ai-box muted"><span class="spin"></span> AI đang chấm câu này...</div>
          <div v-else-if="aiOf(item) && aiOf(item).ai_status === 'queued' && !aiOf(item).ai_feedback" class="ai-box muted">
            🌙 AI sẽ chấm sẵn câu này trong đêm.
            <button class="chip" :disabled="aiBusy" @click="runAi([item.q.id])">Chấm ngay</button>
          </div>
          <div v-else-if="aiOf(item) && aiOf(item).ai_feedback" class="ai-box">
            <div class="ai-head">
              <span>🤖 AI: <b>{{ aiOf(item).ai_feedback.score === null ? '—' : aiOf(item).ai_feedback.score }}/{{ item.q.max_score }}</b></span>
              <span v-for="c in checkBadges(aiOf(item).ai_feedback.checks)" :key="c.text" :class="['check', c.ok ? 'ok' : 'bad']">{{ c.ok ? '✓' : '✗' }} {{ c.text }}</span>
              <span v-if="aiOf(item).ai_feedback.confidence !== null && aiOf(item).ai_feedback.confidence < 0.6" class="low-conf">cần xem lại</span>
              <span v-if="canVote" class="votes">
                <button :class="['vote', { on: vote(item, 'score') === 1 }]" title="Điểm AI hợp lý" @click="sendVote(item, 'score', -1, 1)">👍</button>
                <button :class="['vote', { on: vote(item, 'score') === -1 }]" title="Điểm AI chưa đúng" @click="sendVote(item, 'score', -1, -1)">👎</button>
              </span>
            </div>
            <div v-if="aiOf(item).ai_feedback.rules && aiOf(item).ai_feedback.rules.length" class="ai-rules">
              AI chấm {{ aiOf(item).ai_feedback.ai_raw_score }} → hạ điểm: {{ aiOf(item).ai_feedback.rules.join('; ') }}
            </div>
            <div v-for="(e, ei) in aiOf(item).ai_feedback.errors" :key="ei" class="ai-err">
              <span v-if="e.sentence" class="sent">Câu {{ e.sentence }}</span>
              <span v-if="e.type" :class="['etype', e.type]">{{ errorTypeLabel(e.type) }}</span>
              <s>{{ e.original }}</s> → <b>{{ e.fix }}</b> <span>· {{ e.explain_vi }}</span>
              <span v-if="canVote" class="votes">
                <button :class="['vote', { on: vote(item, 'error', ei) === 1 }]" title="AI nói đúng" @click="sendVote(item, 'error', ei, 1)">👍</button>
                <button :class="['vote', { on: vote(item, 'error', ei) === -1 }]" title="AI nói sai" @click="sendVote(item, 'error', ei, -1)">👎</button>
              </span>
            </div>
            <div v-if="aiOf(item).ai_feedback.suggestion" class="ai-suggest">💡 {{ aiOf(item).ai_feedback.suggestion }}</div>
            <div class="ai-comment">{{ aiOf(item).ai_feedback.comment_vi }}</div>
            <div class="ai-actions">
              <button class="chip strong" @click="applyAi(item)">✓ Dùng gợi ý</button>
              <button class="chip" :disabled="aiBusy" @click="runAi([item.q.id], 'grade', true)">↻ Chấm lại</button>
              <button v-if="item.q.question_type !== 'picture'" class="chip" :disabled="aiBusy" @click="runAi([item.q.id], 'upgrade_band')">✨ Nâng band</button>
            </div>
            <div v-if="aiOf(item).ai_upgrade" class="ai-upgrade">
              <div class="up-title">✨ Bài nâng band</div>
              <div class="up-text">{{ aiOf(item).ai_upgrade.upgraded }}</div>
              <ul><li v-for="(m, mi) in aiOf(item).ai_upgrade.improvements_vi" :key="mi">{{ m }}</li></ul>
              <button class="chip" @click="appendComment(item.a, 'Bài tham khảo nâng band:\n' + aiOf(item).ai_upgrade.upgraded)">⤵ Thêm vào nhận xét</button>
            </div>
          </div>
          <button v-else class="ai-ask" :disabled="aiBusy" @click="runAi([item.q.id])">🤖 Gợi ý AI cho câu này</button>

          <div class="score-row">
            <span class="lbl">Điểm</span>
            <button v-for="n in range(item.q.max_score)" :key="n" :class="['score', { on: String(item.a.teacher_score) === String(n) }]"
              @click="setScore(item.a, n)">{{ n }}</button>
          </div>
          <div class="quick">
            <button v-for="t in quickComments(item.q)" :key="t" class="chip" @click="appendComment(item.a, t)">{{ t }}</button>
          </div>
          <textarea v-model="item.a.teacher_comment" rows="2" class="input" placeholder="Nhận xét / sửa câu này..." @input="dirty = true"></textarea>
        </template>
        <div v-else class="no-answer">Học viên chưa làm câu này</div>
      </section>

      <!-- Nhận xét chung -->
      <section class="card">
        <div class="card-title">💬 Nhận xét chung</div>
        <div class="quick">
          <button v-if="isSpeaking" class="chip strong" @click="insertPartTemplate">+ Khung Part 1–5</button>
          <button v-for="t in overallQuick" :key="t" class="chip" @click="appendOverall(t)">{{ t }}</button>
        </div>
        <textarea v-model="form.teacher_comment" rows="7" class="input" @input="dirty = true"
          :placeholder="isSpeaking ? 'Part 1: phát âm rõ, chú ý ending sound...\nPart 3: ...' : 'Nhận xét chung về bài làm...'"></textarea>
        <p v-if="sub.reviewed_at" class="small-muted">Chấm lần cuối {{ fmtDateTime(sub.reviewed_at) }}<template v-if="sub.reviewer_name"> bởi {{ sub.reviewer_name }}</template></p>
      </section>
      <div class="spacer"></div>

      <!-- Thanh lưu dính đáy -->
      <div class="save-bar">
        <div class="total">
          <span class="lbl">Điểm tổng</span>
          <input v-model="form.final_total_score" type="number" inputmode="decimal" class="total-input" @input="totalTouched = true; dirty = true" />
          <span v-if="maxTotal" class="max">/{{ maxTotal }}</span>
        </div>
        <button class="btn btn-light" :disabled="saving || !canSave" @click="save(false)">Lưu</button>
        <button class="btn btn-primary" :disabled="saving || !canSave" @click="save(true)">{{ saving ? 'Đang lưu...' : (hasNext ? 'Lưu & tiếp ›' : 'Lưu & trả bài') }}</button>
      </div>
    </div>

    <div v-if="zoomSrc" class="zoom" @click="zoomSrc = null"><img :src="zoomSrc" /></div>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

const QUICK = {
  picture: ['👍 Tốt', 'Sai ngữ pháp', 'Thiếu từ khoá', 'Sai dạng từ khoá', 'Không đúng nội dung tranh', 'Sai chính tả'],
  email: ['👍 Đủ yêu cầu', 'Thiếu yêu cầu đề bài', 'Thiếu lời chào / kết', 'Sai ngữ pháp', 'Câu chưa tự nhiên', 'Nên dùng từ trang trọng hơn'],
  essay: ['👍 Bố cục tốt', 'Thiếu mở bài / kết bài', 'Luận điểm chưa rõ', 'Thiếu ví dụ', 'Sai ngữ pháp', 'Từ vựng còn đơn giản'],
  text: ['👍 Tốt', 'Sai ngữ pháp', 'Thiếu ý', 'Sai chính tả']
}

export default {
  data() {
    return {
      sub: null,
      form: { teacher_comment: '', final_total_score: '' },
      saving: false,
      dirty: false,
      totalTouched: false,
      rate: 1,
      zoomSrc: null,
      ai: null,
      aiBusy: false
    }
  },
  computed: {
    isSpeaking() {
      return this.sub && this.sub.product_id == 28
    },
    isVideo() {
      return this.sub && (this.sub.media_mime || '').startsWith('video')
    },
    late() {
      return this.sub && this.sub.deadline_at && this.sub.submitted_at > this.sub.deadline_at
    },
    // Ghép câu hỏi (bỏ tiêu đề) với câu trả lời tương ứng
    items() {
      if (!this.sub) return []
      const byQ = {}
      this.sub.answers.forEach(a => { byQ[a.question_id] = a })
      return this.sub.questions.filter(q => q.question_type !== 'section').map(q => ({ q, a: byQ[q.id] || null }))
    },
    maxTotal() {
      return this.items.reduce((s, it) => s + Number(it.q.max_score || 0), 0)
    },
    autoTotal() {
      const scored = this.items.filter(it => it.a && it.a.teacher_score !== null && it.a.teacher_score !== '')
      return scored.length ? scored.reduce((s, it) => s + Number(it.a.teacher_score), 0) : ''
    },
    overallQuick() {
      return this.isSpeaking
        ? ['👍 Phát âm rõ ràng', 'Chú ý ending sound', 'Chú ý ngữ điệu', 'Nói to, tự tin hơn', 'Trả lời đủ ý']
        : ['👍 Làm bài tốt', 'Cần ôn lại thì động từ', 'Chú ý mạo từ a/an/the', 'Chú ý chính tả']
    },
    canSave() {
      return !!(this.form.teacher_comment || '').trim() || this.items.some(it => it.a && (it.a.teacher_comment || it.a.teacher_score !== null && it.a.teacher_score !== ''))
    },
    // ===== AI =====
    aiHasResult() {
      if (!this.ai) return false
      return this.isSpeaking ? this.ai.status === 'done' : this.ai.answers.some(a => a.ai_feedback)
    },
    // Số câu đã làm nhưng chưa có gợi ý AI
    aiPendingCount() {
      return this.items.filter(it => it.a && !(this.aiOf(it) && this.aiOf(it).ai_feedback)).length
    },
    aiSuggestedCount() {
      return this.items.filter(it => it.a && this.aiOf(it) && this.aiOf(it).ai_feedback).length
    },
    canVote() {
      return !!(this.ai && this.ai.feedback_ready)
    },
    hasNext() {
      return this.sub && (this.sub.nav.next_pending || this.sub.nav.next)
    }
  },
  watch: {
    '$route.params.id'() {
      this.load()
    },
    // Điểm tổng tự cộng từ điểm từng câu (trừ khi giáo viên tự sửa)
    autoTotal(val) {
      if (!this.totalTouched) this.form.final_total_score = val
    }
  },
  created() {
    this.load()
    window.addEventListener('beforeunload', this.beforeUnload)
  },
  beforeDestroy() {
    clearTimeout(this._aiTimer)
    window.removeEventListener('beforeunload', this.beforeUnload)
  },
  beforeRouteLeave(to, from, next) {
    next(this.confirmLeave())
  },
  beforeRouteUpdate(to, from, next) {
    next(this.confirmLeave())
  },
  methods: {
    // ===== AI gợi ý =====
    loadAi() {
      clearTimeout(this._aiTimer)
      axios.g(`/api/homework/classes/submissions/${this.sub.id}/ai`).then(res => {
        if (res.data.status == 1) this.setAi(res.data.data.ai)
      })
    },
    setAi(ai) {
      this.ai = ai
      const busy = ai.status === 'processing' || ai.answers.some(a => a.ai_status === 'processing')
      this.aiBusy = busy
      clearTimeout(this._aiTimer)
      // Đang chạy nền → hỏi lại mỗi 4 giây
      if (busy) this._aiTimer = setTimeout(this.loadAi, 4000)
    },
    runAi(questionIds, action = 'grade', force = false) {
      this.aiBusy = true
      axios.p(`/api/homework/classes/submissions/${this.sub.id}/ai`, { question_ids: questionIds, action, force }).then(res => {
        this.$vs.notify({ text: res.data.message, color: res.data.status == 1 ? 'primary' : 'danger', time: 2500 })
        if (res.data.status == 1) this.setAi(res.data.data.ai)
        else this.aiBusy = false
      }).catch(() => { this.aiBusy = false })
    },
    aiOf(item) {
      if (!this.ai || !item.a) return null
      return this.ai.answers.find(x => x.id == item.a.id) || null
    },
    errorTypeLabel(t) {
      return { grammar: 'Ngữ pháp', vocab: 'Từ vựng', coherence: 'Liên kết', content: 'Nội dung', style: 'Văn phong', punct: 'Dấu câu' }[t] || t
    },
    // ===== Giáo viên đánh giá 👍/👎 lỗi / điểm AI =====
    vote(item, target, index) {
      const v = this.ai && this.ai.votes && this.ai.votes[item.a.id]
      if (!v) return 0
      return target === 'score' ? v.score || 0 : (v.errors && v.errors[index]) || 0
    },
    sendVote(item, target, index, verdict) {
      axios.p(`/api/homework/classes/submissions/${this.sub.id}/ai-feedback`, {
        answer_id: item.a.id, target, error_index: index, verdict
      }).then(res => {
        if (res.data.status == 1) this.ai = { ...this.ai, votes: res.data.data.votes }
        else this.$vs.notify({ text: res.data.message, color: 'danger', time: 2500 })
      })
    },
    checkBadges(checks) {
      const labels = { keywords_used: 'từ khoá', keyword_form_ok: 'dạng từ', matches_picture: 'đúng tranh', task_completed: 'đủ yêu cầu' }
      return Object.keys(labels).filter(k => checks && checks[k] !== null && checks[k] !== undefined).map(k => ({ text: labels[k], ok: !!checks[k] }))
    },
    // Chép điểm + nhận xét AI sang ô của giáo viên
    applyAi(item) {
      const fb = this.aiOf(item).ai_feedback
      if (fb.score !== null) item.a.teacher_score = fb.score
      const fixes = (fb.errors || []).map(e => `${e.original} → ${e.fix}`).join('; ')
      item.a.teacher_comment = [fb.comment_vi, fixes ? `Sửa: ${fixes}` : '', fb.suggestion ? `Gợi ý: ${fb.suggestion}` : ''].filter(Boolean).join('\n')
      this.dirty = true
    },
    applyAll() {
      this.items.filter(it => it.a && this.aiOf(it) && this.aiOf(it).ai_feedback).forEach(this.applyAi)
      this.$vs.notify({ text: 'Đã chép gợi ý AI cho tất cả câu – kiểm tra lại trước khi lưu', color: 'success', time: 2500 })
    },
    insertSpeakingComment() {
      const fb = this.ai.feedback
      const lines = (fb.parts || []).map(p => `Part ${p.part}: ${p.comment_vi}`)
      ;(fb.questions || []).forEach(q => { if (q.suggestion) lines.push(`Câu ${q.q} gợi ý: ${q.suggestion}`) })
      if (fb.overall_vi) lines.unshift(fb.overall_vi)
      this.form.teacher_comment = [this.form.teacher_comment, lines.join('\n')].filter(Boolean).join('\n')
      this.dirty = true
    },
    seek(sec) {
      const p = this.$refs.player
      if (!p) return
      p.currentTime = sec
      p.play()
      p.scrollIntoView({ behavior: 'smooth', block: 'center' })
    },
    fmtSec(s) {
      s = Number(s) || 0
      return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
    },
    load() {
      this.$vs.loading()
      axios.g(`/api/homework/classes/submissions/${this.$route.params.id}`).then(res => {
        this.$vs.loading.close()
        if (res.data.status != 1) {
          this.$vs.notify({ text: res.data.message, color: 'danger' })
          return
        }
        const sub = res.data.data
        // DB trả điểm dạng "3.0" → đổi về số để so sánh với nút điểm
        const num = v => (v === null || v === '' || v === undefined ? null : Number(v))
        sub.answers.forEach(a => { a.teacher_score = num(a.teacher_score) })
        this.sub = sub
        this.loadAi()
        this.form = { teacher_comment: sub.teacher_comment || '', final_total_score: num(sub.final_total_score) === null ? '' : num(sub.final_total_score) }
        this.totalTouched = !!this.sub.final_total_score
        this.dirty = false
        this.rate = 1
        window.scrollTo(0, 0)
      }).catch(() => this.$vs.loading.close())
    },
    go(id) {
      if (id) this.$router.push(`/lms/homework/submissions/${id}`)
    },
    confirmLeave() {
      return !this.dirty || window.confirm('Bài chấm chưa lưu. Rời trang?')
    },
    beforeUnload(e) {
      if (this.dirty) {
        e.preventDefault()
        e.returnValue = ''
      }
    },
    range(max) {
      return Array.from({ length: Number(max || 3) + 1 }, (_, i) => i)
    },
    setScore(a, n) {
      // Bấm lại đúng điểm đang chọn thì bỏ chọn
      a.teacher_score = String(a.teacher_score) === String(n) ? null : n
      this.dirty = true
    },
    quickComments(q) {
      return QUICK[q.question_type] || QUICK.text
    },
    appendComment(a, text) {
      a.teacher_comment = a.teacher_comment ? `${a.teacher_comment.replace(/\s+$/, '')}. ${text}` : text
      this.dirty = true
    },
    appendOverall(text) {
      this.form.teacher_comment = this.form.teacher_comment ? `${this.form.teacher_comment.replace(/\s+$/, '')}\n${text}` : text
      this.dirty = true
    },
    insertPartTemplate() {
      const tpl = ['Part 1 (Q1-2):', 'Part 2 (Q3-4):', 'Part 3 (Q5-7):', 'Part 4 (Q8-10):', 'Part 5 (Q11):'].join('\n')
      this.form.teacher_comment = this.form.teacher_comment ? `${this.form.teacher_comment}\n${tpl}` : tpl
      this.dirty = true
    },
    setRate(r) {
      this.rate = r
      if (this.$refs.player) this.$refs.player.playbackRate = r
    },
    save(goNext) {
      const payload = {
        teacher_comment: this.form.teacher_comment,
        final_total_score: this.form.final_total_score === null ? '' : this.form.final_total_score,
        answers: this.sub.answers.map(a => ({ id: a.id, teacher_comment: a.teacher_comment, teacher_score: a.teacher_score }))
      }
      this.saving = true
      axios.p(`/api/homework/classes/submissions/${this.sub.id}/review`, payload).then(res => {
        this.saving = false
        const ok = res.data.status == 1
        this.$vs.notify({ text: ok ? '✅ Đã lưu, học viên xem được nhận xét' : res.data.message, color: ok ? 'success' : 'danger', time: 2000 })
        if (!ok) return
        this.dirty = false
        const nextId = this.sub.nav.next_pending && this.sub.nav.next_pending !== this.sub.id ? this.sub.nav.next_pending : this.sub.nav.next
        if (goNext && nextId) this.go(nextId)
        else this.load()
      }).catch(() => { this.saving = false })
    },
    splitKw(kw) {
      return kw.split('/').map(s => s.trim()).filter(Boolean)
    },
    wordCount(text) {
      return (text || '').trim().split(/\s+/).filter(Boolean).length
    },
    initials(name) {
      const parts = (name || '').trim().split(/\s+/)
      return parts.length ? parts[parts.length - 1].charAt(0).toUpperCase() : '?'
    },
    fmtDateTime(d) {
      return d ? `${d.substring(11, 16)} ${d.substring(0, 10).split('-').reverse().join('/')}` : ''
    }
  }
}
</script>

<style scoped>
.rv { font-size: 14px; color: #3a3a4a; }
.rv-wrap { max-width: 860px; margin: 0 auto; }
.min-w-0 { min-width: 0; }
.flex-1 { flex: 1; }

/* Đầu trang */
.rv-head { background: #fff; border-radius: 14px; padding: 12px 14px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); margin-bottom: 12px; }
.head-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.back { font-size: 14px; font-weight: 600; color: #5a4fd8; }
.nav { display: flex; align-items: center; gap: 6px; }
.nav-btn { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e3e3ec; background: #fff; font-size: 20px; line-height: 1; cursor: pointer; color: #4a4a5e; }
.nav-btn:disabled { opacity: .35; cursor: default; }
.nav-pos { font-size: 13px; color: #8a8aa0; min-width: 44px; text-align: center; }
.student { display: flex; align-items: center; gap: 12px; }
.avatar { width: 44px; height: 44px; border-radius: 50%; background: #7367f0; color: #fff; font-weight: 700; font-size: 18px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.st-name { font-size: 17px; font-weight: 700; color: #2b2b3c; }
.st-sub { font-size: 13px; color: #8a8aa0; margin-top: 2px; }
.late { background: #fdeaea; color: #d64545; border-radius: 8px; padding: 1px 6px; font-weight: 600; margin-left: 4px; }
.status { font-size: 13px; font-weight: 700; padding: 4px 10px; border-radius: 20px; white-space: nowrap; }
.status.todo { background: #fff2e3; color: #c56a12; }
.status.done { background: #e6f7ee; color: #1f9d57; }
.pending-link { width: 100%; margin-top: 10px; padding: 9px; border: 1px dashed #f5b26b; background: #fffaf3; color: #c56a12; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; }

/* Thẻ nội dung */
.card { background: #fff; border-radius: 14px; padding: 14px; margin-bottom: 12px; box-shadow: 0 2px 10px rgba(30, 30, 60, .05); }
.card-title { font-size: 15px; font-weight: 700; color: #2b2b3c; margin-bottom: 10px; }
.media { width: 100%; max-height: 60vh; border-radius: 10px; background: #000; }
.media-audio { width: 100%; }
.speed { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 8px; font-size: 13px; color: #8a8aa0; }
.ref-links { display: flex; gap: 16px; margin-top: 8px; font-size: 14px; }
.small-link { font-size: 13px; color: #8a8aa0; }
.small-muted { font-size: 13px; color: #9a9ab0; margin-top: 6px; }

.q-card.empty { background: #fafafc; }
.q-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.q-no { background: #7367f0; color: #fff; font-weight: 700; font-size: 13px; padding: 3px 9px; border-radius: 8px; }
.q-title { font-weight: 700; font-size: 14px; color: #2b2b3c; flex: 1; min-width: 0; }
.q-scored { font-weight: 700; color: #1f9d57; background: #e6f7ee; padding: 2px 10px; border-radius: 20px; font-size: 13px; }
.kws { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.kw { background: #eef4ff; color: #2f5fc4; border-radius: 8px; padding: 2px 9px; font-weight: 700; font-size: 13px; }
.q-img { display: block; max-width: 100%; max-height: 220px; border-radius: 10px; margin-top: 10px; border: 1px solid #eee; cursor: zoom-in; }
.q-prompt { margin-top: 8px; font-size: 14px; color: #55556a; }
.q-prompt summary { cursor: pointer; color: #5a4fd8; font-weight: 600; font-size: 13px; }
.q-prompt div { white-space: pre-wrap; background: #fafafc; border-radius: 8px; padding: 8px 10px; margin-top: 6px; line-height: 1.55; }
.answer { white-space: pre-wrap; background: #f7f8ff; border: 1px solid #e4e6ff; border-radius: 10px; padding: 10px 12px; font-size: 15px; line-height: 1.6; margin-top: 10px; color: #23232f; }
.answer-meta { text-align: right; font-size: 13px; color: #a0a0b4; margin-top: 2px; }
.no-answer { margin-top: 10px; font-size: 14px; color: #a0a0b4; font-style: italic; }

/* Chấm điểm nhanh */
.score-row { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 10px; }
.lbl { font-size: 13px; font-weight: 600; color: #8a8aa0; margin-right: 2px; }
.score { min-width: 40px; height: 40px; border-radius: 10px; border: 1.5px solid #e3e3ec; background: #fff; font-size: 16px; font-weight: 700; color: #4a4a5e; cursor: pointer; }
.score.on { background: #22a55b; border-color: #22a55b; color: #fff; }
.quick { display: flex; gap: 6px; overflow-x: auto; padding: 8px 0 6px; -webkit-overflow-scrolling: touch; }
.chip { flex-shrink: 0; border: 1px solid #e3e3ec; background: #fafafc; border-radius: 20px; padding: 6px 12px; font-size: 13px; color: #4a4a5e; cursor: pointer; white-space: nowrap; }
.chip.on { background: #7367f0; border-color: #7367f0; color: #fff; }
.chip.strong { border-color: #7367f0; color: #5a4fd8; font-weight: 600; }
.input { width: 100%; box-sizing: border-box; border: 1.5px solid #e3e3ec; border-radius: 10px; padding: 10px 12px; font-size: 16px; line-height: 1.5; font-family: inherit; resize: vertical; }
.input:focus { outline: none; border-color: #7367f0; box-shadow: 0 0 0 3px rgba(115, 103, 240, .1); }

/* Thanh lưu */
.spacer { height: 76px; }
.save-bar { position: fixed; left: 0; right: 0; bottom: 0; z-index: 50; display: flex; align-items: center; gap: 8px; padding: 10px 14px calc(10px + env(safe-area-inset-bottom)); background: rgba(255, 255, 255, .97); backdrop-filter: blur(6px); border-top: 1px solid #ececf3; box-shadow: 0 -6px 18px rgba(30, 30, 60, .08); }
.total { display: flex; align-items: center; gap: 4px; margin-right: auto; }
.total-input { width: 64px; height: 40px; border: 1.5px solid #e3e3ec; border-radius: 10px; text-align: center; font-size: 17px; font-weight: 700; }
.max { font-size: 15px; color: #8a8aa0; font-weight: 600; }
.btn { height: 42px; padding: 0 16px; border-radius: 11px; border: none; font-size: 15px; font-weight: 700; cursor: pointer; white-space: nowrap; }
.btn:disabled { opacity: .5; cursor: default; }
.btn-light { background: #f0f0f6; color: #4a4a5e; }
.btn-primary { background: #7367f0; color: #fff; box-shadow: 0 4px 12px rgba(115, 103, 240, .35); }

.zoom { position: fixed; inset: 0; background: rgba(0, 0, 0, .88); z-index: 100; display: flex; align-items: center; justify-content: center; padding: 12px; }
.zoom img { max-width: 100%; max-height: 100%; border-radius: 8px; }

@media (min-width: 992px) {
  /* Trên máy tính: thanh lưu nằm gọn trong vùng nội dung (tránh menu trái) */
  .save-bar { left: auto; right: 24px; bottom: 16px; width: min(860px, calc(100% - 320px)); border-radius: 14px; border: 1px solid #ececf3; }
}
@media (max-width: 480px) {
  .btn { padding: 0 12px; font-size: 14px; }
  .total .lbl { display: none; }
}
/* AI gợi ý */
.ai-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px; }
.ai-btn { height: 40px; padding: 0 14px; border-radius: 10px; border: none; background: linear-gradient(135deg, #7367f0, #9e95f5); color: #fff; font-weight: 700; font-size: 14px; cursor: pointer; }
.ai-btn.light { background: #f1f0ff; color: #5a4fd8; }
.ai-btn:disabled { opacity: .6; cursor: default; }
.spin { display: inline-block; width: 16px; height: 16px; border: 2px solid #d9d6fb; border-top-color: #7367f0; border-radius: 50%; animation: spin .8s linear infinite; vertical-align: middle; }
@keyframes spin { to { transform: rotate(360deg); } }
.ai-box { margin-top: 10px; background: #f7f6ff; border: 1px solid #e2dffd; border-radius: 12px; padding: 10px 12px; font-size: 14px; }
.ai-box.muted { color: #7a74c9; }
.ai-head { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; color: #4a42c4; margin-bottom: 6px; }
.check { font-size: 13px; border-radius: 8px; padding: 1px 8px; }
.check.ok { background: #e6f7ee; color: #1f9d57; }
.check.bad { background: #fdeaea; color: #d64545; }
.low-conf { font-size: 13px; background: #fff2e3; color: #c56a12; border-radius: 8px; padding: 1px 8px; }
.ai-err { line-height: 1.6; color: #3a3a4a; }
.ai-err s { color: #d64545; }
.ai-err b { color: #1f9d57; }
.ai-err span { color: #6b6b80; }
.ai-err .sent { display: inline-block; font-size: 13px; font-weight: 600; color: #5a4fd8; background: #ebe9ff; border-radius: 6px; padding: 0 6px; margin-right: 4px; }
.ai-err .etype { display: inline-block; font-size: 13px; border-radius: 6px; padding: 0 6px; margin-right: 4px; background: #f0f0f6; color: #55556a; }
.ai-err .etype.grammar { background: #fdecea; color: #c0392b; }
.ai-err .etype.vocab { background: #fff4e0; color: #b9770e; }
.ai-err .etype.coherence, .ai-err .etype.content { background: #e8f1ff; color: #2f5fc4; }
.ai-rules { font-size: 13px; color: #b9770e; background: #fff8e8; border-radius: 8px; padding: 4px 8px; margin-bottom: 6px; }
.votes { display: inline-flex; gap: 2px; margin-left: 6px; vertical-align: middle; }
.vote { border: 1px solid #e2dffd; background: #fff; border-radius: 8px; font-size: 13px; padding: 1px 6px; cursor: pointer; opacity: .55; }
.vote.on { opacity: 1; border-color: #7367f0; background: #f1f0ff; }
.ai-suggest { margin-top: 6px; color: #2f5fc4; }
.ai-comment { margin-top: 4px; color: #4a4a5e; }
.ai-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.ai-upgrade { margin-top: 10px; background: #fff; border: 1px dashed #c9c3fa; border-radius: 10px; padding: 10px; }
.up-title { font-weight: 700; color: #5a4fd8; margin-bottom: 4px; }
.up-text { white-space: pre-wrap; line-height: 1.6; }
.ai-upgrade ul { margin: 6px 0; padding-left: 18px; color: #55556a; }
.ai-ask { margin-top: 10px; width: 100%; padding: 8px; border: 1px dashed #c9c3fa; border-radius: 10px; background: #fbfaff; color: #5a4fd8; font-weight: 600; font-size: 14px; cursor: pointer; }
.ai-card { border: 1px solid #e2dffd; }
.ai-note { font-size: 13px; font-weight: 500; color: #8a8aa0; margin-left: 6px; }
.ai-error { color: #d64545; }
.ai-summary { background: #f7f6ff; border-radius: 10px; padding: 10px 12px; margin-bottom: 10px; }
.ai-overall { margin-top: 4px; line-height: 1.6; }
.sp-q { border-top: 1px dashed #ececf3; padding: 10px 0; }
.sp-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.time-btn { border: 1px solid #e3e3ec; background: #fff; border-radius: 8px; padding: 3px 10px; font-size: 13px; cursor: pointer; color: #4a4a5e; }
.transcript { font-style: italic; color: #55556a; margin-top: 6px; line-height: 1.55; }
.sp-comment { margin-top: 4px; line-height: 1.55; }
.sp-suggest { margin-top: 4px; color: #2f5fc4; }
</style>
