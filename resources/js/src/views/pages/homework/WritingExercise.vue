<template>
  <div class="wx">
    <div v-for="(b, bi) in blocks" :key="bi" :class="['wx-block', 'wx-' + b.kind]">
      <!-- Tiêu đề / hướng dẫn -->
      <template v-if="b.kind === 'section'">
        <div class="sec-title">{{ b.q.title || firstLine(b.q.prompt_text) }}</div>
        <div v-if="sectionBody(b.q)" class="sec-body">{{ sectionBody(b.q) }}</div>
        <img v-if="b.q.image_url" :src="b.q.image_url" class="wx-img" @click="zoom(b.q.image_url)" />
      </template>

      <!-- Nhóm câu viết theo tranh -->
      <template v-else-if="b.kind === 'pictures'">
        <div class="pic-wrap">
          <img v-if="b.image" :src="b.image" class="wx-img" @click="zoom(b.image)" />
          <div class="pic-questions">
            <div v-for="q in b.items" :key="q.id" class="pic-q">
              <div class="q-label">
                <span class="q-no">{{ q.question_no }}</span>
                <span class="q-title">{{ q.title || 'Câu ' + q.question_no }}</span>
              </div>
              <div v-if="q.keywords" class="kw-row">
                <span v-for="k in splitKeywords(q.keywords)" :key="k" class="kw">{{ k }}</span>
              </div>
              <div v-else-if="q.prompt_text" class="q-prompt">{{ q.prompt_text }}</div>
              <textarea v-model="answers[q.id]" rows="2" :disabled="disabled" placeholder="Viết 1 câu có dùng đủ từ khoá..."></textarea>
              <feedback-box :fb="feedback[q.id]" />
            </div>
          </div>
        </div>
      </template>

      <!-- Email / Essay / Text -->
      <template v-else>
        <div class="q-label">
          <span class="q-no">{{ b.q.question_no }}</span>
          <span class="q-title">{{ b.q.title || ('Câu ' + b.q.question_no) }}</span>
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
    // Gom các câu tranh liên tiếp dùng chung 1 ảnh để chỉ hiện ảnh 1 lần
    blocks() {
      const blocks = []
      this.questions.forEach(q => {
        const type = q.question_type || 'text'
        const last = blocks[blocks.length - 1]
        if (type === 'section') return blocks.push({ kind: 'section', q })
        if (type === 'picture') {
          if (last && last.kind === 'pictures' && last.image && last.image === q.image_url) return last.items.push(q)
          return blocks.push({ kind: 'pictures', image: q.image_url, items: [q] })
        }
        blocks.push({ kind: ['email', 'essay'].includes(type) ? type : 'text', q })
      })
      return blocks
    }
  },
  methods: {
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
.wx-block { margin-bottom: 16px; }
.wx-section { margin-top: 20px; }
.sec-title { font-size: 16px; font-weight: 800; color: #b30000; letter-spacing: .2px; padding-bottom: 6px; border-bottom: 2px solid #f6d4d4; }
.sec-body { white-space: pre-wrap; font-size: 14px; line-height: 1.6; color: #55556a; margin-top: 8px; background: #fafafc; border-radius: 10px; padding: 10px 12px; }
.wx-img { display: block; max-width: 100%; max-height: 340px; margin: 10px auto; border-radius: 12px; border: 1px solid #ececf2; cursor: zoom-in; object-fit: contain; background: #fafafc; }

.pic-wrap { border: 1px solid #ececf2; border-radius: 14px; padding: 12px; background: #fff; }
.pic-questions { display: flex; flex-direction: column; gap: 12px; }
.pic-q + .pic-q { border-top: 1px dashed #ececf2; padding-top: 12px; }

.q-label { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 6px; }
.q-no { min-width: 26px; height: 26px; padding: 0 6px; border-radius: 8px; background: #b30000; color: #fff; font-weight: 700; font-size: 13px; display: inline-flex; align-items: center; justify-content: center; }
.q-title { font-weight: 700; font-size: 15px; color: #23232f; }
.q-hint { font-size: 13px; color: #c56a12; background: #fff2e3; border-radius: 8px; padding: 2px 8px; }
.q-prompt { white-space: pre-wrap; font-size: 14px; color: #555; margin-bottom: 6px; }
.kw-row { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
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
