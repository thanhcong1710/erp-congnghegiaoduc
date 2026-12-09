<template>
  <div class="hw-page">
    <!-- Thanh logo -->
    <div class="topbar">
      <div class="topbar-inner">
        <img :src="logo" alt="CHAM TOEIC" class="logo" />
        <span class="topbar-tag">📚 Bài tập về nhà</span>
      </div>
    </div>

    <div v-if="error" class="hw-error">
      <div class="err-icon">🔒</div>
      <h3>Không mở được trang bài tập</h3>
      <p>{{ error }}</p>
    </div>

    <div v-else-if="!data" class="hw-loading">
      <div class="spinner"></div>
      <p>Đang tải bài tập...</p>
    </div>

    <main v-else class="hw-main">
      <!-- Thẻ chào học viên -->
      <section class="hero">
        <div class="hero-deco"></div>
        <div class="hero-top">
          <div class="hero-avatar">{{ initials(data.student.name) }}</div>
          <div class="min-w-0">
            <div class="hero-hello">Xin chào 👋</div>
            <div class="hero-name">{{ data.student.name }}</div>
            <div class="hero-chips">
              <span class="chip">🏫 Lớp {{ data.class.cls_name }}</span>
              <span class="chip">{{ isSpeaking ? '🎤' : '✍️' }} {{ data.class.product_name }}</span>
              <span v-if="data.class.teacher_name" class="chip">👩‍🏫 {{ data.class.teacher_name }}</span>
            </div>
          </div>
        </div>
        <div class="hero-stats">
          <div><b>{{ doneCount }}</b><span>Đã nộp</span></div>
          <div><b>{{ reviewedCount }}</b><span>Đã chấm</span></div>
          <div><b>{{ todoCount }}</b><span>Chưa nộp</span></div>
        </div>
        <div class="hero-progress">
          <div class="bar"><div class="fill" :style="{ width: progress + '%' }"></div></div>
          <span>Hoàn thành {{ progress }}% bài đã mở</span>
        </div>
      </section>

      <!-- Bài cần làm tiếp -->
      <button v-if="nextLesson" class="next-card" @click="focusLesson(nextLesson)">
        <div class="next-icon">🎯</div>
        <div class="flex-1 text-left">
          <div class="next-label">Bài cần làm tiếp theo</div>
          <div class="next-title">Buổi {{ nextLesson.lesson_no }}<template v-if="nextLesson.deadline_at"> · Hạn {{ fmtDateTime(nextLesson.deadline_at) }}</template></div>
        </div>
        <span class="next-go">Làm ngay →</span>
      </button>

      <!-- Hướng dẫn làm bài -->
      <section class="guide">
        <button class="guide-head" @click="guideOpen = !guideOpen">
          <div class="guide-icon">📘</div>
          <div class="flex-1 text-left">
            <div class="guide-title">{{ guide.title || 'Hướng dẫn làm bài' }}</div>
            <div class="guide-sub">{{ guide.steps.length }} bước · đọc kỹ trước khi làm bài nhé</div>
          </div>
          <span :class="['chev', { open: guideOpen }]">⌄</span>
        </button>
        <div v-show="guideOpen" class="guide-body">
          <div v-for="(p, i) in guide.intro" :key="'i' + i" class="guide-intro" v-html="p"></div>
          <div class="steps">
            <div v-for="s in guide.steps" :key="s.no" class="step-card">
              <div class="step-num">{{ s.no }}</div>
              <div class="flex-1">
                <div class="step-title" v-html="s.title"></div>
                <ul v-if="s.items.length" class="step-items">
                  <li v-for="(it, j) in s.items" :key="j" :class="it.kind" v-html="it.html"></li>
                </ul>
                <div v-for="(n, j) in s.notes" :key="'n' + j" class="step-note">💡 <span v-html="n"></span></div>
              </div>
            </div>
          </div>
          <div v-for="(w, i) in guide.warnings" :key="'w' + i" class="warn-box">
            <div class="warn-title" v-html="w.title"></div>
            <ul class="warn-items">
              <li v-for="(it, j) in w.items" :key="j" :class="it.kind" v-html="it.html"></li>
            </ul>
          </div>
        </div>
      </section>

      <!-- Danh sách buổi -->
      <div class="section-title">📅 Các buổi học <span>{{ openLessons.length }}/{{ data.lessons.length }} buổi đã mở</span></div>

      <div v-for="l in data.lessons" :key="l.assignment_id" :ref="'lesson' + l.assignment_id"
        :class="['lesson', stateOf(l), { expanded: expanded === l.assignment_id }]">
        <div class="lesson-head" @click="toggle(l)">
          <div class="no">{{ l.lesson_no }}</div>
          <div class="flex-1 min-w-0">
            <div class="l-title">{{ l.title }}<span v-if="l.parts" class="l-parts"> · {{ l.parts }}</span></div>
            <div class="l-sub">
              <template v-if="!l.is_open">🔒 Mở ngày {{ fmtDate(l.open_at) }}</template>
              <template v-else-if="l.status === 'reviewed'">⭐ Giáo viên đã nhận xét</template>
              <template v-else-if="l.submitted_at">📨 Nộp lúc {{ fmtDateTime(l.submitted_at) }}</template>
              <template v-else-if="l.deadline_at">⏰ Hạn nộp {{ fmtDateTime(l.deadline_at) }}</template>
              <template v-else>🟢 Đã mở – em làm bài nhé</template>
            </div>
          </div>
          <span :class="['badge', stateOf(l)]">{{ badgeText(l) }}</span>
        </div>

        <div v-if="expanded === l.assignment_id && l.is_open" class="lesson-body">
          <!-- Nhận xét giáo viên -->
          <div v-if="l.status === 'reviewed'" class="feedback">
            <div class="fb-head">
              <span>💬 Nhận xét của giáo viên</span>
              <span v-if="l.final_total_score" class="score">⭐ {{ l.final_total_score }} điểm</span>
            </div>
            <div class="fb-text">{{ l.teacher_comment }}</div>
            <div v-for="a in (answerable(l).length && !isSpeaking ? [] : l.answers.filter(x => x.teacher_comment))" :key="a.question_id" class="fb-item">
              <b>Câu {{ questionNo(l, a.question_id) }}</b>
              <span v-if="a.teacher_score !== null" class="fb-score">{{ a.teacher_score }} điểm</span>
              <div>{{ a.teacher_comment }}</div>
            </div>
          </div>

          <div v-if="l.content" class="note">📌 {{ l.content }}</div>

          <!-- SPEAKING -->
          <template v-if="isSpeaking">
            <!-- Bước 1: video TEST (hoặc video gộp TEST & SAMPLE) -->
            <div class="task">
              <div class="task-title">
                <span class="task-no">1</span>
                {{ ytId(l.sample_video_url) ? 'Làm thử với video TEST' : 'Video bài tập (TEST & SAMPLE)' }}
                <span v-if="testViewed(l)" class="done-tag">✓ Đã xem</span>
              </div>
              <youtube-embed v-if="ytId(l.test_video_url) || playlistId(l)" :video-id="ytId(l.test_video_url)" :playlist-id="playlistId(l)"
                :label="ytId(l.sample_video_url) ? '🎬 TEST' : '🎬 TEST & SAMPLE'" @play="onPlayTest(l)" />
              <p class="hint">
                <template v-if="ytId(l.sample_video_url)">Nghe câu hỏi và <b>tự trả lời thành tiếng</b> theo thời gian trong video, chưa xem đáp án mẫu.</template>
                <template v-else>Làm phần TEST trước (tạm dừng video để tự trả lời), sau đó mới xem phần SAMPLE để đối chiếu.</template>
              </p>
            </div>

            <!-- Bước 2: video SAMPLE – chỉ mở sau khi đã làm TEST -->
            <div v-if="ytId(l.sample_video_url)" class="task">
              <div class="task-title"><span class="task-no">2</span> Đối chiếu với video SAMPLE</div>
              <youtube-embed :video-id="ytId(l.sample_video_url)" label="💡 SAMPLE" :locked="!sampleOpen(l)"
                :lock-text="testViewed(l) ? 'Bấm nút bên dưới khi em đã làm xong TEST' : 'Xem và làm video TEST trước nhé'" @play="markViewed(l, 'sample')" />
              <button v-if="!sampleOpen(l)" class="btn btn-unlock" :disabled="!testViewed(l)" @click="unlockSample(l)">
                {{ testViewed(l) ? '✅ Em đã làm xong TEST – mở video SAMPLE' : '🔒 Cần xem video TEST trước' }}
              </button>
              <p v-else class="hint">Đối chiếu với câu trả lời của em, sau đó <b>quay lại video TEST luyện thêm</b> cho trôi chảy.</p>
            </div>

            <div class="task">
              <div class="task-title"><span class="task-no">{{ ytId(l.sample_video_url) ? 3 : 2 }}</span> Quay video và nộp bài</div>
              <video v-if="l.media_url" :src="l.media_url" controls class="my-video"></video>
              <template v-if="l.status !== 'reviewed'">
                <label :class="['upload-box', { busy: uploading }]">
                  <input type="file" accept="video/*,audio/*" :disabled="uploading" @change="uploadMedia(l, $event)" hidden />
                  <template v-if="!uploading">
                    <div class="upload-icon">📤</div>
                    <div class="upload-text">{{ l.media_url ? 'Nộp lại video khác' : 'Chọn video / file ghi âm để nộp' }}</div>
                    <div class="hint">Tối đa {{ maxMb }}MB · quay bằng điện thoại rồi chọn file</div>
                  </template>
                  <template v-else>
                    <div class="upload-text">Đang tải lên... {{ uploadPct }}%</div>
                    <div class="bar dark"><div class="fill" :style="{ width: uploadPct + '%' }"></div></div>
                  </template>
                </label>
              </template>
            </div>
          </template>

          <!-- WRITING -->
          <template v-else>
            <template v-if="answerable(l).length">
              <writing-exercise :questions="l.questions" :answers="drafts[l.assignment_id].answers"
                :feedback="feedbackMap(l)" :disabled="l.status === 'reviewed'" />
              <a v-if="l.material_url" :href="l.material_url" target="_blank" class="link-origin">📎 Xem file đề gốc</a>
            </template>
            <template v-else>
              <a v-if="l.material_url" :href="l.material_url" target="_blank" class="btn btn-outline mb-3">📄 Xem đề bài Buổi {{ l.lesson_no }}</a>
              <textarea v-model="drafts[l.assignment_id].text" rows="12" :disabled="l.status === 'reviewed'"
                placeholder="✍️ Gõ bài làm của em vào đây (ghi rõ Email 1, Email 2...)"></textarea>
            </template>
            <!-- Thanh nộp bài (dính đáy khi cuộn): tiến độ + trạng thái nộp + nút -->
            <div v-if="l.status !== 'reviewed'" class="submit-bar">
              <div class="submit-info">
                <span v-if="answerable(l).length" class="answered">✏️ Đã làm <b>{{ answeredCount(l) }}/{{ answerable(l).length }}</b> câu</span>
                <span v-if="draftSavedAt[l.assignment_id]" class="draft-saved">💾 Đã lưu nháp</span>
                <span v-if="l.submitted_at" class="sent-at">✅ Đã nộp {{ fmtDateTime(l.submitted_at) }}</span>
              </div>
              <button class="btn btn-primary" :disabled="saving" @click="submitWriting(l)">
                {{ saving ? '⏳ Đang nộp...' : (l.submitted_at ? '🔄 Nộp lại bài' : '🚀 Nộp bài') }}
              </button>
              <div v-if="l.submitted_at" class="submit-note">Em có thể sửa và nộp lại cho tới khi giáo viên chấm.</div>
            </div>
          </template>

          <p v-if="l.submitted_at && (isSpeaking || l.status === 'reviewed')" class="submitted-at">✅ Em đã nộp lúc {{ fmtDateTime(l.submitted_at) }}<template v-if="l.status !== 'reviewed'"> · có thể nộp lại trước khi giáo viên chấm</template></p>
        </div>
      </div>

      <footer class="hw-footer">🔐 Link này là của riêng em, vui lòng không chia sẻ cho người khác.<br />CHAM TOEIC – Big step to success</footer>
    </main>

    <div v-if="toast" :class="['toast', toast.type]">{{ toast.text }}</div>
  </div>
</template>

<script>
import axios from 'axios'
import logo from '@assets/images/logo/logo.png'
import WritingExercise from './WritingExercise.vue'
import YoutubeEmbed from './YouTubeEmbed.vue'

export default {
  components: { WritingExercise, YoutubeEmbed },
  data() {
    return {
      logo,
      viewedTest: {},
      unlockedSample: {},
      draftSavedAt: {},
      data: null,
      error: '',
      expanded: null,
      guideOpen: false,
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
    reviewedCount() {
      return this.openLessons.filter(l => l.status === 'reviewed').length
    },
    todoCount() {
      return this.openLessons.length - this.doneCount
    },
    progress() {
      return this.openLessons.length ? Math.round(this.doneCount * 100 / this.openLessons.length) : 0
    },
    nextLesson() {
      return this.openLessons.find(l => !l.submitted_at) || null
    },
    guide() {
      return this.parseGuide(this.data ? this.data.curriculum.instruction : '')
    }
  },
  watch: {
    // Tự lưu nháp vào trình duyệt (chờ 800ms sau lần gõ cuối)
    drafts: {
      deep: true,
      handler() {
        clearTimeout(this._draftTimer)
        this._draftTimer = setTimeout(this.saveLocalDrafts, 800)
      }
    }
  },
  created() {
    document.title = 'Bài tập về nhà – CHAM TOEIC'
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
          // Mở sẵn buổi cần làm tiếp (hoặc buổi mới nhất); lần đầu chưa nộp bài nào thì mở hướng dẫn
          const open = this.openLessons
          const target = this.nextLesson || open[open.length - 1]
          this.expanded = target ? target.assignment_id : null
          this.guideOpen = this.doneCount === 0
        }
      }).catch(() => { this.error = 'Không tải được dữ liệu, em thử lại sau nhé' })
    },
    initDrafts() {
      const drafts = {}
      this.data.lessons.forEach(l => {
        const answers = {}
        this.answerable(l).forEach(q => {
          const a = l.answers.find(x => x.question_id == q.id)
          answers[q.id] = a ? a.answer_text : ''
        })
        const draft = { text: l.text_content || '', answers }
        // Bài chưa chấm: ưu tiên bản nháp đang gõ dở trên máy
        const local = l.status !== 'reviewed' ? this.readLocalDraft(l.assignment_id) : null
        if (local) {
          draft.text = local.text || draft.text
          Object.keys(answers).forEach(qid => { if (local.answers && local.answers[qid]) answers[qid] = local.answers[qid] })
        }
        drafts[l.assignment_id] = draft
      })
      this.drafts = drafts
    },
    answerable(l) {
      return l.questions.filter(q => q.question_type !== 'section')
    },
    answeredCount(l) {
      const answers = this.drafts[l.assignment_id] ? this.drafts[l.assignment_id].answers : {}
      return this.answerable(l).filter(q => (answers[q.id] || '').trim()).length
    },
    feedbackMap(l) {
      const map = {}
      if (l.status === 'reviewed') l.answers.forEach(a => { map[a.question_id] = a })
      return map
    },
    draftKey(assignmentId) {
      return `hw_draft_${this.token}_${assignmentId}`
    },
    readLocalDraft(assignmentId) {
      try { return JSON.parse(localStorage.getItem(this.draftKey(assignmentId)) || 'null') } catch (e) { return null }
    },
    saveLocalDrafts() {
      if (!this.data) return
      const saved = {}
      this.data.lessons.forEach(l => {
        if (!l.is_open || l.status === 'reviewed' || !this.drafts[l.assignment_id]) return
        try {
          localStorage.setItem(this.draftKey(l.assignment_id), JSON.stringify(this.drafts[l.assignment_id]))
          saved[l.assignment_id] = Date.now()
        } catch (e) { /* trình duyệt chặn lưu trữ */ }
      })
      this.draftSavedAt = saved
    },
    clearLocalDraft(assignmentId) {
      try { localStorage.removeItem(this.draftKey(assignmentId)) } catch (e) { /* bỏ qua */ }
    },
    toggle(l) {
      if (!l.is_open) return this.showToast(`🔒 Buổi ${l.lesson_no} mở vào ngày ${this.fmtDate(l.open_at)}`, 'info')
      this.expanded = this.expanded === l.assignment_id ? null : l.assignment_id
    },
    focusLesson(l) {
      this.expanded = l.assignment_id
      this.$nextTick(() => {
        const el = this.$refs['lesson' + l.assignment_id]
        if (el && el[0]) el[0].scrollIntoView({ behavior: 'smooth', block: 'start' })
      })
    },
    stateOf(l) {
      if (!l.is_open) return 's-lock'
      if (l.status === 'reviewed') return 's-done'
      if (l.submitted_at) return 's-sent'
      return 's-todo'
    },
    badgeText(l) {
      return { 's-lock': 'Chưa mở', 's-done': '⭐ Đã chấm', 's-sent': '📨 Đã nộp', 's-todo': '✏️ Chưa nộp' }[this.stateOf(l)]
    },
    questionNo(l, qid) {
      const q = l.questions.find(x => x.id == qid)
      return q ? q.question_no : ''
    },
    // ===== Video Speaking nhúng trên trang =====
    ytId(url) {
      const m = (url || '').match(/(?:youtu\.be\/|[?&]v=|\/embed\/|\/shorts\/)([\w-]{11})/)
      return m ? m[1] : ''
    },
    playlistId(l) {
      const m = (l.playlist_url || '').match(/[?&]list=([\w-]+)/)
      return m ? m[1] : ''
    },
    testViewed(l) {
      return !!(l.viewed_test_at || this.viewedTest[l.assignment_id])
    },
    sampleOpen(l) {
      return !!(l.viewed_sample_at || this.unlockedSample[l.assignment_id])
    },
    onPlayTest(l) {
      this.$set(this.viewedTest, l.assignment_id, true)
      this.markViewed(l, 'test')
    },
    unlockSample(l) {
      this.$set(this.unlockedSample, l.assignment_id, true)
    },
    markViewed(l, type) {
      axios.post(this.api('/viewed'), { assignment_id: l.assignment_id, type }).catch(() => {})
    },
    submitWriting(l) {
      const d = this.drafts[l.assignment_id]
      const answers = Object.keys(d.answers).map(qid => ({ question_id: qid, answer_text: d.answers[qid] }))
      const total = this.answerable(l).length
      const done = this.answeredCount(l)
      if (total && done < total && !window.confirm(`Em mới làm ${done}/${total} câu. Vẫn nộp bài?`)) return
      this.saving = true
      axios.post(this.api('/submit-writing'), { assignment_id: l.assignment_id, text_content: d.text, answers }).then(res => {
        this.saving = false
        this.showToast(res.data.status == 1 ? '🎉 ' + res.data.message : res.data.message, res.data.status == 1 ? 'success' : 'error')
        if (res.data.status == 1) {
          this.clearLocalDraft(l.assignment_id)
          this.load(false)
        }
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
        this.showToast('🎉 ' + res.data.message, 'success')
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

    // ===== Dựng hướng dẫn (markdown) thành các thẻ bước =====
    inline(text) {
      const esc = String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      return esc.replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/\*(.+?)\*/g, '<i>$1</i>')
    },
    parseGuide(md) {
      const guide = { title: '', intro: [], steps: [], warnings: [] }
      let current = null // step hoặc warning đang đọc
      // Loại dòng: lead (câu dẫn kết thúc bằng ":"), num (1️⃣ 2️⃣...), check (gạch đầu dòng thường)
      const push = (text) => {
        const kind = /:$/.test(text) ? 'lead' : (/^\d️?⃣/.test(text) ? 'num' : (/^→/.test(text) ? 'arrow' : 'check'))
        if (current) current.items.push({ html: this.inline(text), kind })
        else guide.intro.push(this.inline(text))
      }
      ;(md || '').split('\n').map(s => s.trim()).filter(Boolean).forEach(line => {
        const step = line.match(/^\*\*Bước\s*(\d+)\s*:?\s*(.*?)\*\*\s*(.*)$/i)
        if (line.startsWith('## ')) {
          guide.title = line.substring(3).trim()
        } else if (step) {
          current = { no: step[1], title: this.inline((step[2] || step[3]).replace(/^:\s*/, '')), items: [], notes: [] }
          if (step[2] && step[3]) current.items.push({ html: this.inline(step[3]), kind: 'check' })
          guide.steps.push(current)
        } else if (line.startsWith('### ')) {
          current = { title: this.inline(line.substring(4)), items: [] }
          guide.warnings.push(current)
        } else if (/^\*[^*].*\*$/.test(line) && current && current.notes) {
          current.notes.push(this.inline(line.slice(1, -1)))
        } else {
          push(line.replace(/^[-•]\s*/, ''))
        }
      })
      return guide
    },

    // ===== Tiện ích =====
    initials(name) {
      const parts = (name || '').trim().split(/\s+/)
      return parts.length ? parts[parts.length - 1].charAt(0).toUpperCase() : '?'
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
/* Màu thương hiệu CHAM TOEIC */
.hw-page {
  --brand: #b30000; --brand-2: #d7262e; --brand-soft: #fdecec; --ink: #23232f; --muted: #6b6b80;
  font-size: 15px; min-height: 100vh; color: var(--ink); background: #f4f4f7;
  font-family: 'Montserrat', Helvetica, Arial, sans-serif;
}
.min-w-0 { min-width: 0; }
.flex-1 { flex: 1; }
.text-left { text-align: left; }
.mb-3 { margin-bottom: 12px; }

/* Thanh logo */
.topbar { background: #fff; border-bottom: 1px solid #ececf2; position: sticky; top: 0; z-index: 20; }
.topbar-inner { max-width: 760px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; }
.logo { height: 48px; width: auto; margin: -6px 0 -6px -10px; } /* ảnh logo có viền trắng rộng */
.topbar-tag { font-size: 13px; font-weight: 600; color: var(--brand); background: var(--brand-soft); padding: 5px 12px; border-radius: 20px; }

.hw-main { max-width: 760px; margin: 0 auto; padding: 16px 14px 24px; }

/* Thẻ chào */
.hero { position: relative; overflow: hidden; border-radius: 20px; padding: 20px; color: #fff; background: linear-gradient(135deg, #9e0000 0%, #c4161c 55%, #e0473f 100%); box-shadow: 0 10px 28px rgba(179, 0, 0, .25); }
.hero-deco { position: absolute; right: -60px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: rgba(255, 255, 255, .08); box-shadow: -90px 140px 0 -20px rgba(255, 255, 255, .06); }
.hero-top { position: relative; display: flex; align-items: center; gap: 14px; }
.hero-avatar { width: 58px; height: 58px; border-radius: 50%; background: #fff; color: var(--brand); font-size: 24px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 0 0 4px rgba(255, 255, 255, .25); }
.hero-hello { font-size: 14px; opacity: .9; }
.hero-name { font-size: 22px; font-weight: 700; line-height: 1.25; }
.hero-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.chip { font-size: 13px; font-weight: 600; background: rgba(255, 255, 255, .18); border: 1px solid rgba(255, 255, 255, .25); padding: 3px 10px; border-radius: 20px; }
.hero-stats { position: relative; display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 16px; }
.hero-stats > div { background: rgba(255, 255, 255, .14); border-radius: 12px; padding: 8px 4px; text-align: center; }
.hero-stats b { display: block; font-size: 22px; }
.hero-stats span { font-size: 13px; opacity: .92; }
.hero-progress { position: relative; margin-top: 14px; font-size: 13px; opacity: .95; }
.bar { height: 8px; background: rgba(255, 255, 255, .25); border-radius: 8px; overflow: hidden; margin-bottom: 6px; }
.fill { height: 100%; background: #fff; border-radius: 8px; transition: width .4s; }
.bar.dark { background: #f6d4d4; margin-top: 10px; }
.bar.dark .fill { background: var(--brand); }

/* Bài cần làm tiếp */
.next-card { width: 100%; display: flex; align-items: center; gap: 12px; margin-top: 14px; padding: 14px 16px; background: #fff; border: 2px solid #ffd7a8; border-radius: 16px; cursor: pointer; font-family: inherit; box-shadow: 0 4px 14px rgba(245, 159, 76, .15); }
.next-icon { width: 44px; height: 44px; border-radius: 12px; background: #fff4e5; font-size: 22px; display: flex; align-items: center; justify-content: center; }
.next-label { font-size: 13px; color: #c56a12; font-weight: 600; }
.next-title { font-size: 16px; font-weight: 700; color: var(--ink); }
.next-go { font-size: 14px; font-weight: 700; color: #fff; background: #f08a24; padding: 8px 14px; border-radius: 10px; white-space: nowrap; }

/* Hướng dẫn */
.guide { background: #fff; border-radius: 16px; margin-top: 14px; box-shadow: 0 4px 16px rgba(30, 30, 60, .06); overflow: hidden; }
.guide-head { width: 100%; display: flex; align-items: center; gap: 12px; padding: 14px 16px; background: none; border: none; cursor: pointer; font-family: inherit; }
.guide-icon { width: 44px; height: 44px; border-radius: 12px; background: #eaf1ff; font-size: 22px; display: flex; align-items: center; justify-content: center; }
.guide-title { font-size: 16px; font-weight: 700; color: var(--ink); }
.guide-sub { font-size: 13px; color: var(--muted); }
.chev { font-size: 22px; color: var(--muted); transition: transform .2s; line-height: 1; }
.chev.open { transform: rotate(180deg); }
.guide-body { padding: 4px 16px 18px; border-top: 1px solid #f0f0f4; }
.guide-intro { font-size: 15px; line-height: 1.6; margin-top: 12px; }
.steps { position: relative; margin-top: 14px; }
.steps::before { content: ''; position: absolute; left: 17px; top: 18px; bottom: 18px; width: 2px; background: #f3d0d0; }
.step-card { position: relative; display: flex; gap: 14px; margin-bottom: 12px; }
.step-num { width: 36px; height: 36px; border-radius: 50%; background: var(--brand); color: #fff; font-weight: 800; font-size: 16px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 0 0 4px #fff; z-index: 1; }
.step-card > .flex-1 { background: #fafafc; border: 1px solid #efeff4; border-radius: 12px; padding: 10px 14px; }
.step-title { font-size: 15px; font-weight: 600; color: var(--ink); line-height: 1.5; }
.step-title b { color: var(--brand); }
.step-items { margin: 6px 0 0; padding: 0; list-style: none; }
.step-items li { position: relative; padding-left: 22px; font-size: 14px; line-height: 1.6; color: #45455a; margin-top: 3px; }
.step-items li.check::before { content: '✔'; position: absolute; left: 2px; color: #28a464; font-weight: 700; }
.step-items li.lead { padding-left: 0; font-weight: 600; color: var(--ink); margin-top: 8px; }
.step-items li.num { padding-left: 8px; font-weight: 600; color: var(--brand); }
.step-note { margin-top: 8px; font-size: 14px; color: #5a5a70; background: #eef6ff; border-radius: 8px; padding: 6px 10px; line-height: 1.5; }
.warn-box { margin-top: 6px; background: #fff7e6; border: 1px solid #ffe0a3; border-left: 5px solid #f5a524; border-radius: 12px; padding: 12px 14px; }
.warn-title { font-size: 15px; font-weight: 700; color: #a15c00; }
.warn-items { margin: 6px 0 0; padding-left: 18px; }
.warn-items li { font-size: 14px; line-height: 1.6; color: #6b4a12; margin-top: 4px; }
.warn-items li.arrow { list-style: none; margin-left: -18px; margin-top: 10px; font-style: italic; font-weight: 600; color: #a15c00; }

/* Danh sách buổi */
.section-title { display: flex; justify-content: space-between; align-items: baseline; margin: 22px 4px 10px; font-size: 17px; font-weight: 700; }
.section-title span { font-size: 13px; font-weight: 500; color: var(--muted); }
.lesson { --c: #9a9ab0; --soft: #f2f2f6; background: #fff; border-radius: 14px; margin-bottom: 10px; border: 1px solid #ececf2; border-left: 5px solid var(--c); overflow: hidden; transition: box-shadow .15s; }
.lesson.s-todo { --c: #e5484d; --soft: #fdecec; }
.lesson.s-sent { --c: #f08a24; --soft: #fff2e3; }
.lesson.s-done { --c: #22a55b; --soft: #e6f7ee; }
.lesson.s-lock { --c: #d4d4de; --soft: #f2f2f6; background: #fafafc; }
.lesson.expanded { box-shadow: 0 8px 24px rgba(30, 30, 60, .10); }
.lesson-head { display: flex; align-items: center; gap: 12px; padding: 14px; cursor: pointer; }
.no { width: 42px; height: 42px; border-radius: 12px; background: var(--soft); color: var(--c); font-weight: 800; font-size: 17px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.lesson.s-lock .no { color: #a0a0b4; }
.l-title { font-size: 16px; font-weight: 700; }
.lesson.s-lock .l-title { color: #8a8aa0; }
.l-parts { font-weight: 500; color: var(--muted); }
.l-sub { font-size: 13px; color: var(--muted); margin-top: 2px; }
.badge { font-size: 13px; font-weight: 700; padding: 5px 10px; border-radius: 20px; white-space: nowrap; background: var(--soft); color: var(--c); }
.badge.s-lock { color: #8a8aa0; }
.lesson-body { padding: 4px 16px 18px; border-top: 1px solid #f2f2f6; }

.feedback { background: #effaf4; border: 1px solid #c9eed9; border-radius: 12px; padding: 12px 14px; margin: 12px 0; }
.fb-head { display: flex; justify-content: space-between; align-items: center; font-weight: 700; color: #17804a; margin-bottom: 8px; }
.score { background: #22a55b; color: #fff; padding: 3px 12px; border-radius: 14px; font-size: 14px; }
.fb-text { white-space: pre-wrap; line-height: 1.65; font-size: 15px; }
.fb-item { margin-top: 10px; padding-top: 10px; border-top: 1px dashed #c9eed9; font-size: 14px; white-space: pre-wrap; line-height: 1.6; }
.fb-score { margin-left: 8px; font-size: 13px; color: #17804a; font-weight: 600; }
.note { background: #fffbe8; border-radius: 10px; padding: 10px 12px; margin: 12px 0; white-space: pre-wrap; font-size: 14px; }

.task { margin: 14px 0; }
.task-title { display: flex; align-items: center; flex-wrap: wrap; gap: 4px; font-weight: 700; margin-bottom: 10px; font-size: 15px; }
.done-tag { margin-left: auto; font-size: 13px; font-weight: 700; color: #17804a; background: #e6f7ee; border-radius: 20px; padding: 2px 10px; }
.btn-unlock { width: 100%; margin-top: 10px; background: #22a55b; color: #fff; }
.btn-unlock:disabled { background: #e6e6ee; color: #8a8aa0; cursor: not-allowed; }
.task + .task { border-top: 1px dashed #ececf2; padding-top: 14px; }
.task-no { display: inline-flex; width: 26px; height: 26px; border-radius: 50%; background: var(--brand); color: #fff; align-items: center; justify-content: center; font-size: 14px; margin-right: 6px; }
.hint { font-size: 13px; color: #8a8aa0; margin-top: 6px; }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 12px 18px; border-radius: 12px; font-weight: 700; text-decoration: none; border: none; cursor: pointer; font-size: 15px; font-family: inherit; }
.btn-primary { background: linear-gradient(135deg, #b30000, #d7262e); color: #fff; width: 100%; margin-top: 12px; box-shadow: 0 6px 16px rgba(179, 0, 0, .25); }
.btn-primary:disabled { opacity: .6; }
.btn-outline { border: 2px solid var(--brand); color: var(--brand); background: #fff; }
.upload-box { display: block; border: 2px dashed #e7a3a3; border-radius: 14px; padding: 20px; text-align: center; cursor: pointer; background: #fff7f7; }
.upload-box.busy { cursor: wait; }
.upload-icon { font-size: 30px; }
.upload-text { font-weight: 700; color: var(--brand); font-size: 15px; margin-top: 4px; }
.my-video { width: 100%; border-radius: 12px; margin-bottom: 10px; background: #000; }
.question { margin-bottom: 14px; }
.q-head { font-weight: 700; color: var(--brand); font-size: 15px; }
.kw { background: #fff2e3; color: #c56a12; border-radius: 8px; padding: 2px 8px; font-size: 13px; margin-left: 6px; }
.q-prompt { white-space: pre-wrap; font-size: 14px; color: #555; margin: 6px 0; }
textarea { box-sizing: border-box; width: 100%; border: 1.5px solid #e0e0e8; border-radius: 12px; padding: 12px 14px; font-size: 15px; line-height: 1.65; font-family: inherit; resize: vertical; background: #fff; }
textarea:focus { outline: none; border-color: var(--brand); box-shadow: 0 0 0 3px rgba(179, 0, 0, .08); }
textarea:disabled { background: #fafafc; }
.submitted-at { font-size: 14px; color: #17804a; margin-top: 10px; }
.link-origin { display: inline-block; font-size: 13px; color: #8a8aa0; margin-top: 4px; }
/* Thanh nộp bài dính đáy màn hình khi đang làm */
.submit-bar { position: sticky; bottom: 0; z-index: 5; background: rgba(255, 255, 255, .97); backdrop-filter: blur(4px); margin: 16px -16px 0; padding: 10px 16px 12px; border-top: 1px solid #f0f0f4; box-shadow: 0 -6px 14px rgba(30, 30, 60, .05); }
.submit-info { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; font-size: 14px; }
.answered { color: #55556a; }
.answered b { color: #b30000; }
.draft-saved { color: #22a55b; font-size: 13px; }
.sent-at { margin-left: auto; color: #17804a; font-size: 13px; font-weight: 600; background: #e6f7ee; border-radius: 20px; padding: 2px 10px; }
.submit-bar .btn-primary { margin-top: 8px; }
.submit-note { text-align: center; font-size: 13px; color: #8a8aa0; margin-top: 6px; }

.hw-footer { text-align: center; font-size: 13px; color: #9a9ab0; padding: 16px 0 30px; line-height: 1.6; }
.hw-error, .hw-loading { text-align: center; padding: 80px 20px; color: var(--muted); }
.hw-error h3 { color: var(--ink); font-size: 18px; margin: 8px 0; }
.err-icon { font-size: 48px; }
.spinner { width: 40px; height: 40px; margin: 0 auto 12px; border: 4px solid #f3d0d0; border-top-color: var(--brand); border-radius: 50%; animation: spin .8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.toast { position: fixed; left: 50%; bottom: 24px; transform: translateX(-50%); padding: 12px 20px; border-radius: 12px; color: #fff; font-weight: 600; font-size: 15px; box-shadow: 0 6px 20px rgba(0, 0, 0, .2); max-width: 90%; z-index: 99; }
.toast.success { background: #22a55b; }
.toast.error { background: #e5484d; }
.toast.info { background: #3a3a4f; }

@media (min-width: 640px) {
  .hero { padding: 26px 28px; }
  .hero-name { font-size: 26px; }
  .logo { height: 56px; }
}
</style>
