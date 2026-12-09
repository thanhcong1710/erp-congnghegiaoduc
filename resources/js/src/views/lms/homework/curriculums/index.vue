<template>
  <div id="page-homework-curriculums" class="hw-module">
    <vx-card no-shadow class="mt-5">
      <div class="vx-row mb-4">
        <div class="vx-col sm:w-1/4 w-full mb-2">
          <label class="vs-input--label">Từ khóa</label>
          <vs-input class="w-full" placeholder="Tên giáo trình" v-model="search.keyword" @keyup.enter="getData"></vs-input>
        </div>
        <div class="vx-col sm:w-1/4 w-full mb-2">
          <label class="vs-input--label">Sản phẩm</label>
          <vs-select class="w-full" v-model="search.product_id">
            <vs-select-item value="" text="Tất cả" />
            <vs-select-item v-for="p in products" :key="p.id" :value="p.id" :text="p.name" />
          </vs-select>
        </div>
      </div>
      <div class="mb-4">
        <vs-button class="mr-3" color="success" @click="openForm()"><i class="fa fa-plus"></i> Thêm giáo trình</vs-button>
        <vs-button class="mr-3" @click="getData"><i class="fa fa-search"></i> Tìm kiếm</vs-button>
      </div>

      <div class="vs-component vs-con-table stripe vs-table-primary">
        <table class="vs-table vs-table--tbody-table">
          <thead class="vs-table--thead">
            <tr>
              <th class="text-center">STT</th>
              <th>Giáo trình</th>
              <th>Sản phẩm</th>
              <th class="text-center">Kỹ năng</th>
              <th class="text-center">Số buổi</th>
              <th class="text-center">Thao tác</th>
            </tr>
          </thead>
          <tr class="tr-values vs-table--tr" v-for="(item, index) in list" :key="item.id">
            <td class="td vs-table--td text-center">{{ index + 1 }}</td>
            <td class="td vs-table--td">
              <router-link :to="`/lms/homework/curriculums/${item.id}`"><strong>{{ item.title }}</strong></router-link>
            </td>
            <td class="td vs-table--td">{{ item.product_name }}</td>
            <td class="td vs-table--td text-center">
              <vs-chip :color="item.skill == 'speaking' ? 'primary' : 'warning'">{{ item.skill }}</vs-chip>
            </td>
            <td class="td vs-table--td text-center">{{ item.total_lessons }}</td>
            <td class="td vs-table--td text-center list-action">
              <router-link :to="`/lms/homework/curriculums/${item.id}`">
                <vs-button size="small"><i class="fa fa-list"></i></vs-button>
              </router-link>
              <vs-button size="small" color="success" @click="openForm(item)"><i class="fa fa-edit"></i></vs-button>
              <vs-button size="small" color="danger" @click="confirmDelete(item)"><i class="fa-solid fa-trash"></i></vs-button>
            </td>
          </tr>
          <tr v-if="!list.length">
            <td colspan="6" class="text-center p-4">Chưa có giáo trình</td>
          </tr>
        </table>
      </div>
    </vx-card>

    <vs-popup :title="form.id ? 'Cập nhật giáo trình' : 'Thêm giáo trình'" :active.sync="isFormActive">
      <div class="mb-3">
        <label class="vs-input--label">Tên giáo trình (*)</label>
        <vs-input class="w-full" v-model="form.title" />
      </div>
      <div class="vx-row mb-3">
        <div class="vx-col w-1/2">
          <label class="vs-input--label">Sản phẩm (*)</label>
          <vs-select class="w-full" v-model="form.product_id" @change="onProductChange">
            <vs-select-item v-for="p in products" :key="p.id" :value="p.id" :text="p.name" />
          </vs-select>
        </div>
        <div class="vx-col w-1/2">
          <label class="vs-input--label">Kỹ năng (*)</label>
          <vs-select class="w-full" v-model="form.skill">
            <vs-select-item value="speaking" text="Speaking" />
            <vs-select-item value="writing" text="Writing" />
          </vs-select>
        </div>
      </div>
      <div class="mb-3">
        <label class="vs-input--label">Hướng dẫn làm bài chung (markdown)</label>
        <vs-textarea class="w-full" rows="10" v-model="form.instruction" />
      </div>
      <vs-button @click="save"><i class="fa fa-save"></i> Lưu</vs-button>
    </vs-popup>
  </div>
</template>

<script>
import axios from '../../../../http/axios.js'

// Sản phẩm áp dụng module bài tập (xem config/homework.php)
const PRODUCTS = [
  { id: 28, name: 'Toeic Speaking', skill: 'speaking' },
  { id: 29, name: 'Toeic Writing', skill: 'writing' }
]

export default {
  data() {
    return {
      products: PRODUCTS,
      search: { keyword: '', product_id: '' },
      list: [],
      isFormActive: false,
      form: {}
    }
  },
  created() {
    this.getData()
  },
  methods: {
    getData() {
      this.$vs.loading()
      axios.p('/api/homework/curriculums/list', this.search).then(res => {
        this.list = res.data.data || []
        this.$vs.loading.close()
      }).catch(() => this.$vs.loading.close())
    },
    openForm(item) {
      this.form = item
        ? { id: item.id, title: item.title, product_id: item.product_id, skill: item.skill, instruction: item.instruction }
        : { id: 0, title: '', product_id: 28, skill: 'speaking', instruction: '' }
      this.isFormActive = true
    },
    onProductChange(productId) {
      const p = PRODUCTS.find(x => x.id == productId)
      if (p) this.form.skill = p.skill
    },
    save() {
      this.$vs.loading()
      axios.p('/api/homework/curriculums/save', this.form).then(res => {
        this.$vs.loading.close()
        this.notify(res.data)
        if (res.data.status == 1) {
          this.isFormActive = false
          this.getData()
        }
      }).catch(() => this.$vs.loading.close())
    },
    confirmDelete(item) {
      this.$vs.dialog({
        type: 'confirm',
        color: 'danger',
        title: 'Xác nhận xóa',
        text: `Xóa giáo trình "${item.title}"?`,
        accept: () => axios.p(`/api/homework/curriculums/delete/${item.id}`).then(res => {
          this.notify(res.data)
          this.getData()
        })
      })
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
