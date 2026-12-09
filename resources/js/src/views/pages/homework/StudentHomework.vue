<template>
  <div class="hw-page">
    <div v-if="error" class="hw-error">
      <div class="big">🔒</div>
      <p>{{ error }}</p>
    </div>

    <template v-else-if="data">
      <!-- Header -->
      <header class="hw-header" :class="isSpeaking ? 'speaking' : 'writing'">
        <div class="hw-hello">Xin chào 👋</div>
        <div class="hw-name">{{ data.student.name }}</div>
        <div class="hw-class">Lớp {{ data.class.cls_name }} · {{ data.class.product_name }}</div>
        <div class="hw-progress">
          <div class="bar"><div class="fill" :style="{ width: progress + '%' }"></div></div>
          <span>Đã nộp {{ doneCount }}/{{ openLessons.length }} bài</span>
        </div>
      </header>

      <main class="hw-main">
        <!-- Hướng dẫn -->
        <details class="hw-guide">
          <summary>📘 Hướng dẫn làm bài</summary>
          <div class="guide-body" v-html="renderMarkdown(data.curriculum.instruction)"></div>
        </details>

        <!-- Danh sách buổi -->
        <div v-for="l in data.lessons" :key="l.assignment_id" class="lesson" :class="{ locked: !l.is_open, expanded: expanded === l.assignment_id }">
          <div class="lesson-head" @click="toggle(l)">
            <div class="no">{{ l.lesson_no }}</div>
            <div class="flex-1">
              <div class="l-title">{{ l.title }}</div>
              <div class="l-sub">
                <template v-if="!l.is_open">Mở ngày {{ fmtDate(l.open_at) }}</template>
                <template v-else-if="l.deadline_at">Hạn nộp: {{ fmtDateTime(l.deadline_at) }}</template>
                <template v-else>Đã mở</template>
              </div>
            </div>
            <span class="badge" :class="badge(l).cls">{{ badge(l).text }}</span>
          </div>

          <div v-if="expanded === l.assignment_id && l.is_open" class="lesson-body">
            <!-- Nhận xét giáo viên -->
            <div v-if="l.status === 'reviewed'" class="feedback">
              <div class="fb-head">💬 Nhận xét của giáo viên <span v-if="l.final_total_score" class="score">{{ l.final_total_score }} điểm</span></div>
              <div class="fb-text">{{ l.teacher_comment }}</div>
              <div v-for="a in l.answers.filter(x => x.teacher_comment)" :key="a.question_id" class="fb-item">
                <b>Câu {{ questionNo(l, a.question_id) }}:</b> {{ a.teacher_comment }}
                <span v-if="a.teacher_score !== null" class="text-grey">({{ a.teacher_score }} điểm)</span>
              </div>
            </div>

            <div v-if="l.content" class="note">{{ l.content }}</div>

            <!-- SPEAKING -->
            <template v-if="isSpeaking">
              <div class="step">
                <div class="step-title"><span class="step-no">1</span> Làm thử với video TEST</div>
                <a v-if="videoLink(l)" :href="videoLink(l)" target="_blank" class="btn btn-outline" @click="markViewed(l, 'test')">▶ Mở video TEST / SAMPLE</a>
                <p class="hint">Trả lời theo video TEST trước, sau đó mới xem SAMPLE để đối chiếu và luyện lại.</p>
              </div>
              <div class="step">
                <div class="step-title"><span class="step-no">2</span> Quay video và nộp bài</div>
                <video v-if="l.media_url" :src="l.media_url" controls class="my-video"></video>
                <template v-if="l.status !== 'reviewed'">
                  <label class="upload-box" :class="{ busy: uploading }">
                    <input type="file" accept="video/*,audio/*" :disabled="uploading" @change="uploadMedia(l, $event)" hidden />
                    <span v-if="!uploading">📤 {{ l.media_url ? 'Nộp lại video khác' : 'Chọn video / ghi âm để nộp' }}</span>
                    <span v-else>Đang tải lên... {{ uploadPct }}%</span>
                    <div v-if="uploading" class="bar mt-2"><div class="fill" :style="{ width: uploadPct + '%' }"></div></div>
                  </label>
                  <p class="hint">Tối đa {{ maxMb }}MB. Có thể quay bằng điện thoại rồi chọn file.</p>
                </template>
              </div>
            </template>

            <!-- WRITING -->
            <template v-else>
              <a v-if="l.material_url" :href="l.material_url" target="_blank" class="btn btn-outline mb-3">📄 Xem đề bài</a>
              <template v-if="l.questions.length">
                <div v-for="q in l.questions" :key="q.id" class="question">
                  <div class="q-head">Câu {{ q.question_no }} <span v-if="q.keywords" class="kw">{{ q.keywords }}</span></div>
                  <div class="q-prompt">{{ q.prompt_text }}</div>
                  <textarea v-model="drafts[l.assignment_id].answers[q.id]" rows="5" :disabled="l.status === 'reviewed'" placeholder="Bài làm của em..."></textarea>
                </div>
              </template>
              <textarea v-else v-model="drafts[l.assignment_id].text" rows="12" :disabled="l.status === 'reviewed'" placeholder="Gõ bài làm của em vào đây (ghi rõ Email 1, Email 2...)"></textarea>
              <button v-if="l.status !== 'reviewed'" class="btn btn-primary" :disabled="saving" @click="submitWriting(l)">
                {{ saving ? 'Đang nộp...' : (l.submitted_at ? 'Nộp lại bài' : 'Nộp bài') }}
              </button>
            </template>

            <p v-if="l.submitted_at" class="submitted-at">✅ Đã nộp lúc {{ fmtDateTime(l.submitted_at) }}</p>
          </div>
        </div>
      </main>
      <footer class="hw-footer">Link này là của riêng em, vui lòng không chia sẻ cho người khác.</footer>
    </template>

    <div v-if="toast" class="toast" :class="toast.type">{{ toast.text }}</div>
  </div>
</template>

<script>
import axios from 'axios'

export default {
  data() {
    return {
      data: null,
      error: '',
      expanded: null,
      drafts: {},
      saving: false,
      uploading: false,
      uploadPct: 0,
      maxMb: 200,
      toast: null
    }
  },
  computed: {
    token() {
      return this.$route.params.token
    },
    isSpeaking() {
      return this.data && this.data.curriculum.skill === 'speaking'
    },
    openLessons() {
      return this.data ? this.data.lessons.filter(l => l.is_open) : []
    },
    doneCount() {
      return this.openLessons.filter(l => l.submitted_at).length
    },
    progress() {
      return this.openLessons.length ? Math.round(this.doneCount * 100 / this.openLessons.length) : 0
    }
  },
  created() {
    document.title = 'Bài tập về nhà'
    this.load(true)
  },
  methods: {
    api(path) {
      return `/api/hw-public/${this.token}${path}`
    },
    load(first) {
      axios.get(this.api('')).then(res => {
        if (res.data.status != 1) {
          this.error = res.data.message
          return
        }
        this.data = res.data.data
        this.initDrafts()
        if (first) {
          // Mở sẵn buổi mới nhất chưa nộp (hoặc buổi mới nhất)
          const open = this.openLessons
          const target = open.find(l => !l.submitted_at) || open[open.length - 1]
          this.expanded = target ? target.assignment_id : null
        }
      }).catch(() => { this.error = 'Không tải được dữ liệu, em thử lại sau nhé' })
    },
    initDrafts() {
      const drafts = {}
      this.data.lessons.forEach(l => {
        const answers = {}
        l.questions.forEach(q => {
          const a = l.answers.find(x => x.question_id == q.id)
          answers[q.id] = a ? a.answer_text : ''
        })
        drafts[l.assignment_id] = { text: l.text_content || '', answers }
      })
      this.drafts = drafts
    },
    toggle(l) {
      if (!l.is_open) return this.showToast(`Buổi ${l.lesson_no} mở vào ngày ${this.fmtDate(l.open_at)}`, 'info')
      this.expanded = this.expanded === l.assignment_id ? null : l.assignment_id
    },
    badge(l) {
      if (!l.is_open) return { text: '🔒', cls: 'b-lock' }
      if (l.status === 'reviewed') return { text: 'Đã chấm', cls: 'b-done' }
      if (l.submitted_at) return { text: 'Đã nộp', cls: 'b-sent' }
      return { text: 'Chưa nộp', cls: 'b-todo' }
    },
    videoLink(l) {
      return l.playlist_url || l.test_video_url || l.sample_video_url
    },
    questionNo(l, qid) {
      const q = l.questions.find(x => x.id == qid)
      return q ? q.question_no : ''
    },
    markViewed(l, type) {
      axios.post(this.api('/viewed'), { assignment_id: l.assignment_id, type }).catch(() => {})
    },
    submitWriting(l) {
      const d = this.drafts[l.assignment_id]
      const answers = Object.keys(d.answers).map(qid => ({ question_id: qid, answer_text: d.answers[qid] }))
      this.saving = true
      axios.post(this.api('/submit-writing'), { assignment_id: l.assignment_id, text_content: d.text, answers }).then(res => {
        this.saving = false
        this.showToast(res.data.message, res.data.status == 1 ? 'success' : 'error')
        if (res.data.status == 1) this.load(false)
      }).catch(() => { this.saving = false; this.showToast('Nộp bài thất bại, em thử lại nhé', 'error') })
    },
    async uploadMedia(l, event) {
      const file = event.target.files[0]
      event.target.value = ''
      if (!file) return
      if (file.size > this.maxMb * 1024 * 1024) return this.showToast(`File quá ${this.maxMb}MB, em nén hoặc quay ngắn lại nhé`, 'error')
      this.uploading = true
      this.uploadPct = 0
      try {
        const presign = await axios.post(this.api('/presign'), { assignment_id: l.assignment_id, mime: file.type, size: file.size })
        if (presign.data.status != 1) throw new Error(presign.data.message)
        await this.putFile(presign.data.data.upload_url, file)
        const res = await axios.post(this.api('/submit-media'), { assignment_id: l.assignment_id, key: presign.data.data.key })
        if (res.data.status != 1) throw new Error(res.data.message)
        this.showToast(res.data.message, 'success')
        this.load(false)
      } catch (e) {
        this.showToast(e.message || 'Tải lên thất bại, em thử lại nhé', 'error')
      }
      this.uploading = false
    },
    // Upload thẳng lên R2 bằng presigned URL (có hiển thị %)
    putFile(url, file) {
      return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest()
        xhr.open('PUT', url)
        xhr.setRequestHeader('Content-Type', file.type)
        xhr.upload.onprogress = e => { if (e.lengthComputable) this.uploadPct = Math.round(e.loaded * 100 / e.total) }
        xhr.onload = () => (xhr.status >= 200 && xhr.status < 300 ? resolve() : reject(new Error('Tải file lên thất bại')))
        xhr.onerror = () => reject(new Error('Mất kết nối khi tải file'))
        xhr.send(file)
      })
    },
    // Markdown tối giản cho phần hướng dẫn (escape HTML trước)
    renderMarkdown(md) {
      const esc = (md || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      return esc
        .replace(/^### (.*)$/gm, '<h4>$1</h4>')
        .replace(/^## (.*)$/gm, '<h3>$1</h3>')
        .replace(/\*\*(.+?)\*\*/g, '<b>$1</b>')
        .replace(/\*(.+?)\*/g, '<i>$1</i>')
        .replace(/^- (.*)$/gm, '• $1')
        .replace(/\n/g, '<br>')
    },
    showToast(text, type) {
      this.toast = { text, type }
      clearTimeout(this._t)
      this._t = setTimeout(() => { this.toast = null }, 3000)
    },
    fmtDate(d) {
      return d ? d.substring(0, 10).split('-').reverse().join('/') : ''
    },
    fmtDateTime(d) {
      return d ? `${d.substring(11, 16)} ${this.fmtDate(d)}` : ''
    }
  }
}
</script>

<style scoped>
.hw-page { font-size: 15px; min-height: 100vh; background: #f4f5fa; font-family: 'Montserrat', Helvetica, Arial, sans-serif; color: #2c2c2c; }
.hw-header { padding: 26px 20px 42px; color: #2b2b3c; border-radius: 0 0 26px 26px; }
.hw-header.speaking { background: linear-gradient(160deg, #ecebff, #f7f6ff); --accent: #7367f0; }
.hw-header.writing { background: linear-gradient(160deg, #fff0df, #fff8f0); --accent: #f59f4c; }
.hw-hello { color: #6b6b80; }
.hw-name { font-size: 22px; font-weight: 700; }
.hw-class { color: #6b6b80; margin-top: 2px; }
.hw-progress { margin-top: 16px; font-size: 13px; }
.bar { height: 8px; background: rgba(0, 0, 0, .07); border-radius: 8px; overflow: hidden; margin-bottom: 6px; }
.fill { height: 100%; background: var(--accent, #7367f0); border-radius: 8px; transition: width .3s; }
.hw-main { max-width: 760px; margin: -22px auto 0; padding: 0 14px 20px; }
.hw-guide { background: #fff; border-radius: 14px; padding: 14px 16px; margin-bottom: 14px; box-shadow: 0 4px 16px rgba(0, 0, 0, .05); }
.hw-guide summary { font-weight: 600; cursor: pointer; }
.guide-body { margin-top: 10px; line-height: 1.6; font-size: 13px; }
.lesson { background: #fff; border-radius: 14px; margin-bottom: 10px; box-shadow: 0 4px 16px rgba(0, 0, 0, .05); overflow: hidden; }
.lesson.locked { opacity: .55; }
.lesson.expanded { box-shadow: 0 6px 22px rgba(115, 103, 240, .18); }
.lesson-head { display: flex; align-items: center; gap: 12px; padding: 14px 16px; cursor: pointer; }
.no { width: 40px; height: 40px; border-radius: 12px; background: #f0efff; color: #7367f0; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.flex-1 { flex: 1; }
.l-title { font-weight: 600; }
.l-sub { font-size: 13px; color: #999; }
.badge { font-size: 13px; padding: 4px 10px; border-radius: 20px; font-weight: 600; white-space: nowrap; }
.b-lock { background: #f0f0f0; }
.b-todo { background: #fdecec; color: #ea5455; }
.b-sent { background: #fff3e6; color: #ff9f43; }
.b-done { background: #e5f8ee; color: #28c76f; }
.lesson-body { padding: 4px 16px 18px; border-top: 1px solid #f2f2f2; }
.feedback { background: #e5f8ee; border-radius: 12px; padding: 12px 14px; margin: 12px 0; }
.fb-head { font-weight: 700; color: #1f9d57; margin-bottom: 6px; }
.score { float: right; background: #28c76f; color: #fff; padding: 2px 10px; border-radius: 12px; font-size: 13px; }
.fb-text { white-space: pre-wrap; line-height: 1.6; }
.fb-item { margin-top: 6px; font-size: 13px; white-space: pre-wrap; }
.note { background: #fffbe6; border-radius: 10px; padding: 10px 12px; margin: 12px 0; white-space: pre-wrap; font-size: 13px; }
.step { margin: 14px 0; }
.step-title { font-weight: 600; margin-bottom: 8px; }
.step-no { display: inline-flex; width: 24px; height: 24px; border-radius: 50%; background: #7367f0; color: #fff; align-items: center; justify-content: center; font-size: 13px; margin-right: 6px; }
.hint { font-size: 13px; color: #999; margin-top: 6px; }
.btn { display: inline-block; padding: 11px 18px; border-radius: 10px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; font-size: 13px; }
.btn-primary { background: #7367f0; color: #fff; width: 100%; margin-top: 10px; }
.btn-primary:disabled { opacity: .6; }
.btn-outline { border: 2px solid #7367f0; color: #7367f0; background: #fff; }
.upload-box { display: block; border: 2px dashed #b9b3f7; border-radius: 12px; padding: 22px; text-align: center; cursor: pointer; color: #7367f0; font-weight: 600; background: #faf9ff; }
.upload-box.busy { cursor: wait; }
.upload-box .bar { background: #e6e3ff; }
.upload-box .fill { background: #7367f0; }
.my-video { width: 100%; border-radius: 10px; margin-bottom: 10px; background: #000; }
.question { margin-bottom: 14px; }
.q-head { font-weight: 600; color: #ff9f43; }
.kw { background: #fff3e6; color: #ff9f43; border-radius: 8px; padding: 2px 8px; font-size: 13px; margin-left: 6px; }
.q-prompt { white-space: pre-wrap; font-size: 13px; color: #555; margin: 6px 0; }
textarea { width: 100%; border: 1px solid #ddd; border-radius: 10px; padding: 12px; font-size: 13px; line-height: 1.6; font-family: inherit; resize: vertical; }
textarea:focus { outline: none; border-color: #7367f0; }
.submitted-at { font-size: 13px; color: #28c76f; margin-top: 10px; }
.hw-footer { text-align: center; font-size: 13px; color: #aaa; padding: 10px 0 30px; }
.hw-error { text-align: center; padding: 80px 20px; color: #777; }
.hw-error .big { font-size: 42px; }
.toast { position: fixed; left: 50%; bottom: 24px; transform: translateX(-50%); padding: 12px 20px; border-radius: 10px; color: #fff; font-weight: 600; box-shadow: 0 6px 20px rgba(0, 0, 0, .2); max-width: 90%; z-index: 99; }
.toast.success { background: #28c76f; }
.toast.error { background: #ea5455; }
.toast.info { background: #7367f0; }
.mt-2 { margin-top: 8px; }
.mb-3 { margin-bottom: 12px; }
</style>
