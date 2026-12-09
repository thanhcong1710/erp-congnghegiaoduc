<template>
  <div class="wx">
    <!-- Tóm tắt đề: tên file + số câu theo dạng -->
    <div class="wx-summary">
      <div v-if="docTitle" class="sum-title">📄 {{ docTitle }}</div>
      <div class="sum-chips">
        <span class="sum-chip total">Tổng {{ totalQuestions }} câu</span>
        <span v-for="c in typeChips" :key="c.text" class="sum-chip">{{ c.icon }} {{ c.count }} {{ c.text }}</span>
      </div>
    </div>

    <div v-for="(b, bi) in blocks" :key="bi" :class="['wx-block', 'wx-' + b.kind]">
      <!-- Tiêu đề phần (BÀI 1, Questions 1-5...) -->
      <template v-if="b.kind === 'part'">
        <div class="part-head">
          <span class="part-title">{{ b.title }}</span>
          <span v-if="b.count" class="part-count">{{ b.count }} câu</span>
        </div>
        <details v-if="b.body && isLong(b.body)" class="part-more">
          <summary>📖 Xem hướng dẫn ({{ lineCount(b.body) }} dòng)</summary>
          <div class="part-body">{{ b.body }}</div>
        </details>
        <div v-else-if="b.body" class="part-body">{{ b.body }}</div>
        <img v-if="b.image" :src="b.image" class="wx-img" @click="zoom(b.image)" />
      </template>

      <!-- Nhóm câu viết theo tranh: 1 ảnh + các câu dùng ảnh đó -->
      <template v-else-if="b.kind === 'pictures'">
        <div class="pic-wrap">
          <div class="pic-head">
            <span>🖼️ {{ b.caption || (b.items.length === 1 && b.items[0].title) || 'Viết câu theo tranh' }}</span>
            <span class="pic-sub">{{ b.items.length > 1 ? b.items.length + ' câu · ' : '' }}mỗi câu viết 1 câu có đủ từ khoá</span>
          </div>
          <img v-if="b.image" :src="b.image" class="wx-img" @click="zoom(b.image)" />
          <div class="pic-questions">
            <div v-for="q in b.items" :key="q.id" class="pic-q">
              <div class="q-label">
                <span class="q-no">Câu {{ q.question_no }}</span>
                <template v-if="q.keywords">
                  <span v-for="k in splitKeywords(q.keywords)" :key="k" class="kw">{{ k }}</span>
                </template>
                <span v-else class="kw-none">Từ khoá in trong tranh</span>
              </div>
              <div v-if="!q.keywords && q.prompt_text" class="q-prompt">{{ q.prompt_text }}</div>
              <textarea v-model="answers[q.id]" rows="2" :disabled="disabled" placeholder="Viết 1 câu có dùng đủ từ khoá..."></textarea>
              <feedback-box :fb="feedback[q.id]" />
            </div>
          </div>
        </div>
      </template>

      <!-- Email / Essay / Text -->
      <template v-else>
        <div class="q-card">
          <div class="q-label">
            <span class="q-no">Câu {{ b.q.question_no }}</span>
            <span class="q-title">{{ b.q.title }}</span>
            <span v-if="b.q.hint" class="q-hint">💡 {{ b.q.hint }}</span>
          </div>
          <img v-if="b.q.image_url" :src="b.q.image_url" class="wx-img" @click="zoom(b.q.image_url)" />

          <div v-if="b.kind === 'email'" class="email">
            <div class="email-head">
              <div v-for="(h, hi) in parseEmail(b.q.prompt_text).headers" :key="hi" class="eh-row">
                <span class="eh-key">{{ h.key }}</span><span class="eh-val">{{ h.value }}</span>
              </div>
            </div>
            <div class="email-body">{{ parseEmail(b.q.prompt_text).body }}</div>
            <div v-if="parseEmail(b.q.prompt_text).directions" class="directions">📌 {{ parseEmail(b.q.prompt_text).directions }}</div>
          </div>
          <div v-else class="essay-prompt">{{ b.q.prompt_text }}</div>

          <textarea v-model="answers[b.q.id]" :rows="b.kind === 'essay' ? 14 : 9" :disabled="disabled"
            :placeholder="b.kind === 'email' ? 'Viết email trả lời của em...' : 'Viết bài của em...'"></textarea>
          <div class="word-count">{{ wordCount(answers[b.q.id]) }} từ</div>
          <feedback-box :fb="feedback[b.q.id]" />
        </div>
      </template>
    </div>

    <!-- Xem ảnh lớn -->
    <div v-if="zoomSrc" class="zoom" @click="zoomSrc = null"><img :src="zoomSrc" /></div>
  </div>
</template>

<script>
// Hộp nhận xét của giáo viên cho từng câu
// (dùng render function vì bản build runtime-only không biên dịch được template dạng chuỗi)
const FeedbackBox = {
  functional: true,
  props: ['fb'],
  render(h, { props }) {
    const fb = props.fb
    const hasScore = fb && fb.teacher_score !== null && fb.teacher_score !== undefined
    if (!fb || (!fb.teacher_comment && !hasScore)) return null
    return h('div', { class: 'fb-q' }, [
      '💬 ', h('b', 'Giáo viên:'),
      hasScore ? h('span', { class: 'fb-score' }, `${fb.teacher_score} điểm`) : null,
      h('div', { class: 'fb-q-text' }, fb.teacher_comment || '')
    ])
  }
}

const HEADER_RE = /^(from|to|subject|sent|date|cc)\s*:\s*(.*)$/i

export default {
  components: { FeedbackBox },
  props: {
    questions: { type: Array, required: true },
    answers: { type: Object, required: true }, // { question_id: text } – sửa trực tiếp
    feedback: { type: Object, default: () => ({}) }, // { question_id: {teacher_comment, teacher_score} }
    disabled: { type: Boolean, default: false }
  },
  data() {
    return { zoomSrc: null }
  },
  computed: {
    // Câu cần trả lời (bỏ tiêu đề)
    answerable() {
      return this.questions.filter(q => q.question_type !== 'section')
    },
    totalQuestions() {
      return this.answerable.length
    },
    typeChips() {
      const defs = { picture: ['🖼️', 'câu tranh'], email: ['✉️', 'email'], essay: ['📝', 'bài luận'], text: ['✏️', 'câu khác'] }
      const count = {}
      this.answerable.forEach(q => { const t = defs[q.question_type] ? q.question_type : 'text'; count[t] = (count[t] || 0) + 1 })
      return Object.keys(count).map(t => ({ icon: defs[t][0], text: defs[t][1], count: count[t] }))
    },
    // Tiêu đề đầu file (VD "HW DAY 1") – chỉ hiện ở dòng tóm tắt
    docTitle() {
      const first = this.questions[0]
      return first && first.question_type === 'section' && !this.sectionBody(first) && !first.image_url ? this.titleOf(first) : ''
    },
    /**
     * Dựng khối hiển thị theo cấp:
     * - part: tiêu đề phần (BÀI 1, Questions 1-5...) kèm số câu
     * - pictures: 1 ảnh + các câu dùng chung ảnh; tiêu đề "Tranh n" ngay trước được gắn vào thẻ ảnh
     * - email / essay / text: từng câu
     */
    blocks() {
      const qs = this.questions
      const blocks = []
      let caption = null
      qs.forEach((q, i) => {
        const type = q.question_type || 'text'
        const last = blocks[blocks.length - 1]
        if (type === 'section') {
          if (i === 0 && this.docTitle) return
          const title = this.titleOf(q)
          const body = this.sectionBody(q)
          const next = qs[i + 1]
          // Nhãn tranh ngắn ("Tranh 1") ngay trước câu tranh → làm tiêu đề thẻ ảnh
          if (!body && !q.image_url && next && next.question_type === 'picture' && /^(tranh|picture|ảnh|hình)\b/i.test(title)) {
            caption = title
            return
          }
          return blocks.push({ kind: 'part', title, body, image: q.image_url, count: 0 })
        }
        if (type === 'picture') {
          if (!caption && last && last.kind === 'pictures' && last.image && last.image === q.image_url) return last.items.push(q)
          blocks.push({ kind: 'pictures', image: q.image_url, caption, items: [q] })
          caption = null
          return
        }
        blocks.push({ kind: ['email', 'essay'].includes(type) ? type : 'text', q })
      })
      // Đếm số câu của mỗi phần (tới phần kế tiếp)
      let part = null
      blocks.forEach(b => {
        if (b.kind === 'part') part = b
        else if (part) part.count += b.kind === 'pictures' ? b.items.length : 1
      })
      return blocks
    }
  },
  methods: {
    // Đoạn hướng dẫn dài (>4 dòng hoặc >320 ký tự) thì thu gọn
    isLong(text) {
      return this.lineCount(text) > 4 || text.length > 320
    },
    lineCount(text) {
      return text.split('\n').length
    },
    titleOf(q) {
      return q.title || this.firstLine(q.prompt_text)
    },
    firstLine(text) {
      return (text || '').split('\n')[0]
    },
    // Phần còn lại của section (bỏ dòng đầu nếu trùng tiêu đề)
    sectionBody(q) {
      const lines = (q.prompt_text || '').split('\n')
      if (!q.title || lines[0].trim().toLowerCase() === q.title.trim().toLowerCase()) lines.shift()
      return lines.join('\n').trim()
    },
    splitKeywords(kw) {
      return kw.split('/').map(s => s.trim()).filter(Boolean)
    },
    parseEmail(text) {
      const lines = (text || '').split('\n')
      const headers = []
      const body = []
      let directions = ''
      lines.forEach(line => {
        const t = line.trim()
        const h = t.match(HEADER_RE)
        if (/^directions?\s*:/i.test(t)) {
          directions += (directions ? ' ' : '') + t.replace(/^directions?\s*:\s*/i, '')
        } else if (h && !body.length) {
          headers.push({ key: h[1].charAt(0).toUpperCase() + h[1].slice(1).toLowerCase(), value: h[2] })
        } else if (t || body.length) {
          body.push(line)
        }
      })
      return { headers, body: body.join('\n').trim(), directions }
    },
    wordCount(text) {
      return (text || '').trim().split(/\s+/).filter(Boolean).length
    },
    zoom(src) {
      this.zoomSrc = src
    }
  }
}
</script>

<style scoped>
.wx { margin-top: 6px; }
.wx-block { margin-bottom: 14px; }
/* Tóm tắt đề */
.wx-summary { background: #fafafc; border: 1px solid #efeff4; border-radius: 12px; padding: 10px 12px; margin: 12px 0 16px; }
.sum-title { font-size: 14px; font-weight: 700; color: #55556a; margin-bottom: 6px; }
.sum-chips { display: flex; flex-wrap: wrap; gap: 6px; }
.sum-chip { font-size: 13px; font-weight: 600; background: #fff; border: 1px solid #e6e6ee; color: #55556a; border-radius: 20px; padding: 3px 10px; }
.sum-chip.total { background: #b30000; border-color: #b30000; color: #fff; }
/* Tiêu đề phần */
.wx-part { margin-top: 22px; }
.part-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #fdecec; border-left: 4px solid #b30000; border-radius: 10px; padding: 9px 12px; }
.part-title { font-size: 16px; font-weight: 800; color: #9e0000; }
.part-count { font-size: 13px; font-weight: 700; color: #9e0000; background: #fff; border-radius: 20px; padding: 2px 10px; white-space: nowrap; }
.part-body { white-space: pre-wrap; font-size: 14px; line-height: 1.6; color: #55556a; margin-top: 8px; background: #fafafc; border-radius: 10px; padding: 10px 12px; }
.part-more { margin-top: 8px; }
.part-more summary { cursor: pointer; font-size: 14px; font-weight: 600; color: #6b6b80; padding: 4px 2px; }
.wx-img { display: block; max-width: 100%; max-height: 340px; margin: 10px auto; border-radius: 12px; border: 1px solid #ececf2; cursor: zoom-in; object-fit: contain; background: #fafafc; }

.pic-wrap, .q-card { border: 1px solid #ececf2; border-radius: 14px; padding: 12px; background: #fff; box-shadow: 0 2px 8px rgba(30, 30, 60, .04); }
.pic-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px; font-size: 15px; font-weight: 700; color: #23232f; }
.pic-sub { font-size: 13px; font-weight: 500; color: #8a8aa0; }
.pic-questions { display: flex; flex-direction: column; gap: 12px; }
.pic-q + .pic-q { border-top: 1px dashed #ececf2; padding-top: 12px; }
.kw-none { font-size: 13px; color: #8a8aa0; font-style: italic; }

.q-label { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 6px; }
.q-no { height: 26px; padding: 0 9px; border-radius: 8px; background: #b30000; color: #fff; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; justify-content: center; }
.q-title { font-weight: 700; font-size: 15px; color: #23232f; }
.q-hint { font-size: 13px; color: #c56a12; background: #fff2e3; border-radius: 8px; padding: 2px 8px; }
.q-prompt { white-space: pre-wrap; font-size: 14px; color: #555; margin-bottom: 6px; }
.kw { background: #eef4ff; color: #2f5fc4; border: 1px solid #d6e4ff; border-radius: 8px; padding: 3px 10px; font-weight: 700; font-size: 14px; }

.email { border: 1px solid #e3e6ef; border-radius: 12px; overflow: hidden; margin-bottom: 10px; background: #fff; }
.email-head { background: #f5f7fb; padding: 10px 14px; border-bottom: 1px solid #e3e6ef; }
.eh-row { display: flex; gap: 10px; font-size: 14px; line-height: 1.6; }
.eh-key { width: 70px; flex-shrink: 0; color: #8a8aa0; font-weight: 600; }
.eh-val { color: #23232f; font-weight: 500; }
.email-body { white-space: pre-wrap; padding: 12px 14px; font-size: 15px; line-height: 1.65; color: #2f2f3f; }
.directions { margin: 0 12px 12px; background: #fff7e6; border: 1px solid #ffe0a3; border-radius: 10px; padding: 10px 12px; font-size: 14px; font-weight: 600; color: #7a4a00; line-height: 1.55; }
.essay-prompt { white-space: pre-wrap; background: #fff; border: 1px solid #e3e6ef; border-left: 4px solid #b30000; border-radius: 12px; padding: 12px 14px; font-size: 15px; line-height: 1.65; margin-bottom: 10px; }

textarea { box-sizing: border-box; width: 100%; border: 1.5px solid #e0e0e8; border-radius: 12px; padding: 10px 12px; font-size: 15px; line-height: 1.6; font-family: inherit; resize: vertical; background: #fff; }
textarea:focus { outline: none; border-color: #b30000; box-shadow: 0 0 0 3px rgba(179, 0, 0, .08); }
textarea:disabled { background: #fafafc; color: #444; }
.word-count { text-align: right; font-size: 13px; color: #9a9ab0; margin-top: 2px; }
.zoom { position: fixed; inset: 0; background: rgba(0, 0, 0, .85); z-index: 100; display: flex; align-items: center; justify-content: center; padding: 16px; cursor: zoom-out; }
.zoom img { max-width: 100%; max-height: 100%; border-radius: 8px; }
</style>

<style>
/* Hộp nhận xét (functional component) – không scoped nên đặt tiền tố .wx */
.wx .fb-q { margin-top: 8px; background: #effaf4; border: 1px solid #c9eed9; border-radius: 10px; padding: 8px 12px; font-size: 14px; color: #17804a; }
.wx .fb-q-text { white-space: pre-wrap; color: #23432f; margin-top: 2px; }
.wx .fb-score { background: #22a55b; color: #fff; border-radius: 10px; padding: 1px 8px; font-size: 13px; margin-left: 4px; }
</style>
