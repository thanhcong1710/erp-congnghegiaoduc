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
</style>
