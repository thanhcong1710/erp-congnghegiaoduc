

<template>

  <div id="page-roles-list">
    <vx-card no-shadow class="mt-5">
      <div class="mb-5">
        <div class="vx-row">
          <div class="vx-col w-full mb-4">
            <h4 class="w-full mb-4"><i class="fa-solid fa-file-contract mr-1"></i> DANH SÁCH BÁO CÁO VẬN HÀNH</h4>
            <hr class="mb-3" style="border: 0.5px solid #ccc;">
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-07'" v-if="checkPermission('lms_reports_operate_01')">
                <p>01. BÁO CÁO LỚP HỌC</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-13'" v-if="checkPermission('lms_reports_operate_02')">
                <p>02. BÁO CÁO DOANH SỐ CHI TIẾT HỌC SINH ĐI HỌC</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-14'" v-if="checkPermission('lms_reports_operate_03')">
                <p>03. BÁO CÁO TỔNG QUAN DOANH THU THEO TRUNG TÂM</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-15'" v-if="checkPermission('lms_reports_operate_04')">
                <p>04. BÁO CÁO DOANH THU CHƯA PHÂN BỔ THEO HỌC SINH</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-16'" v-if="checkPermission('lms_reports_operate_05')">
                <p>05. BÁO CÁO DOANH THU CHƯA PHÂN BỔ THEO TRUNG TÂM</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-17'" v-if="checkPermission('lms_reports_operate_06')">
                <p>06. BÁO CÁO (KT) TỔNG HỢP TIẾN ĐỘ HỌC SAU 01 NĂM</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-18'" v-if="checkPermission('lms_reports_operate_07')">
                <p>07. BÁO CÁO (KT) CHI TIẾT THEO TỪNG KHÓA TRONG COMBO</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-19'" v-if="checkPermission('lms_reports_operate_08')">
                <p>08. BÁO CÁO (KT) SỐ LƯỢNG HỌC VIÊN THEO TỪNG KHÓA</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-20'" v-if="checkPermission('lms_reports_operate_09')">
                <p>09. BÁO CÁO (KT) DOANH SỐ CHI TIẾT THEO TỪNG KHÓA HỌC (MỚI / UP LEVEL)</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-21'" v-if="checkPermission('lms_reports_operate_10')">
                <p>10. BÁO CÁO (KT) BẢNG TỔNG QUAN QUẢN LÝ HỌC SINH NĂM</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-22'" v-if="checkPermission('lms_reports_operate_11')">
                <p>11. BÁO CÁO (KT) BÁO CÁO CHI TIẾT CÔNG NỢ THEO KHÁCH HÀNG</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-23'" v-if="checkPermission('lms_reports_operate_12')">
                <p>12. BÁO CÁO (KT) THỐNG KÊ DOANH THU THEO TEAM SALE</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-24'" v-if="checkPermission('lms_reports_operate_13')">
                <p>13. BÁO CÁO PHỤC VỤ XUẤT HÓA ĐƠN</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-28'" v-if="checkPermission('lms_reports_operate_14')">
                <p>14. BÁO CÁO CHI TIẾT PHỤC VỤ XUẤT HÓA ĐƠN</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-25'" v-if="checkPermission('lms_reports_operate_15')">
                <p>15. BÁO CÁO DOANH SỐ CHI TIẾT THEO TEAM</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-26'" v-if="checkPermission('lms_reports_operate_16')">
                <p>16. BÁO CÁO CHI TIẾT ĐÃ XẾP LỚP</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-29'" v-if="checkPermission('lms_reports_operate_17')">
                <p>17. BÁO CÁO CHI TIẾT CHƯA XẾP LỚP</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-27'" v-if="checkPermission('lms_reports_operate_18')">
                <p>18. BÁO CÁO PHÁT SÁCH</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/refund-deposit'" v-if="checkPermission('lms_reports_operate_19')">
                <p>19. BÁO CÁO DANH SÁCH HOÀN TIỀN CỌC</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-30'" v-if="checkPermission('lms_reports_operate_20')">
                <p>20. BÁO CÁO TRẢ LƯƠNG SALE THEO TEAM </p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/teacher-payroll'" v-if="checkPermission('lms_reports_operate_21')">
                <p>21. BÁO CÁO TÍNH LƯƠNG GIÁO VIÊN </p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/ta-payroll'" v-if="checkPermission('lms_reports_operate_22')">
                <p>22. BÁO CÁO TÍNH LƯƠNG TRỢ GIẢNG </p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/teacher-payroll-team'" v-if="checkPermission('lms_reports_operate_23')">
                <p>23. BÁO CÁO TỔNG HỢP TÍNH LƯƠNG GIÁO VIÊN THEO TEAM </p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-31'" v-if="checkPermission('lms_reports_operate_24')">
                <p>24. BÁO CÁO (KT) TỔNG HỢP HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-32'" v-if="checkPermission('lms_reports_operate_25')">
                <p>25. BÁO CÁO (KT) CHI TIẾT HỌC SINH ĐĂNG KÝ NỘP ĐỦ PHÍ</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-33'" v-if="checkPermission('lms_reports_operate_26')">
                <p>26. BÁO CÁO (KT) TỔNG HỢP LỚP KHAI GIẢNG THÀNH CÔNG</p>
              </router-link>
            </div>
            <div class="mb-2">
              <router-link class="link-report" :to="'/lms/reports/operate/report-34'" v-if="checkPermission('lms_reports_operate_27')">
                <p>27. BÁO CÁO (KT) CHI TIẾT LỚP KHAI GIẢNG THÀNH CÔNG</p>
              </router-link>
            </div>
          </div>
        </div>
      </div>
      
    </vx-card>
  </div>

</template>

<script>

  import vSelect from 'vue-select'
  import axios from '../../../../http/axios.js'
  import Multiselect from "vue-multiselect";
  import u from '../../../../until/helper.js';
  import DatePicker from "vue2-datepicker";

  export default {
    components: { 
      vSelect,
      Multiselect,
      DatePicker
    },
    data() {
      return {
      }
    },
    created() {
    },
    methods: {
      checkPermission(text){
        return u.checkPermission(this.$store.state.AppActiveUser, text)
      }
    },
    filters: {
    },
  }
</script>
<style>
@media only screen and (min-width: 600px) {
  #page-roles-list .vs-table--search {
    max-width: 360px;
  }
  #page-roles-list .vs-table--search-input{
    width: 360px;
  }
}
th .sort-th, th .vs-table-text{
  display: contents;
}
.multiselect{
  z-index: 999;
}
.td.vs-table--td{
  vertical-align: top;
}
.link-report:hover{
  text-decoration: underline;
}
.link-report:hover p{
  color: rgba(var(--vs-primary), 1);
}
.link-report p{
  margin-bottom: 4px;
  color: #252525;
}
</style>