<template>
  <div id="page-homework-curriculum-detail" class="hw-module">
    <vx-card no-shadow class="mt-5" v-if="curriculum">
      <div class="flex justify-between items-center mb-4">
        <div>
          <h4>{{ curriculum.title }}</h4>
          <p class="text-grey">{{ curriculum.product_name }} · {{ curriculum.skill }} · {{ lessons.length }} buổi</p>
        </div>
        <vs-button color="success" @click="openLesson()"><i class="fa fa-plus"></i> Thêm buổi</vs-button>
      </div>

      <div class="vs-component vs-con-table stripe vs-table-primary">
        <table class="vs-table vs-table--tbody-table">
          <thead class="vs-table--thead">
            <tr>
              <th class="text-center">Buổi</th>
              <th>Tiêu đề</th>
              <th>Part</th>
              <th>{{ isWriting ? 'Đề bài' : 'Video TEST / SAMPLE' }}</th>
              <th class="text-center">Số câu hỏi</th>
              <th class="text-center">Thao tác</th>
            </tr>
          </thead>
          <tr class="tr-values vs-table--tr" v-for="item in lessons" :key="item.id">
            <td class="td vs-table--td text-center"><strong>{{ item.lesson_no }}</strong></td>
            <td class="td vs-table--td">{{ item.title }}</td>
            <td class="td vs-table--td">{{ item.parts }}</td>
            <td class="td vs-table--td">
              <a v-if="item.playlist_url" :href="item.playlist_url" target="_blank" class="mr-3"><i class="fab fa-youtube"></i> Playlist</a>
              <a v-if="item.test_video_url" :href="item.test_video_url" target="_blank" class="mr-3">TEST</a>
              <a v-if="item.sample_video_url" :href="item.sample_video_url" target="_blank" class="mr-3">SAMPLE</a>
              <a v-if="item.material_url" :href="item.material_url" target="_blank"><i class="fa fa-file-alt"></i> Xem đề</a>
            </td>
            <td class="td vs-table--td text-center">
              <vs-chip :color="item.total_questions > 0 ? 'success' : 'danger'">{{ item.total_questions }}</vs-chip>
            </td>
            <td class="td vs-table--td text-center list-action">
              <vs-button size="small" @click="openQuestions(item)"><i class="fa fa-question"></i></vs-button>
              <vs-button size="small" color="success" @click="openLesson(item)"><i class="fa fa-edit"></i></vs-button>
              <vs-button size="small" color="danger" @click="confirmDeleteLesson(item)"><i class="fa-solid fa-trash"></i></vs-button>
            </td>
          </tr>
        </table>
      </div>
    </vx-card>

    <!-- Popup buổi học -->
    <vs-popup :title="lessonForm.id ? 'Cập nhật buổi học' : 'Thêm buổi học'" :active.sync="isLessonActive">
      <div class="vx-row mb-3">
        <div class="vx-col w-1/4">
          <label class="vs-input--label">Buổi số (*)</label>
          <vs-input type="number" class="w-full" v-model="lessonForm.lesson_no" />
        </div>
        <div class="vx-col w-1/2">
          <label class="vs-input--label">Tiêu đề</label>
          <vs-input class="w-full" v-model="lessonForm.title" />
        </div>
        <div class="vx-col w-1/4">
          <label class="vs-input--label">Part</label>
          <vs-input class="w-full" placeholder="VD: Part 4" v-model="lessonForm.parts" />
        </div>
      </div>
      <div class="mb-3">
        <label class="vs-input--label">Link tài liệu đề bài (Google Docs/Drive)</label>
        <vs-input class="w-full" v-model="lessonForm.material_url" />
      </div>
      <div class="mb-3" v-if="!isWriting">
        <label class="vs-input--label">Link playlist YouTube (TEST + SAMPLE)</label>
        <vs-input class="w-full" v-model="lessonForm.playlist_url" />
      </div>
      <div class="vx-row mb-3" v-if="!isWriting">
        <div class="vx-col w-1/2">
          <label class="vs-input--label">Video TEST</label>
          <vs-input class="w-full" v-model="lessonForm.test_video_url" />
        </div>
        <div class="vx-col w-1/2">
          <label class="vs-input--label">Video SAMPLE</label>
          <vs-input class="w-full" v-model="lessonForm.sample_video_url" />
        </div>
      </div>
      <div class="mb-3">
        <label class="vs-input--label">Ghi chú riêng của buổi</label>
        <vs-textarea class="w-full" rows="4" v-model="lessonForm.content" />
      </div>
      <vs-button @click="saveLesson"><i class="fa fa-save"></i> Lưu</vs-button>
    </vs-popup>

    <!-- Popup câu hỏi -->
    <vs-popup fullscreen :title="`Câu hỏi – Buổi ${currentLesson ? currentLesson.lesson_no : ''}`" :active.sync="isQuestionsActive">
      <table class="vs-table vs-table--tbody-table mb-4">
        <thead class="vs-table--thead">
          <tr>
            <th style="width:70px">Part</th>
            <th style="width:70px">Câu</th>
            <th>Đề bài</th>
            <th style="width:160px">Từ khóa</th>
            <th>Câu trả lời mẫu</th>
            <th style="width:90px">Mốc video (giây)</th>
            <th style="width:80px">Điểm tối đa</th>
            <th v-if="isWriting" style="width:340px">Mô tả tranh cho AI <small class="text-grey">(thay ảnh khi chấm)</small></th>
            <th style="width:50px"></th>
          </tr>
        </thead>
        <tr v-for="(q, i) in questions" :key="i">
          <td><vs-input type="number" class="w-full" v-model="q.part_no" /></td>
          <td><vs-input type="number" class="w-full" v-model="q.question_no" /></td>
          <td><vs-textarea class="w-full mb-0" rows="2" v-model="q.prompt_text" /></td>
          <td><vs-input class="w-full" v-model="q.keywords" /></td>
          <td><vs-textarea class="w-full mb-0" rows="2" v-model="q.sample_answer" /></td>
          <td><vs-input type="number" class="w-full" v-model="q.video_offset" /></td>
          <td><vs-input type="number" class="w-full" v-model="q.max_score" /></td>
          <td v-if="isWriting" class="cap-cell">
            <template v-if="q.question_type === 'picture' && q.id">
              <div class="cap-top">
                <img v-if="q.image_url" :src="q.image_url" class="cap-img" />
                <span :class="['cap-status', q.caption_status || 'none']">{{ captionStatusText(q) }}</span>
              </div>
              <textarea v-model="q.caption" rows="3" class="cap-input" placeholder="VD: A man is mopping the floor in a hotel lobby."></textarea>
              <div class="cap-actions">
                <button class="cap-btn" :disabled="q._busy" @click="generateCaption(q)">🤖 Tạo bằng AI</button>
                <button class="cap-btn" :disabled="q._busy || !q.caption" @click="saveCaption(q, 'draft')">Lưu nháp</button>
                <button class="cap-btn ok" :disabled="q._busy || !q.caption" @click="saveCaption(q, 'approved')">✓ Duyệt</button>
              </div>
            </template>
            <span v-else-if="q.question_type === 'picture'" class="text-grey">Lưu câu hỏi trước</span>
          </td>
          <td><vs-button size="small" color="danger" @click="questions.splice(i, 1)"><i class="fa fa-times"></i></vs-button></td>
        </tr>
      </table>
      <vs-button class="mr-3" color="success" type="border" @click="addQuestion"><i class="fa fa-plus"></i> Thêm câu</vs-button>
      <vs-button @click="saveQuestions"><i class="fa fa-save"></i> Lưu câu hỏi</vs-button>
    </vs-popup>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

export default {
  data() {
    return {
      curriculum: null,
      lessons: [],
      isLessonActive: false,
      lessonForm: {},
      isQuestionsActive: false,
      currentLesson: null,
      questions: []
    }
  },
  computed: {
    isWriting() {
      return this.curriculum && this.curriculum.skill === 'writing'
    }
  },
  created() {
    this.getData()
  },
  methods: {
    getData() {
      this.$vs.loading()
      axios.g(`/api/homework/curriculums/show/${this.$route.params.id}`).then(res => {
        this.$vs.loading.close()
        if (res.data.status == 1) {
          this.curriculum = res.data.data
          this.lessons = res.data.data.lessons || []
        } else {
          this.notify(res.data)
        }
      }).catch(() => this.$vs.loading.close())
    },
    openLesson(item) {
      const nextNo = this.lessons.length ? Math.max(...this.lessons.map(l => l.lesson_no)) + 1 : 1
      this.lessonForm = item ? { ...item } : { id: 0, lesson_no: nextNo, title: '', parts: '', playlist_url: '', test_video_url: '', sample_video_url: '', material_url: '', content: '' }
      this.lessonForm.curriculum_id = this.curriculum.id
      this.isLessonActive = true
    },
    saveLesson() {
      this.post('/api/homework/curriculums/lessons/save', this.lessonForm, () => {
        this.isLessonActive = false
        this.getData()
      })
    },
    confirmDeleteLesson(item) {
      this.$vs.dialog({
        type: 'confirm',
        color: 'danger',
        title: 'Xác nhận xóa',
        text: `Xóa buổi ${item.lesson_no}?`,
        accept: () => this.post(`/api/homework/curriculums/lessons/delete/${item.id}`, {}, this.getData)
      })
    },
    openQuestions(item) {
      this.currentLesson = item
      this.$vs.loading()
      axios.g(`/api/homework/curriculums/lessons/${item.id}/questions`).then(res => {
        this.$vs.loading.close()
        this.questions = res.data.data.questions || []
        this.isQuestionsActive = true
      }).catch(() => this.$vs.loading.close())
    },
    addQuestion() {
      const last = this.questions[this.questions.length - 1]
      this.questions.push({
        part_no: last ? last.part_no : '',
        question_no: last && last.question_no ? Number(last.question_no) + 1 : 1,
        prompt_text: '', keywords: '', sample_answer: '', video_offset: '', max_score: 3
      })
    },
    // ===== Mô tả tranh cho AI chấm =====
    captionStatusText(q) {
      return { approved: '✓ Đã duyệt', draft: 'Bản nháp – chưa dùng' }[q.caption_status] || 'Chưa có mô tả'
    },
    generateCaption(q) {
      this.$set(q, '_busy', true)
      axios.p(`/api/homework/curriculums/questions/${q.id}/caption/generate`, {}).then(res => {
        q._busy = false
        this.notify(res.data)
        if (res.data.status == 1) q.caption = res.data.data.caption
      }).catch(() => { q._busy = false })
    },
    saveCaption(q, status) {
      this.$set(q, '_busy', true)
      axios.p(`/api/homework/curriculums/questions/${q.id}/caption`, { caption: q.caption, status }).then(res => {
        q._busy = false
        this.notify(res.data)
        if (res.data.status == 1) {
          q.caption_status = res.data.data.caption_status
          // Giữ mô tả khi bấm "Lưu câu hỏi" (lưu lại toàn bộ rubric_json)
          q.rubric_json = JSON.stringify(res.data.data)
        }
      }).catch(() => { q._busy = false })
    },
    saveQuestions() {
      this.post(`/api/homework/curriculums/lessons/${this.currentLesson.id}/questions`, { questions: this.questions }, () => {
        this.isQuestionsActive = false
        this.getData()
      })
    },
    post(url, data, onSuccess) {
      this.$vs.loading()
      axios.p(url, data).then(res => {
        this.$vs.loading.close()
        this.notify(res.data)
        if (res.data.status == 1 && onSuccess) onSuccess()
      }).catch(() => this.$vs.loading.close())
    },
    notify(data) {
      this.$vs.notify({
        title: data.status == 1 ? 'Thành công' : 'Lỗi',
        text: data.message,
        color: data.status == 1 ? 'success' : 'danger',
        iconPack: 'feather',
        icon: data.status == 1 ? 'icon-check' : 'icon-alert-circle'
      })
    }
  }
}
</script>

<style scoped>
/* Cỡ chữ tối thiểu 13px cho module bài tập về nhà */
.hw-module { font-size: 14px; color: #3a3a4a; }
.hw-module table th { font-size: 14px; font-weight: 600; color: #6b6b80; background: #fafafc; }
.hw-module table td { font-size: 14px; padding: 10px 8px; }
.hw-module .vs-chip { font-size: 13px; }
.hw-module h4 { font-size: 20px; font-weight: 700; color: #2b2b3c; }
.hw-module .text-grey { font-size: 14px; }
.cap-cell { vertical-align: top; }
.cap-top { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
.cap-img { width: 72px; height: 54px; object-fit: cover; border-radius: 6px; border: 1px solid #ececf3; }
.cap-status { font-size: 13px; border-radius: 6px; padding: 2px 8px; background: #f0f0f6; color: #6b6b80; }
.cap-status.approved { background: #e6f7ee; color: #1f9d57; }
.cap-status.draft { background: #fff4e0; color: #b9770e; }
.cap-input { width: 100%; font-size: 14px; border: 1px solid #e3e3ec; border-radius: 8px; padding: 6px 8px; resize: vertical; }
.cap-actions { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
.cap-btn { font-size: 13px; border: 1px solid #e2dffd; background: #fff; color: #5a4fd8; border-radius: 8px; padding: 3px 8px; cursor: pointer; }
.cap-btn.ok { background: #1f9d57; border-color: #1f9d57; color: #fff; }
.cap-btn:disabled { opacity: .5; cursor: default; }
</style>
